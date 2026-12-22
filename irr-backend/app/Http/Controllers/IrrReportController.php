<?php

namespace App\Http\Controllers;

use App\Models\ApprovalConfig;
use App\Models\IrrApprovalHistory;
use App\Models\IrrDocument;
use App\Services\AuditLogService;
use App\Support\Permissions;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use ZipArchive;

// Laporan: Timeline Tracker (lama tiap tahap) dan Riwayat Dokumen (tiap keputusan)
class IrrReportController extends Controller
{
    /** Dokumen yang boleh dilihat user, dengan filter laporan. */
    private function docs(Request $r)
    {
        // Admin memantau semua dokumen (hanya baca); peran lain hanya dokumen yang melibatkannya.
        return ($r->user()->role === 'ADMIN' ? IrrDocument::query() : IrrDocument::involving($r->user()))
            ->search($r->q, $r->by)
            ->when($r->status, fn ($q, $v) => $q->where('status', $v))
            ->when($r->permit_id, fn ($q, $v) => $q->where('permit_id', $v))
            ->when(in_array($r->type, ['NEW', 'RENEWAL']), fn ($q) => $q->where('irr_type', $r->type));
    }

    // ---- Pelacak linimasa (Timeline Tracker) ----

    // Ambil dokumen lalu ubah jadi baris laporan; $paginate=false untuk export Excel (semua baris)
    private function timeline(Request $r, bool $paginate)
    {
        $levels = max(1, (int) ApprovalConfig::where('type', 'APPROVAL')->max('lvl_approval'));
        $q = $this->docs($r)->with('permit:permit_id,permit_desc', 'site:site_id,site_name', 'creator:id,name', 'histories.user:id,role')->latest('id');
        $page = $paginate ? $q->paginate(10)->withQueryString() : $q->get();
        $rows = ($paginate ? $page->getCollection() : $page)->map(fn ($d) => $this->milestones($d, $levels));
        if ($paginate) {
            $page->setCollection($rows);
        }

        return [$paginate ? $page : $rows, $levels];
    }

    // Waktu tiap tahap (dibuat, submit BR, verifikasi 1 & 2, tiap level approval) dan selisih waktunya
    private function milestones(IrrDocument $d, int $levels): array
    {
        $by = fn (string $role) => $d->histories->filter(fn ($h) => $h->user?->role === $role && in_array($h->action, ['SUBMIT', 'RESUBMIT']))->last()?->acted_at;
        $points = [$d->created_at,
            $d->histories->where('stage', 'DRAFT')->whereIn('action', ['SUBMIT', 'RESUBMIT'])->last()?->acted_at, // Waktu BR mengirim
            $by('CHECKER1'),  // Waktu Corporate Finance mengirim
            $by('CHECKER2'),  // Waktu Budget mengirim
        ];
        for ($i = 1; $i <= $levels; $i++) {
            $points[] = $d->histories->where('stage', "APPROVAL_LVL_{$i}")->where('action', 'APPROVE')->last()?->acted_at;
        }
        $durations = [null];
        for ($i = 1; $i < count($points); $i++) { // lead time dari tahap sebelumnya yang sudah terisi
            $prev = collect($points)->take($i)->filter()->last();
            $durations[] = $points[$i] && $prev ? max(0, $points[$i]->diffInSeconds($prev, true)) : null;
        }
        $done = $d->status === 'APPROVED';
        $end = $done ? collect($points)->filter()->last() : now();

        return [
            'id' => $d->id, 'document_no' => $d->document_no, 'irr_type' => $d->irr_type, 'status' => $d->status,
            'site_name' => $d->site?->site_name, 'permit' => $d->permit?->permit_id, 'creator' => $d->creator?->name,
            'points' => array_map(fn ($p) => $p?->toIso8601String(), $points), 'durations' => $durations,
            'total' => (int) max(0, $end->diffInSeconds($d->created_at, true)), 'done' => $done,
        ];
    }

    // Halaman laporan di layar
    public function timelinePage(Request $r)
    {
        abort_unless(Permissions::has($r->user(), 'reports'), 403);
        [$rows, $levels] = $this->timeline($r, true);

        return Inertia::render('Reports/Timeline', ['rows' => $rows, 'levels' => $levels, 'filters' => $r->only('q', 'by', 'status', 'permit_id', 'type'), 'permits' => $this->permits()]);
    }

    // Unduh laporan sebagai file Excel
    public function timelineExport(Request $r)
    {
        abort_unless(Permissions::has($r->user(), 'reports'), 403);
        [$rows, $levels] = $this->timeline($r, false);
        $fmt = fn ($iso) => $iso ? date('d/m/Y H:i', strtotime($iso)) : '';
        $head = ['Nomor dokumen', 'Jenis', 'Site', 'Produk', 'Status', 'Inisiator', 'Dibuat', 'Submit BR', 'Submit Verifikasi 1', 'Submit Verifikasi 2', ...array_map(fn ($i) => "Approval {$i}", range(1, $levels)), 'Total lead time (hari)'];
        $data = $rows->map(fn ($x) => [$x['document_no'], $x['irr_type'] === 'RENEWAL' ? 'Renewal' : 'New', $x['site_name'], $x['permit'], $x['status'], $x['creator'],
            ...array_map($fmt, $x['points']), round($x['total'] / 86400, 1)])->all();

        return SimpleXlsx::download('irr-timeline-tracker.xlsx', [$head, ...$data]);
    }

