<?php

namespace App\Services;

use App\Support\Permissions;
use App\Models\ApprovalConfig;
use App\Models\IrrApprovalHistory;
use App\Models\IrrDocument;
use App\Models\MasterPermit;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * FSM dokumen IRR. Pemilik revisi ditentukan oleh rejected_from_stage:
 * DRAFT/VERIF_1 -> BR, VERIF_2 -> Checker 1, APPROVAL_LVL_n -> Checker 2.
 */
class WorkflowEngine
{
    public function __construct(private DocumentNumberService $numbers, private NotificationService $mail) {}

    // Buat dokumen baru berstatus DRAFT tanpa nomor (nomor dibuat saat dikirim); hanya peran INITIATOR
    public function create(User $user, string $permitId, string $siteId, int $month, int $year, string $irrType = 'NEW'): IrrDocument
    {
        $this->requireRole($user, 'INITIATOR');

        return DB::transaction(function () use ($user, $permitId, $siteId, $month, $year, $irrType) {
            if ($permitId !== '') { // draft boleh belum memilih produk
                MasterPermit::where('permit_id', $permitId)->where('is_active', true)->firstOrFail();
            }
            $doc = IrrDocument::create([
                'permit_id' => $permitId, 'site_id' => $siteId, 'irr_type' => $irrType, 'month' => $month,
                'year' => $year, 'status' => 'DRAFT', 'created_by' => $user->id,
            ]);
            AuditLogService::record('CREATE_DOC', "Draft dokumen #{$doc->id} dibuat", $doc, null, $doc->toArray());

            return $doc;
        });
    }

    /** Aksi yang boleh dilakukan user pada dokumen saat ini: upload, submit, reject, approve. */
    public function actions(IrrDocument $d, User $u): array
    {
        $can = function (string $role, ?string $type = null) use ($d, $u) {
            try {
                $type ? $this->requireConfig($u, $d, $role, $type) : $this->requireRole($u, $role);

                return true;
            } catch (AuthorizationException) {
                return false;
            }
        };
        $stage = $d->status === 'REVISION_REQUIRED' ? $d->rejected_from_stage : $d->status;

        return match (true) {
            in_array($stage, ['DRAFT', 'VERIF_1']) && in_array($d->status, ['DRAFT', 'REVISION_REQUIRED']) => $can('INITIATOR') && $u->id === $d->created_by ? ['upload', 'submit', ...($d->status === 'DRAFT' && Permissions::has($u, 'delete_draft') ? ['delete'] : [])] : [], // hapus hanya selagi belum pernah dikirim
            $stage === 'VERIF_1' => $can('CHECKER1', 'CHECKER1') ? ['edit', 'submit', 'reject'] : [],
            $stage === 'VERIF_2' && $d->status === 'REVISION_REQUIRED' => $can('CHECKER1', 'CHECKER1') ? ['edit', 'submit'] : [],
            $stage === 'VERIF_2' => $can('CHECKER2', 'CHECKER2') ? ['edit', 'paraf', 'print', 'reject'] : [],
            $stage === 'PRE_APPROVED_PARAF' => $can('CHECKER2', 'CHECKER2') ? ['edit', 'paraf', 'print', 'submit', 'reject'] : [],
            str_starts_with((string) $stage, 'APPROVAL_LVL_') => $can('CHECKER2', 'CHECKER2') ? ['edit', 'paraf', 'print', 'submit'] : [],
            $stage === 'IN_APPROVAL' => $this->approverCan($d, $u) ? ['approve', 'reject'] : [],
            default => [],
        };
    }

    // Simpan data teknis/finansial/footnote jika user sedang berhak mengedit
    public function updateData(IrrDocument $doc, User $user, array $technical, array $financial, ?string $footnote): IrrDocument
    {
        return $this->tx($doc, function (IrrDocument $d) use ($user, $technical, $financial, $footnote) {
            $actions = $this->actions($d, $user);
            if (! in_array('edit', $actions)) {
                throw new AuthorizationException('Anda tidak boleh mengubah data pada tahap ini.');
            }
            if (! in_array('paraf', $actions)) {
                $footnote = $d->footnote; // Notes hanya boleh diisi Budget (pemegang aksi paraf)
            }
            $old = $d->only(['technical_info', 'financial_info', 'footnote']);
            $d->fill(['technical_info' => $technical, 'financial_info' => $financial, 'footnote' => $footnote, 'updated_by' => $user->id])->save();
            AuditLogService::record('UPDATE_DATA', 'Data teknis/finansial diperbarui', $d, $old, $d->only(['technical_info', 'financial_info', 'footnote']));
        });
    }

