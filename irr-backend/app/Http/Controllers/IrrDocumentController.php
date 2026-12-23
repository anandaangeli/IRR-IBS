<?php

namespace App\Http\Controllers;

use App\Models\IrrAttachment;
use App\Models\User;
use App\Models\IrrDocument;
use App\Models\MasterPermit;
use App\Models\MasterSite;
use App\Services\AuditLogService;
use App\Services\DummyPnlHistory;
use App\Services\HotPipelineService;
use Illuminate\Support\Facades\Auth;
use App\Services\WorkflowEngine;
use DomainException;
use App\Support\Html;
use App\Support\Permissions;
use App\Support\QrSign;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Inertia\Inertia;

// Mengurus dokumen IRR: daftar, buat, lihat, unggah berkas, dan tombol aksi alur (submit/approve/reject)
class IrrDocumentController extends Controller
{
    // Jenis berkas wajib (kode => nama tampilan)
    public const REQUIRED = [
        'CUSTOMER_REVENUE' => 'Customer and Revenue Projection',
        'LAYOUT_BUILDING' => 'Layout Building',
        'ANTENNA_POLE' => 'Data Antenna & Pole Existing',
        'PNL_HISTORY' => 'Riwayat P&L',
    ];

    // Kolom site yang disalin dari master ke dokumen
    private const SITE_FIELDS = ['site_name', 'address', 'region', 'building_type', 'total_floor', 'building_tower_count'];

    // Kolom site yang boleh diubah; nama, alamat, dan tipe gedung ikut hot pipeline (kiriman untuk kolom itu diabaikan)
    private const SITE_RULES = [
        'site_info.region' => 'nullable|string|max:100',
        'site_info.total_floor' => 'nullable|integer|min:0', 'site_info.building_tower_count' => 'nullable|integer|min:0',
    ];

    // Aturan unggah: jenis berkas yang diizinkan dan maksimal 10 MB
    private const FILE_RULE = 'file|mimes:pdf,xls,xlsx,csv,doc,docx,jpg,jpeg,png,gif,webp,zip|max:10240';

    // Perpindahan status dokumen ditangani WorkflowEngine
    public function __construct(private WorkflowEngine $wf) {}

    // Berkas wajib untuk New: tiga jenis pertama; Renewal mewajibkan semua jenis di REQUIRED
    private const REQUIRED_NEW = ['CUSTOMER_REVENUE', 'LAYOUT_BUILDING', 'ANTENNA_POLE'];

    // Daftar berkas wajib sesuai jenis IRR
    private function requiredFor(?string $irrType): array
    {
        return $irrType === 'RENEWAL' ? self::REQUIRED : array_intersect_key(self::REQUIRED, array_flip(self::REQUIRED_NEW));
    }

    // Daftar dokumen yang melibatkan user, bisa dicari dan difilter, 10 per halaman
    public function index(Request $r)
    {
        $docs = IrrDocument::query()->with('site:site_id,site_name', 'permit')
            ->withExists(['histories as revised' => fn ($h) => $h->where('action', 'RESUBMIT')])
            ->involving($r->user())
            ->search($r->q, $r->by)
            ->when($r->status, fn ($q, $v) => $q->where('status', $v))
            ->when($r->permit_id, fn ($q, $v) => $q->where('permit_id', $v))
            ->when($r->year, fn ($q, $v) => $q->where('year', $v))
            ->when(in_array($r->type, ['NEW', 'RENEWAL']), fn ($q) => $q->where('irr_type', $r->type))
            ->latest('id')->paginate(10)->withQueryString();

        // Aksi yang boleh dilakukan user, untuk ikon Ubah dan Hapus di tabel
        $docs->getCollection()->each(function ($d) use ($r) {
            $a = $this->wf->actions($d, $r->user());
            $d->setAttribute('acts', ['edit' => (bool) array_intersect($a, ['edit', 'upload']), 'delete' => in_array('delete', $a)]);
            // Nama pihak yang sedang ditunggu, ditampilkan di bawah status
            $d->setAttribute('waiting', $this->wf->waitingFor($d));
        });

        $years = IrrDocument::involving($r->user())->distinct()->orderByDesc('year')->pluck('year');

        return Inertia::render('Documents/Index', ['docs' => $docs, 'years' => $years, 'filters' => $r->only('permit_id', 'status', 'year', 'q')]);
    }