    // ---- Riwayat Dokumen (khusus Admin) ----

    // Tanggal pilihan Admin dibaca sebagai WIB (waktu di database bisa UTC)
    private function wib(string $date): Carbon
    {
        return Carbon::parse($date, 'Asia/Jakarta');
    }

    // Satu baris per keputusan, terbaru di atas; dokumen terhapus tidak ikut
    private function history(Request $r)
    {
        $r->validate(['from' => 'nullable|date', 'to' => 'nullable|date']);
        // Di riwayat, filter yang dipakai adalah keputusan, bukan status dokumen saat ini
        $r->query->remove('status');

        return IrrApprovalHistory::query()
            ->whereIn('irr_document_id', $this->docs($r)->select('id'))
            ->when($r->action, fn ($q, $v) => $q->where('action', $v))
            ->when($r->from, fn ($q, $v) => $q->where('acted_at', '>=', $this->wib($v)->startOfDay()->setTimezone(config('app.timezone'))))
            ->when($r->to, fn ($q, $v) => $q->where('acted_at', '<=', $this->wib($v)->endOfDay()->setTimezone(config('app.timezone'))))
            ->with('document:id,document_no,irr_type,site_id,permit_id', 'document.site:site_id,site_name', 'user:id,name')
            ->latest('acted_at')->latest('id');
    }

    // Ubah satu keputusan jadi baris laporan dengan label yang mudah dibaca
    private function historyRow(IrrApprovalHistory $h): array
    {
        $stages = ['DRAFT' => 'Building Relation', 'VERIF_1' => 'Verifikasi 1', 'VERIF_2' => 'Verifikasi 2'];
        $actions = ['SUBMIT' => 'Dikirim', 'APPROVE' => 'Disetujui', 'REJECT' => 'Ditolak', 'RESUBMIT' => 'Dikirim ulang'];
        $d = $h->document;

        return [
            'id' => $h->id, 'acted_at' => $h->acted_at?->toIso8601String(),
            'document_no' => $d->document_no, 'irr_type' => $d->irr_type, 'site_name' => $d->site?->site_name, 'permit' => $d->permit_id,
            'user' => $h->user?->name, 'stage' => $stages[$h->stage] ?? str_replace('APPROVAL_LVL_', 'Approval ', (string) $h->stage),
            'action' => $actions[$h->action] ?? $h->action, 'reason' => $h->reason,
        ];
    }

    // Halaman riwayat di layar
    public function historyPage(Request $r)
    {
        $rows = $this->history($r)->paginate(20)->withQueryString()->through(fn ($h) => $this->historyRow($h));

        return Inertia::render('Reports/History', ['rows' => $rows, 'filters' => $r->only('q', 'by', 'action', 'permit_id', 'type', 'from', 'to'), 'permits' => $this->permits()]);
    }

    // Unduh semua baris sesuai filter sebagai file Excel
    public function historyExport(Request $r)
    {
        $head = ['Waktu (WIB)', 'Nomor dokumen', 'Jenis', 'Site', 'Produk', 'Oleh', 'Tahap', 'Keputusan', 'Alasan / catatan'];
        $data = $this->history($r)->get()->map(function ($h) {
            $x = $this->historyRow($h);

            return [$h->acted_at?->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '', $x['document_no'], $x['irr_type'] === 'RENEWAL' ? 'Renewal' : 'New',
                $x['site_name'], $x['permit'], $x['user'], $x['stage'], $x['action'], $x['reason']];
        })->all();

        return SimpleXlsx::download('irr-document-history.xlsx', [$head, ...$data]);
    }

    // Unduh ZIP: Excel riwayat + satu folder lampiran (semua versi) per dokumen, sesuai filter
    public function historyZip(Request $r)
    {
        $docs = IrrDocument::whereIn('id', $this->history($r)->reorder()->select('irr_document_id'))->with('attachments')->orderBy('id')->get();
        $excel = $this->historyExport($r)->getFile()->getPathname();
        $tmp = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive;
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFile($excel, 'irr-document-history.xlsx');
        $disk = Storage::disk('local');
        $missing = [];
        foreach ($docs as $d) {
            $folder = str_replace('/', '-', $d->document_no);
            foreach ($d->attachments->sortBy(['file_type', 'version', 'id']) as $a) {
                // Nama asli dari pengunggah dibersihkan supaya tidak bisa keluar dari folder saat diekstrak
                $name = "{$a->file_type}-v{$a->version}-{$a->id}-".preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+|\.{2,}/', '_', $a->original_name);
                if ($disk->exists($a->file_path)) {
                    $zip->addFile($disk->path($a->file_path), "{$folder}/{$name}");
                } else {
                    $missing[] = "{$d->document_no}: {$a->original_name}";
                }
            }
            // Admin mengambil salinan berkas, jadi dicatat di jejak aktivitas dokumen
            AuditLogService::record('DOWNLOAD_FILE', 'Unduh ZIP laporan riwayat', $d, null, ['file' => 'ZIP semua lampiran']);
        }
        if ($missing) {
            $zip->addFromString('berkas-tidak-ditemukan.txt', implode("\n", $missing));
        }
        $zip->close();
        unlink($excel); // baru boleh dihapus setelah ZIP ditutup

        return response()->download($tmp, 'irr-document-history.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    // Daftar permit untuk dropdown filter
    private function permits()
    {
        return \App\Models\MasterPermit::orderBy('permit_id')->pluck('permit_id');
    }
}