    /** Dokumen aktif yang saat ini menunggu tindakan user (kirim / setujui / tolak). */
    public function queue(User $u, ?int $limit = null)
    {
        // Saring di database dulu: dokumen buatan user, atau dokumen produk tempat user terdaftar di approval matrix.
        // Lalu dibaca bertahap (tanpa batas jumlah) agar dokumen lama yang masih menunggu tidak terlewat.
        $permits = ApprovalConfig::active()->where('nik', $u->nik)->pluck('permit_id')->unique()->all();

        return IrrDocument::with('site:site_id,site_name', 'permit')->withExists(['histories as revised' => fn ($h) => $h->where('action', 'RESUBMIT')])->where('status', '!=', 'APPROVED')
            ->where(fn ($q) => $q->where('created_by', $u->id)
                ->orWhere(fn ($w) => $w->whereIn('permit_id', $permits)->where('status', '!=', 'DRAFT')))
            ->latest('id')->lazy(200)
            ->filter(fn ($d) => array_intersect($this->actions($d, $u), ['submit', 'approve', 'reject']))
            ->when($limit, fn ($c) => $c->take($limit))->values()->collect();
    }

    /** Nama pihak yang sedang ditunggu untuk bertindak pada dokumen. */
    public function waitingFor(IrrDocument $d): array
    {
        $stage = $d->status === 'REVISION_REQUIRED' ? $d->rejected_from_stage : $d->status;
        $cfg = fn (string $type, ?int $lvl = null) => ApprovalConfig::active()->with('user:nik,name')->where(['permit_id' => $d->permit_id, 'type' => $type])
            ->when($lvl, fn ($q) => $q->where('lvl_approval', $lvl))->get()->map(fn ($c) => $c->user?->name ?? $c->nik)->unique()->values()->all();

        return match (true) {
            $d->status === 'APPROVED' => [],
            $stage === 'DRAFT' || ($d->status === 'REVISION_REQUIRED' && $stage === 'VERIF_1') => [$d->creator->name],
            $stage === 'VERIF_1' || ($d->status === 'REVISION_REQUIRED' && $stage === 'VERIF_2') => $cfg('CHECKER1'),
            in_array($stage, ['VERIF_2', 'PRE_APPROVED_PARAF']) || str_starts_with((string) $stage, 'APPROVAL_LVL_') => $cfg('CHECKER2'),
            $stage === 'IN_APPROVAL' => $cfg('APPROVAL', $d->current_approval_level),
            default => [],
        };
    }