    // Form buat dokumen baru
    public function create(Request $r)
    {
        abort_unless($r->user()->role === 'INITIATOR' && Permissions::has($r->user(), 'create'), 403); // Admin tidak membuat dokumen

        return Inertia::render('Documents/Create', [
            // ?draft=ID: lanjutkan draft milik sendiri
            'draft' => $r->filled('draft') ? tap(IrrDocument::where('created_by', $r->user()->id)->where('status', 'DRAFT')->findOrFail($r->integer('draft')), fn ($d) => $d->load('attachments:id,irr_document_id,file_type,original_name')) : null,
            'permits' => MasterPermit::where('is_active', true)->get(['permit_id', 'permit_desc']),
            'required' => ['NEW' => $this->requiredFor('NEW'), 'RENEWAL' => $this->requiredFor('RENEWAL')],
        ]);
    }

    // Field wajib di kotak hasil Financial Summary. //
    private const FIN_REQUIRED = ['irr', 'npv', 'ebitda_margin', 'payback_year'];

    // IRR terakhir yang sudah disetujui untuk site ini; acuan untuk Renewal
    private function lastApproved(string $siteId): ?IrrDocument
    {
        return IrrDocument::where('site_id', $siteId)->where('status', 'APPROVED')->orderByDesc('year')->orderByDesc('sequence_no')->first();
    }

    // Dokumen ini acuan riwayat (IRR terakhir di site-nya) dan user berhak melihat riwayat
    private function isReference(IrrDocument $d, $user): bool
    {
        return $user->role !== 'ADMIN' && Permissions::has($user, 'view_history') && $d->id === $this->lastApproved($d->site_id)?->id;
    }

    // Riwayat Renewal, satu bentuk untuk semua site: IRR asli terakhir (kalau ada) di atas, data contoh di bawahnya
    public function siteHistory(Request $r)
    {
        if (! Permissions::has($r->user(), 'view_history')) {
            return ['history' => null];
        }
        $siteId = (string) $r->query('site_id');
        $d = $this->lastApproved($siteId);
        // Rentang riwayat: default 5 tahun ke belakang; years=0 berarti semua
        $years = $r->query('years') === null ? 5 : max(0, (int) $r->query('years'));
        $min = $years > 0 ? now()->year - $years : null;
        $inRange = fn ($y) => $min === null || $y >= $min;
        $shown = $d && $inRange($d->year) ? $d : null; // IRR asli hanya tampil bila masuk rentang
        $files = $shown ? $shown->attachments()->where('is_current', true)->whereIn('file_type', [...array_keys(self::REQUIRED), 'INITIALED_PARAF'])->get() : collect();
        $pnl = $files->firstWhere('file_type', 'PNL_HISTORY');
        $summary = $files->firstWhere('file_type', 'INITIALED_PARAF');
        $url = fn ($a) => $a ? "/attachments/{$a->id}/view" : null;
        $see = fn ($a) => $a && preg_match('~^(application/pdf|image/)~', (string) $a->mime_type) ? $url($a) : null; // lihat saja: hanya yang bisa dipratinjau
        $docs = array_map(function ($type) use ($files, $see) {
            $a = $files->firstWhere('file_type', $type);

            return ['label' => self::REQUIRED[$type], 'url' => $see($a), 'note' => $a ? 'Word/Excel tidak bisa dipratinjau' : 'Tidak ada di dokumen ini'];
        }, self::REQUIRED_NEW);
        $list = $shown ? [['year' => $d->year, 'document_no' => $d->document_no, 'asli' => true, 'pnl_url' => "/documents/{$d->id}/pre-irr?final=1", 'summary_url' => $url($summary), 'docs' => $docs]] : [];

        $dummy = config('services.pnl_history.dummy') && $siteId !== '';
        $all = $dummy ? array_values(array_filter(app(DummyPnlHistory::class)->list($siteId), fn ($h) => ! $d || $h['year'] < $d->year)) : [];
        $old = array_values(array_filter($all, fn ($h) => $inRange($h['year'])));
        $list = [...$list, ...$old];
        // Tidak ada riwayat sama sekali (di rentang mana pun): sembunyikan kotaknya
        if (! $d && ! $all) {
            return ['history' => null];
        }

        // P&L yang bisa dipakai ulang: berkas asli dulu; kalau tidak ada, data contoh terbaru
        $reuse = $pnl ? ['id' => $pnl->id, 'original_name' => $pnl->original_name, 'year' => $d->year, 'url' => $url($pnl)]
            : ($old ? ['id' => DummyPnlHistory::REUSE_ID, 'original_name' => "pnl-contoh-{$old[0]['year']}.pdf", 'year' => $old[0]['year'], 'url' => $old[0]['pnl_url'], 'dummy' => true] : null);

        return ['history' => [
            'dummy' => (bool) $old, 'document_no' => $list[0]['document_no'] ?? null, 'year' => $list[0]['year'] ?? null, 'list' => $list, 'pnl' => $reuse, 'years' => $years,
        ]];
    }