    // Versi ya/tidak dari requireApprover (tanpa melempar error)
    private function approverCan(IrrDocument $d, User $u): bool
    {
        try {
            $this->requireApprover($d, $u);

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }

    // Hapus (soft delete) draft oleh pembuatnya, dicatat di audit log
    public function delete(IrrDocument $doc, User $user): void
    {
        DB::transaction(function () use ($doc, $user) {
            $d = IrrDocument::lockForUpdate()->findOrFail($doc->id);
            if (! in_array('delete', $this->actions($d, $user))) {
                throw new AuthorizationException('Hanya draft milik sendiri yang bisa dihapus.');
            }
            AuditLogService::record('DELETE_DOC', "Draft {$d->document_no} dihapus", $d, $d->only(['document_no', 'status']));
            $d->delete();
        });
    }

    /** Submit / resubmit sesuai posisi dokumen. */
    public function submit(IrrDocument $doc, User $user, ?string $note = null): IrrDocument
    {
        return $this->tx($doc, function (IrrDocument $d) use ($user, $note) {
            $resub = $d->status === 'REVISION_REQUIRED';
            $note = $resub ? $note : null;
            $action = $resub ? 'RESUBMIT' : 'SUBMIT';
            $from = $resub ? $d->rejected_from_stage : $d->status;

            if ($from === 'DRAFT' || $from === 'VERIF_1' && $resub) { // BR -> Verif 1
                $this->requireRole($user, 'INITIATOR');
                if ($user->id !== $d->created_by) {
                    throw new AuthorizationException('Hanya pembuat dokumen yang bisa mengirimnya.');
                }
                if (! $d->permit_id || ! $d->site_id) {
                    throw new DomainException('Pilih produk dan site dulu sebelum mengirim.');
                }
                if (! $d->sequence_no) { // draft belum bernomor: nomor dibuat sekarang, bulan dan tahun ikut hari kirim
                    $permit = MasterPermit::where('permit_id', $d->permit_id)->firstOrFail();
                    [$seq, $no] = $this->numbers->next($permit, now()->month, now()->year);
                    $d->update(['document_no' => $no, 'sequence_no' => $seq, 'month' => now()->month, 'year' => now()->year]);
                }
                $this->move($d, $user, 'DRAFT', $action, 'VERIF_1', $note, ['rejected_from_stage' => null]);
                $this->notifyNext($d, $this->mail->emails($d, 'CHECKER1'), 'Approval Request', 'Ada dokumen IRR yang menunggu verifikasi Anda.');            } elseif ($from === 'VERIF_1') { // Checker 1 -> Verif 2
                $this->requireConfig($user, $d, 'CHECKER1', 'CHECKER1');
                $this->move($d, $user, 'VERIF_1', $action, 'VERIF_2', $note);
                $this->notifyNext($d, $this->mail->emails($d, 'CHECKER2'), 'Approval Request', 'Ada dokumen IRR yang menunggu verifikasi Anda.');
            } elseif ($resub && $from === 'VERIF_2') { // Checker 1 selesai merevisi; paraf lama tidak berlaku lagi
                $this->requireConfig($user, $d, 'CHECKER1', 'CHECKER1');
                $this->move($d, $user, 'VERIF_2', $action, 'VERIF_2', $note, ['rejected_from_stage' => null, 'initialed_document_path' => null]);
                $this->notifyNext($d, $this->mail->emails($d, 'CHECKER2'), 'Approval Request', 'Ada dokumen IRR yang menunggu verifikasi Anda.');
            } elseif ($from === 'PRE_APPROVED_PARAF') { // Checker 2 -> Approval 1
                $this->requireConfig($user, $d, 'CHECKER2', 'CHECKER2');
                $this->move($d, $user, 'VERIF_2', $action, 'IN_APPROVAL', null, ['current_approval_level' => 1]);
                $this->notifyNext($d, $this->mail->emails($d, 'APPROVAL', 1), 'Approval Request', 'Ada dokumen IRR yang menunggu persetujuan Anda.');
            } elseif ($resub && str_starts_with((string) $from, 'APPROVAL_LVL_')) { // Checker 2 setelah reject approver
                $this->requireConfig($user, $d, 'CHECKER2', 'CHECKER2');
                $this->resubmitToApproval($d, $user, (int) substr($from, 13), $note);
            } else {
                throw new DomainException("Dokumen berstatus {$d->status} tidak bisa disubmit.");
            }
        });
    }

    // Simpan path paraf; status VERIF_2 naik jadi PRE_APPROVED_PARAF
    public function uploadParaf(IrrDocument $doc, User $user, string $path): IrrDocument
    {
        return $this->tx($doc, function (IrrDocument $d) use ($user, $path) {
            $this->requireConfig($user, $d, 'CHECKER2', 'CHECKER2');
            if (! in_array($d->status, ['VERIF_2', 'PRE_APPROVED_PARAF', 'REVISION_REQUIRED'])) {
                throw new DomainException('Berkas paraf hanya bisa diunggah pada tahap Verifikasi 2.');
            }
            $old = ['initialed_document_path' => $d->initialed_document_path, 'status' => $d->status];
            $d->initialed_document_path = $path;
            if ($d->status === 'VERIF_2') {
                $d->status = 'PRE_APPROVED_PARAF';
            }
            $d->updated_by = $user->id;
            $d->save();
            AuditLogService::record('UPLOAD_PARAF', 'Berkas paraf diunggah', $d, $old, ['initialed_document_path' => $path, 'status' => $d->status]);
        });
    }

    // Approver menyetujui; jika level terakhir dokumen APPROVED, kalau tidak lanjut ke level berikutnya
    public function approve(IrrDocument $doc, User $user, ?string $note = null): IrrDocument
    {
        return $this->tx($doc, function (IrrDocument $d) use ($user, $note) {
            $lvl = $this->requireApprover($d, $user);
            $max = (int) ApprovalConfig::active()->where('permit_id', $d->permit_id)->where('type', 'APPROVAL')->max('lvl_approval');
            $last = $lvl >= $max;
            $this->move($d, $user, "APPROVAL_LVL_{$lvl}", 'APPROVE', $last ? 'APPROVED' : 'IN_APPROVAL', $note, ['current_approval_level' => $last ? $lvl : $lvl + 1]);
            if ($last) {
                $this->notifyNext($d, [$d->creator->email], 'Approval Update', 'Dokumen IRR sudah disetujui.');
            } else {
                $this->notifyNext($d, $this->mail->emails($d, 'APPROVAL', $lvl + 1), 'Approval Request', 'Ada dokumen IRR yang menunggu persetujuan Anda.');
            }
        });
    }

    public const REASON_MESSAGE = 'Alasan penolakan wajib diisi dengan kalimat yang jelas (minimal 5 huruf atau angka, bukan hanya simbol).';

    /** Alasan harus memuat minimal 5 huruf/angka; titik, spasi, atau simbol saja tidak cukup. */
    public static function isMeaningfulReason(?string $reason): bool
    {
        return preg_match_all('/[\p{L}\p{N}]/u', (string) $reason) >= 5;
    }

    // Tolak dokumen: status jadi REVISION_REQUIRED dan tahap penolakan diingat agar tahu siapa yang merevisi
    public function reject(IrrDocument $doc, User $user, string $reason): IrrDocument
    {
        if (! self::isMeaningfulReason($reason)) {
            throw new DomainException(self::REASON_MESSAGE);
        }

        return $this->tx($doc, function (IrrDocument $d) use ($user, $reason) {
            if ($d->status === 'VERIF_1') {
                $this->requireConfig($user, $d, 'CHECKER1', 'CHECKER1');
                $stage = 'VERIF_1';
                $to = [$d->creator->email];
            } elseif (in_array($d->status, ['VERIF_2', 'PRE_APPROVED_PARAF'])) {
                $this->requireConfig($user, $d, 'CHECKER2', 'CHECKER2');
                $stage = 'VERIF_2';
                $to = $this->mail->emails($d, 'CHECKER1');
            } elseif ($d->status === 'IN_APPROVAL') {
                $lvl = $this->requireApprover($d, $user);
                $stage = "APPROVAL_LVL_{$lvl}";
                // Tipe 1 (lanjut): cukup Budget. Tipe 2 (ulang): approver level bawah ikut dikabari karena akan menyetujui lagi.
                $to = $this->mail->emails($d, 'CHECKER2');
                if (\App\Models\Setting::workflowType() === 2) {
                    $to = array_merge($to, $this->mail->emails($d, 'APPROVAL', null, $lvl));
                }
            } else {
                throw new DomainException("Dokumen berstatus {$d->status} tidak bisa ditolak.");
            }
            $this->move($d, $user, $stage, 'REJECT', 'REVISION_REQUIRED', $reason, ['rejected_from_stage' => $stage]);
            $this->notifyNext($d, $to, 'Request Rejected', "Dokumen IRR ditolak.\nAlasan: {$reason}");
        });
    }

    // Kirim ulang ke approval setelah revisi, sesuai pengaturan workflow tipe 1 atau 2
    private function resubmitToApproval(IrrDocument $d, User $user, int $rejectedLvl, ?string $note): void
    {
        $type2 = \App\Models\Setting::workflowType() === 2; // pengaturan global
        $lvl = $type2 ? 1 : $rejectedLvl; // Tipe 2: ulang dari level 1; Tipe 1: lanjut di level penolak
        $this->move($d, $user, 'VERIF_2', 'RESUBMIT', 'IN_APPROVAL', $note, ['current_approval_level' => $lvl, 'rejected_from_stage' => null]);
        $this->notifyNext($d, $this->mail->emails($d, 'APPROVAL', $lvl), 'Approval Request', 'Ada dokumen IRR yang menunggu persetujuan Anda.');
    }

    // Pindahkan status dokumen, lalu catat ke riwayat approval dan audit log
    private function move(IrrDocument $d, User $user, string $stage, string $action, string $to, ?string $reason = null, array $extra = []): void
    {
        $old = $d->only(['status', 'current_approval_level', 'rejected_from_stage']);
        $d->fill($extra + ['status' => $to, 'updated_by' => $user->id])->save();
        IrrApprovalHistory::create(['irr_document_id' => $d->id, 'stage' => $stage, 'user_id' => $user->id, 'action' => $action, 'reason' => $reason, 'acted_at' => now()]);
        $event = match ($action) { 'REJECT' => 'REJECT', 'APPROVE' => 'APPROVE', 'RESUBMIT' => 'RESUBMIT', default => $stage === 'DRAFT' ? 'SUBMIT_BR' : "SUBMIT_{$stage}" };
        AuditLogService::record($event, "{$action} {$stage} -> {$to}".($reason ? ": {$reason}" : ''), $d, $old, $d->only(['status', 'current_approval_level', 'rejected_from_stage']));
    }

    // Kirim email hanya ke pihak berikutnya; subjek singkat seperti aplikasi lain: "[IRR] - Approval Update"
    private function notifyNext(IrrDocument $d, array $to, string $jenis, string $pesan): void
    {
        // Setelah commit: API email yang lambat tidak boleh menahan kunci baris dan menunda status baru.
        $send = fn () => $this->mail->send($d, $to, "[IRR] - {$jenis}", $pesan);
        // Dikirim setelah halaman selesai dimuat, jadi pengguna tidak menunggu email
        DB::afterCommit(fn () => app()->runningInConsole() ? $send() : dispatch($send)->afterResponse());
    }

    // Jalankan perubahan dalam transaksi dan kunci barisnya agar dua user tidak mengubah bersamaan
    private function tx(IrrDocument $doc, callable $fn): IrrDocument
    {
        return DB::transaction(function () use ($doc, $fn) {
            $d = IrrDocument::lockForUpdate()->findOrFail($doc->id);
            $fn($d);

            return $d->refresh();
        });
    }

    // Pastikan user aktif dan berperan sesuai; kalau tidak, lempar error otorisasi
    private function requireRole(User $u, string $role): void
    {
        if (! $u->is_active || $u->role !== $role) {
            throw new AuthorizationException("Butuh peran {$role}.");
        }
    }

    // Pastikan user juga terdaftar di approval matrix permit ini
    private function requireConfig(User $u, IrrDocument $d, string $role, string $type, ?int $lvl = null): void
    {
        $this->requireRole($u, $role);
        $ok = ApprovalConfig::active()->where(['permit_id' => $d->permit_id, 'type' => $type, 'nik' => $u->nik])
            ->when($lvl, fn ($q) => $q->where('lvl_approval', $lvl))->exists();
        if (! $ok) {
            throw new AuthorizationException('Anda tidak terdaftar pada approval matrix permit ini.');
        }
    }

    // Pastikan dokumen sedang approval dan user adalah approver di levelnya; mengembalikan nomor level
    private function requireApprover(IrrDocument $d, User $u): int
    {
        if ($d->status !== 'IN_APPROVAL') {
            throw new DomainException('Dokumen tidak sedang dalam proses approval.');
        }
        $this->requireConfig($u, $d, 'APPROVER', 'APPROVAL', $d->current_approval_level);

        return $d->current_approval_level;
    }
}