    // Tampilkan PDF contoh; hanya ada selama data contoh dinyalakan
    public function pnlDummy(Request $r, DummyPnlHistory $dummy)
    {
        abort_unless(config('services.pnl_history.dummy'), 404);
        $q = $r->validate(['site_id' => 'required|string|max:50', 'year' => 'required|integer', 'kind' => 'required|in:pnl,summary,'.implode(',', array_keys(DummyPnlHistory::SUPPORT))]);

        return response($dummy->pdf($q['site_id'], (int) $q['year'], $q['kind']), 200,
            ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"{$q['kind']}-contoh-{$q['year']}.pdf\""]);
    }

    // Simpan dokumen baru beserta berkas; semuanya dalam satu transaksi agar tidak setengah tersimpan
    public function store(Request $r, HotPipelineService $hot)
    {
        abort_unless(Permissions::has($r->user(), 'create'), 403);
        $rules = self::SITE_RULES + [
            // Draft boleh belum lengkap; produk dan site baru wajib saat dikirim
            'permit_id' => ($r->boolean('send') ? 'required' : 'nullable').'|exists:master_permits,permit_id',
            // site dari hot pipeline, dicek di bawah
            'site_id' => ($r->boolean('send') ? 'required' : 'nullable').'|string|max:50',
            'irr_type' => 'required|in:NEW,RENEWAL',
        ];
        // Simpan otomatis: kiriman berikutnya memperbarui draft yang sama, bukan membuat dokumen baru
        $draft = $r->filled('draft_id') ? IrrDocument::where('created_by', $r->user()->id)->where('status', 'DRAFT')->findOrFail($r->integer('draft_id')) : null;
        $have = $draft ? $draft->attachments()->whereNotIn('file_type', (array) $r->input('clear', []))->pluck('file_type')->all() : [];
        // Draft boleh tanpa berkas; berkas wajib baru diminta kalau langsung dikirim (dan belum ada di draft)
        foreach (self::REQUIRED as $type => $_) {
            $need = $r->boolean('send') && isset($this->requiredFor($r->irr_type)[$type]) && ! in_array($type, $have);
            $rules["files.$type"] = ($need ? ($type === 'PNL_HISTORY' ? 'required_without:reuse_pnl|' : 'required|') : 'nullable|').self::FILE_RULE;
        }
        $rules['reuse_pnl'] = 'nullable|integer'; // Renewal: pakai Riwayat P&L dari IRR terakhir
        $rules['extra'] = 'nullable|array|max:10';
        $rules['extra.*'] = self::FILE_RULE;
        // Berkas tambahan boleh tidak ada, tapi tiap berkas wajib diberi nama supaya jelas isinya
        // (draft otomatis tetap tersimpan walau nama belum diisi; wajib saat dikirim)
        $kirim = $r->boolean('send');
        $rules['extra_labels'] = ($kirim ? 'nullable|required_with:extra|' : 'nullable|').'array|size:'.count((array) $r->file('extra', []));
        $rules['extra_labels.*'] = ($kirim ? 'required' : 'nullable').'|string|max:100';
        $data = $r->validate($rules, ['extra_labels.*.required' => 'Nama berkas tambahan wajib diisi.', 'extra_labels.size' => 'Nama berkas tambahan wajib diisi.', 'extra_labels.required_with' => 'Nama berkas tambahan wajib diisi.']);

        $data['permit_id'] ??= '';
        $data['site_id'] ??= '';

        $reuse = null;
        // P&L contoh hanya berlaku untuk Renewal yang belum punya berkas P&L asli
        $useDummy = (int) $r->reuse_pnl === DummyPnlHistory::REUSE_ID && $data['irr_type'] === 'RENEWAL'
            && config('services.pnl_history.dummy') 
            && ! $this->lastApproved($data['site_id'])?->attachments()->where('file_type', 'PNL_HISTORY')->where('is_current', true)->exists();
        abort_if($r->filled('reuse_pnl') && ! Permissions::has($r->user(), 'view_history'), 403);
        if ($r->filled('reuse_pnl') && ! $useDummy) {
            $reuse = $data['irr_type'] === 'RENEWAL' ? $this->lastApproved($data['site_id'])?->attachments()->whereKey($data['reuse_pnl'])->where('file_type', 'PNL_HISTORY')->where('is_current', true)->first() : null;
            if (! $reuse) {
                throw ValidationException::withMessages(['reuse_pnl' => 'Riwayat P&L tidak bisa dipakai untuk site ini.']);
            }
        }

        // Cek site ke hot pipeline, simpan ke master jika belum ada
        $found = null;
        if ($data['site_id'] !== '' && ! MasterSite::where('site_id', $data['site_id'])->exists()) {
            try {
                $found = $hot->find($data['site_id']);
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages(['site_id' => $e->getMessage()]);
            }
            if (! $found) {
                throw ValidationException::withMessages(['site_id' => 'Site tidak ditemukan di hot pipeline.']);
            }
        }

        $doc = DB::transaction(function () use ($data, $r, $found, $reuse, $useDummy, $draft) {
            $master = $data['site_id'] !== '' ? MasterSite::firstOrCreate(['site_id' => $data['site_id']], $found ?? []) : null;
            if ($draft) {
                $doc = $draft;
                $doc->update(['permit_id' => $data['permit_id'], 'site_id' => $data['site_id'], 'irr_type' => $data['irr_type'], 'updated_by' => $r->user()->id]);
                foreach ($doc->attachments()->whereIn('file_type', (array) $r->input('clear', []))->whereNotIn('id', (array) $r->input('keep', []))->get() as $old) {
                    $old->delete();
                    DB::afterCommit(fn () => Storage::disk('local')->delete($old->file_path));
                }
            } else {
                $doc = $this->wf->create($r->user(), $data['permit_id'], $data['site_id'], now()->month, now()->year, $data['irr_type']); // bulan dan tahun otomatis
            }
            $master = $master?->only(self::SITE_FIELDS) ?? [];
            $doc->update(['site_info' => array_merge($master, $data['site_info'] ?? [])]);
            foreach ($data['files'] ?? [] as $type => $file) {
                $this->attach($doc, $type, $file);
            }
            if ($reuse && ! isset($data['files']['PNL_HISTORY'])) { // salin berkas lama, namanya diberi label renewal
                $name = 'renewal-'.$reuse->original_name;
                $path = "irr/{$doc->id}/".Str::random(40).'.'.pathinfo($reuse->file_path, PATHINFO_EXTENSION);
                Storage::disk('local')->copy($reuse->file_path, $path);
                $doc->attachments()->create(['file_type' => 'PNL_HISTORY', 'version' => 1, 'original_name' => $name, 'file_path' => $path,
                    'file_size' => $reuse->file_size, 'mime_type' => $reuse->mime_type, 'uploaded_by' => $r->user()->id]);
                AuditLogService::record('UPLOAD_FILE', "Salin {$name} dari {$reuse->document->document_no}", $doc, null, ['file' => $name, 'type' => 'PNL_HISTORY']);
            }
            if ($useDummy && ! isset($data['files']['PNL_HISTORY'])) { // buat berkas dari data contoh
                $last = app(DummyPnlHistory::class)->list($data['site_id'])[0];
                $pdf = app(DummyPnlHistory::class)->pdf($data['site_id'], $last['year'], 'pnl');
                $name = "renewal-pnl-contoh-{$last['year']}.pdf";
                $path = "irr/{$doc->id}/".Str::random(40).'.pdf';
                Storage::disk('local')->put($path, $pdf);
                $doc->attachments()->create(['file_type' => 'PNL_HISTORY', 'version' => 1, 'original_name' => $name, 'file_path' => $path,
                    'file_size' => strlen($pdf), 'mime_type' => 'application/pdf', 'uploaded_by' => $r->user()->id]);
                AuditLogService::record('UPLOAD_FILE', "Salin {$name} dari data contoh", $doc, null, ['file' => $name, 'type' => 'PNL_HISTORY']);
            }
            foreach ($data['extra'] ?? [] as $i => $file) {
                $this->attach($doc, 'OTHER', $file, null, trim($data['extra_labels'][$i] ?? '') ?: null);
            }

            return $doc;
        });

        if ($r->boolean('autosave')) {
            return response()->json(['id' => $doc->id]);
        }

        $page = redirect("/documents/{$doc->id}");
        // "Simpan & kirim": langsung ke Verifikasi 1; kalau gagal, dokumen tetap tersimpan sebagai draft
        if ($r->boolean('send')) {
            try {
                $doc = $this->wf->submit($doc, $r->user());
            } catch (\DomainException $e) {
                return $page->withErrors(['action' => $e->getMessage()]);
            }

            return $page->with('success', "Dokumen {$doc->document_no} dibuat dan dikirim.");
        }

        return $page->with('success', 'Dokumen disimpan sebagai draft. Nomor dibuat saat dikirim.');
    }

    // Halaman detail dokumen; hanya untuk user yang terlibat
    public function show(IrrDocument $document)
    {
        // Tautan email untuk penerima lain: keluar dulu, login ulang sebagai penerima itu
        $u = request('u');
        if ($u && request()->user()->nik !== $u) {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            session(['url.intended' => url("/documents/{$document->id}")]);

            return redirect('/login?u='.urlencode($u));
        }

        abort_unless($document->isInvolving(request()->user()), 403);
        // Draft belum ada produk/site: dilanjutkan di form isian
        if ($document->status === 'DRAFT' && (! $document->permit_id || ! $document->site_id) && $document->created_by === request()->user()->id) {
            return redirect("/documents/create?draft={$document->id}");
        }
        $document->load('permit', 'site', 'creator:id,name', 'attachments.uploader:id,name,role', 'histories.user:id,name,salutation,role');
        if (request()->user()->role === 'ADMIN') {
            $document->load('logs'); // jejak aktivitas hanya untuk tim internal (Admin)
        }
        $t = $document->technical_info ?? [];
        $t['others'] = Html::rich(is_string($t['others'] ?? null) ? $t['others'] : '');
        $document->technical_info = $t; // hanya untuk tampilan, tidak disimpan
        $document->footnote = Html::rich($document->footnote); // teks lama tanpa tag aman ditampilkan sebagai HTML
        $actions = $this->wf->actions($document, request()->user());
        $have = $document->attachments->pluck('file_type');

        return Inertia::render('Documents/Show', [
            'doc' => $document,
            'technicalView' => Html::rich($document->technical_info['others'] ?? '', tabs: true), // label kiri, nilai kanan
            'siteData' => $document->siteData(),
            'waiting' => $this->wf->waitingFor($document),
            'levels' => max(1, (int) \App\Models\ApprovalConfig::active()->where(['permit_id' => $document->permit_id, 'type' => 'APPROVAL'])->max('lvl_approval')),
            'actions' => $actions,
            'required' => $this->requiredFor($document->irr_type),
            'missing' => collect($this->requiredFor($document->irr_type))->except($have->all())->keys()->values(),
            'printPre' => $this->canPrintPre($document, request()->user()),
            'rejection' => $document->status === 'REVISION_REQUIRED' ? $document->histories->where('action', 'REJECT')->last() : null,
        ]);
    }

    // Unggah satu berkas wajib
    // Hapus draft lalu kembali ke daftar dokumen
    public function destroy(Request $r, IrrDocument $document)
    {
        $this->wf->delete($document, $r->user());

        return redirect($r->query('from') === 'inbox' ? '/inbox' : '/documents')->with('success', "{$document->document_no} dihapus."); // kembali ke daftar asal
    }

    // Unggah satu berkas wajib
    public function upload(Request $r, IrrDocument $document)
    {
        abort_unless(in_array('upload', $this->wf->actions($document, $r->user())), 403);
        $data = $r->validate(['file_type' => 'required|in:'.implode(',', [...array_keys(self::REQUIRED), 'OTHER']), 'file' => 'required|'.self::FILE_RULE]);
        $this->attach($document, $data['file_type'], $data['file']);

        return back()->with('success', 'Berkas diunggah.');
    }

    /** Berkas pendukung tambahan (opsional): pemegang tahap yang boleh mengisi atau mengedit dokumen. */
    public function extra(Request $r, IrrDocument $document)
    {
        abort_unless(array_intersect(['upload', 'edit'], $this->wf->actions($document, $r->user())), 403);
        $data = $r->validate(['files' => 'required|array|min:1|max:10', 'files.*' => 'required|'.self::FILE_RULE, 'label' => 'required|string|max:100'], ['label.required' => 'Nama berkas wajib diisi dulu.']);
        $files = $data['files'];
        foreach ($files as $file) {
            $this->attach($document, 'OTHER', $file, null, trim($data['label']) ?: null); // satu nama untuk berkas yang dipilih bersamaan
        }

        return back()->with('success', count($files).' berkas ditambahkan.');
    }

    /** Budget menghapus berkas tambahan (dari peran mana pun) saat gilirannya, beserta versi-versi lamanya. */
    public function removeExtra(Request $r, IrrAttachment $attachment)
    {
        $document = $attachment->document;
        // 'paraf' hanya dimiliki Budget
        abort_unless($document && $attachment->is_current && $attachment->file_type === 'OTHER' && in_array('paraf', $this->wf->actions($document, $r->user())), 403);
        $chain = collect([$attachment]);
        while ($id = $chain->last()->replaces_id) {
            if (! $old = $document->attachments()->find($id)) {
                break;
            }
            $chain->push($old);
        }
        $document->attachments()->whereKey($chain->pluck('id'))->delete();
        AuditLogService::record('DELETE_FILE', "Hapus {$attachment->original_name}", $document, ['file' => $attachment->original_name]);

        return back()->with('success', 'Berkas dihapus.');
    }

    /** Ganti isi satu berkas pendukung saat gilirannya: semua berkas kalau perannya dicentang, selain itu hanya berkas tambahan perannya sendiri. */
    public function replace(Request $r, IrrAttachment $attachment)
    {
        $document = $attachment->document;
        abort_unless($document !== null, 403);
        $actions = $this->wf->actions($document, $r->user());
        $own = array_intersect(['upload', 'edit'], $actions) && $attachment->file_type === 'OTHER' && $attachment->uploader?->role === $r->user()->role;
        // 'paraf' hanya dimiliki Budget; Summary Review diganti lewat unggahannya sendiri
        abort_unless($attachment->is_current && $attachment->file_type !== 'INITIALED_PARAF' && ($own || (Permissions::has($r->user(), 'replace_files') && array_intersect($actions, ['edit', 'paraf', 'approve']))), 403);
        $file = $r->validate(['file' => 'required|'.self::FILE_RULE])['file'];
        $this->attach($document, $attachment->file_type, $file, $attachment->file_type === 'OTHER' ? $attachment : null);

        return back()->with('success', 'Berkas diganti.');
    }

    // Simpan perubahan info site pada dokumen
    public function saveSite(Request $r, IrrDocument $document)
    {
        abort_unless(in_array('upload', $this->wf->actions($document, $r->user())), 403); // hanya BR pemilik tahap awal
        $new = $r->validate(self::SITE_RULES)['site_info'] ?? [];
        $old = $document->siteData();
        $document->update(['site_info' => array_merge($old, $new), 'updated_by' => $r->user()->id]);
        AuditLogService::record('UPDATE_DATA', 'Informasi site diperbarui', $document, $old, $document->siteData());

        return back()->with('success', 'Informasi site disimpan.');
    }

    // Kirim dokumen ke tahap berikutnya setelah kelengkapan dicek
    public function submit(Request $r, IrrDocument $document)
    {
        if ($r->user()->role === 'CHECKER1' && $document->status === 'VERIF_1' && collect(self::FIN_REQUIRED)->contains(fn ($k) => ! isset($document->financial_info[$k]))) {
            return back()->withErrors(['action' => 'Lengkapi Financial Summary (IRR, NPV, EBITDA margin, Payback) sebelum submit.']);
        }

        if (in_array('upload', $this->wf->actions($document, $r->user())) && ($missing = array_diff(array_keys($this->requiredFor($document->irr_type)), $document->attachments()->pluck('file_type')->all()))) {
            return back()->withErrors(['action' => 'Berkas wajib belum lengkap: '.implode(', ', array_map(fn ($t) => self::REQUIRED[$t], $missing))]);
        }

        $note = $r->validate(['note' => 'nullable|string|max:1000'])['note'] ?? null; // catatan revisi, hanya dipakai saat kirim ulang

        return $this->run(fn () => $this->wf->submit($document, $r->user(), $note), 'Dokumen disubmit.');
    }

    // Setujui dokumen (catatan opsional)
    public function approve(Request $r, IrrDocument $document)
    {
        $note = $r->validate(['note' => 'nullable|string|max:1000'])['note'] ?? null;

        return $this->run(fn () => $this->wf->approve($document, $r->user(), $note), 'Dokumen disetujui.');
    }

    // Tolak dokumen; alasan wajib diisi dan harus bermakna
    public function reject(Request $r, IrrDocument $document)
    {
        $reason = $r->validate(['reason' => ['required', 'string', 'max:2000', function ($attr, $v, $fail) {
            if (! \App\Services\WorkflowEngine::isMeaningfulReason($v)) {
                $fail(\App\Services\WorkflowEngine::REASON_MESSAGE);
            }
        }]])['reason'];

        return $this->run(fn () => $this->wf->reject($document, $r->user(), $reason), 'Dokumen ditolak.');
    }

    // Simpan data teknis, finansial, dan footnote
    public function saveData(Request $r, IrrDocument $document)
    {
        abort_unless(in_array('edit', $this->wf->actions($document, $r->user())), 403); // cek izin sebelum validasi
        $auto = $r->boolean('autosave'); // draft otomatis: boleh belum lengkap
        $rules = ['footnote' => 'nullable|string|max:20000', 'technical.others' => 'nullable|string|max:20000'];
        foreach (self::FIN_REQUIRED as $f) {
            $rules["financial.$f"] = ($auto ? 'nullable' : 'required').'|numeric'; // wajib: IRR, NPV, EBITDA margin, Payback
        }
        // Baris tambahan dinamis Financial Summary: daftar {title, value}.
        $rules += ['financial.extra' => 'nullable|array|max:50', 'financial.extra.*.title' => ($auto ? 'nullable' : 'required').'|string|max:100', 'financial.extra.*.value' => 'nullable|string|max:100'];
        // Pesan kesalahan berbahasa Indonesia, ditampilkan di bawah kolom yang bermasalah
        $names = ['irr' => 'IRR', 'npv' => 'NPV', 'ebitda_margin' => 'EBITDA margin', 'payback_year' => 'Payback'];
        $messages = ['financial.extra.*.title.required' => 'Judul field tambahan wajib diisi (atau hapus barisnya).'];
        foreach ($names as $k => $n) {
            $messages["financial.$k.required"] = "$n wajib diisi.";
            $messages["financial.$k.numeric"] = "$n harus berupa angka.";
        }
        $d = $r->validate($rules, $messages);
        $technical = $d['technical'] ?? [];
        if (isset($technical['others'])) {
            $technical['others'] = Html::rich($technical['others']); // sanitasi HTML dari CKEditor
        }
        $financial = $d['financial'] ?? [];
        if ($auto) { // nilai wajib yang sudah tersimpan tidak boleh terhapus oleh draft otomatis
            foreach (self::FIN_REQUIRED as $f) {
                $financial[$f] ??= $document->financial_info[$f] ?? null;
            }
        }
        $this->wf->updateData($document, $r->user(), $technical, $financial, Html::rich($d['footnote'] ?? null) ?: null);

        return $auto ? response()->noContent() : back()->with('success', 'Data disimpan.');
    }

    // Unggah PDF paraf
    public function paraf(Request $r, IrrDocument $document)
    {
        abort_unless(in_array('paraf', $this->wf->actions($document, $r->user())), 403);
        $file = $r->validate(['file' => 'required|file|mimes:pdf|max:10240'])['file'];

        return $this->run(function () use ($document, $r, $file) {
            $this->attach($document, 'INITIALED_PARAF', $file);
            $this->wf->uploadParaf($document, $r->user(), $document->attachments()->where('file_type', 'INITIALED_PARAF')->latest('id')->value('file_path'));
        }, 'Berkas paraf diunggah.');
    }

    // Halaman cetak Pre-IRR, atau versi final jika sudah disetujui
    public function preIrr(Request $r, IrrDocument $document)
    {
        $final = $r->boolean('final');
        if ($final) {
            // pihak terkait, atau pemegang hak riwayat untuk IRR terakhir site itu
            abort_unless($document->status === 'APPROVED' && ($document->isInvolving($r->user()) || $this->isReference($document, $r->user())), 403);
        } else {
            abort_unless($this->canPrintPre($document, $r->user()), 403);
        }
        AuditLogService::record($final ? 'PRINT_FINAL_IRR' : 'PRINT_PRE_IRR', ($final ? 'Cetak versi final ' : 'Cetak Pre-IRR ')."{$document->document_no}", $document);

        return view('pre-irr', [
            'doc' => $document->load('permit', 'site', 'creator'),
            'signers' => $final ? $document->histories()->with('user')->where('action', 'APPROVE')->where('stage', 'like', 'APPROVAL_LVL_%')->get() : collect(),
        ]);
    }

    /** Halaman publik hasil pindai QR: siapa menandatangani dokumen ini, sebagai apa, dan kapan. Tanpa NIK. */
    public function verify(IrrDocument $document, string $signer, string $sig)
    {
        abort_unless(hash_equals(QrSign::sig($document->id, $signer), $sig), 403);
        $document->load('permit', 'site', 'creator');
        if ($signer === 'prep') {
            abort_unless($document->status === 'APPROVED', 404);
            [$name, $role, $at] = [$document->creator->name, 'Prepared by (pembuat)', $document->created_at];
        } else {
            $h = $document->histories()->with('user')->where('action', 'APPROVE')->where('stage', 'like', 'APPROVAL_LVL_%')->findOrFail($signer);
            [$name, $role, $at] = [$h->user->name, 'Approved by system', $h->acted_at];
        }

        return view('verify', ['doc' => $document, 'name' => $name, 'role' => $role, 'at' => $at]);
    }

    // Unduh lampiran, dicatat di audit log
    public function download(IrrAttachment $attachment)
    {
        abort_unless(Permissions::has(request()->user(), 'download'), 403);
        abort_unless($attachment->document?->isInvolving(request()->user()), 403); // null = dokumen sudah dihapus
        AuditLogService::record('DOWNLOAD_FILE', "Unduh {$attachment->original_name}", $attachment->document, null, ['file' => $attachment->original_name]);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    /** Tampilkan berkas inline (untuk viewer PDF); tetap dicatat di audit log. */
    public function view(IrrAttachment $attachment)
    {
        // Selain pihak terkait, pembuat dokumen boleh melihat berkas wajib dan Summary Review dari IRR terakhir yang disetujui di sebuah site (acuan Renewal)
        $doc = $attachment->document;
        $ref = $doc && (isset(self::REQUIRED[$attachment->file_type]) || $attachment->file_type === 'INITIALED_PARAF') && $attachment->is_current && $this->isReference($doc, request()->user());
        $involved = (bool) $attachment->document?->isInvolving(request()->user());
        abort_unless($ref || $involved, 403);
        // Bukan pihak terkait: berkas pendukung hanya boleh dipratinjau (Word/Excel otomatis terunduh, jadi ditolak)
        abort_if(! $involved && in_array($attachment->file_type, self::REQUIRED_NEW) && ! preg_match('~^(application/pdf|image/)~', (string) $attachment->mime_type), 403);
        AuditLogService::record('DOWNLOAD_FILE', "Lihat {$attachment->original_name}", $attachment->document, null, ['file' => $attachment->original_name]);

        return Storage::disk('local')->response($attachment->file_path, $attachment->original_name, ['Content-Type' => $attachment->mime_type]);
    }

    // Pencarian site (maks 10 hasil) dari hot pipeline
    public function sites(Request $r, HotPipelineService $hot)
    {
        try {
            return $hot->page((string) $r->q, max(1, $r->integer('page')));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }
    }

    // Pre-IRR: saat giliran sendiri; Budget yang sudah mengirim tetap boleh sampai dokumen disetujui penuh
    private function canPrintPre(IrrDocument $doc, User $user): bool
    {
        return Permissions::has($user, 'print_pre') && (
            array_intersect($this->wf->actions($doc, $user), ['edit', 'print', 'approve'])
            || ($user->role === 'CHECKER2' && $doc->status !== 'APPROVED'
                && $doc->histories()->where('user_id', $user->id)->whereIn('action', ['SUBMIT', 'RESUBMIT'])->exists())
        );
    }

    // Simpan berkas ke storage dan catat di database
    private function attach(IrrDocument $doc, string $type, UploadedFile $file, ?IrrAttachment $old = null, ?string $label = null): void
    {
        // Jenis wajib: unggah ulang menjadi versi baru, versi lama diarsipkan (tetap bisa diunduh).
        // Selama Draft, ganti berkas tidak membuat riwayat versi (audit log Admin tetap mencatat unggahan).
        // ponytail: berkas lama dibiarkan di disk; bersihkan bila penyimpanan jadi masalah.
        $version = 1;
        if ($type !== 'OTHER' && $doc->status === 'DRAFT') {
            $doc->attachments()->where('file_type', $type)->delete();
        } elseif ($type !== 'OTHER') {
            $version = (int) $doc->attachments()->where('file_type', $type)->max('version') + 1;
            $doc->attachments()->where('file_type', $type)->update(['is_current' => false]);
        } elseif ($old && $doc->status === 'DRAFT') {
            $old->delete();
        } elseif ($old) {
            $version = $old->version + 1;
            $old->update(['is_current' => false]);
        }
        $att = $doc->attachments()->create([
            'file_type' => $type,
            'label' => $label ?? $old?->label, // ganti berkas tambahan: nama lama dipertahankan
            'version' => $version,
            'replaces_id' => $old && $doc->status !== 'DRAFT' ? $old->id : null,
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $file->store("irr/{$doc->id}", 'local'),
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'uploaded_by' => auth()->id(),
        ]);
        AuditLogService::record('UPLOAD_FILE', "Unggah {$att->original_name} ({$type}) v{$version}", $doc, null, ['file' => $att->original_name, 'type' => $type, 'version' => $version]);
    }

    // Jalankan aksi alur; kalau aturan alur dilanggar, tampilkan pesan error ke user
    private function run(callable $fn, string $ok)
    {
        try {
            $fn();
        } catch (DomainException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }

        return back()->with('success', $ok);
    }
}
