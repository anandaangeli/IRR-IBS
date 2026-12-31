<?php

namespace App\Http\Controllers;

use App\Models\ApprovalConfig;
use App\Models\IrrDocument;
use App\Models\MasterPermit;
use App\Services\WorkflowEngine;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
    // Dashboard: jumlah dokumen per kelompok dan 5 antrean teratas
    public function __invoke(WorkflowEngine $wf)
    {
        $u = request()->user();
        if ($u->role === 'ADMIN') {
            return $this->admin($wf);
        }
        // Tiga kelompok yang tidak tumpang tindih: perlu tindakan saya, sedang diproses pihak lain, disetujui
        $mine = $wf->queue($u);
        $queue = $mine->take(5)
            ->map(fn ($d) => $d->only('id', 'document_no', 'status', 'irr_type', 'site_id', 'updated_at', 'revised') + ['site_name' => $d->site?->site_name]);

        return Inertia::render('Dashboard', ['queue' => $queue, 'kpi' => [
            'mine' => $mine->count(),
            'progress' => IrrDocument::involving($u)->where('status', '!=', 'APPROVED')->whereNotIn('id', $mine->pluck('id'))->count(),
            'approved' => IrrDocument::involving($u)->where('status', 'APPROVED')->count(),
        ]]);
    }

    // Dashboard Admin: ringkasan semua dokumen, yang paling lama menunggu, dan pengaturan yang perlu dicek
    private function admin(WorkflowEngine $wf)
    {
        $running = fn () => IrrDocument::whereNotIn('status', ['DRAFT', 'APPROVED']);
        // Waktu selesai = keputusan terakhir pada dokumen yang sudah disetujui
        $done = IrrDocument::where('status', 'APPROVED')->withMax('histories', 'acted_at')->get(['id', 'created_at'])
            ->filter(fn ($d) => $d->histories_max_acted_at);
        $finished = fn ($d) => Carbon::parse($d->histories_max_acted_at);
        $days = $done->avg(fn ($d) => $d->created_at->diffInSeconds($finished($d))) / 86400;

        $stuck = $running()->with('site:site_id,site_name', 'creator')->withMax('histories', 'acted_at')
            ->orderBy('histories_max_acted_at')->take(5)->get()
            ->map(fn ($d) => $d->only('id', 'document_no', 'status', 'site_id') + [
                'site_name' => $d->site?->site_name,
                'waiting' => $wf->waitingFor($d),
                'days' => (int) Carbon::parse($d->histories_max_acted_at ?? $d->created_at)->diffInDays(now()),
            ]);

        return Inertia::render('AdminDashboard', ['stuck' => $stuck, 'issues' => $this->issues(), 'kpi' => [
            'running' => $running()->where('status', '!=', 'REVISION_REQUIRED')->count(),
            'revision' => IrrDocument::where('status', 'REVISION_REQUIRED')->count(),
            'approved' => $done->filter(fn ($d) => $finished($d)->isSameMonth(now()))->count(),
            'days' => $done->isEmpty() ? null : round($days, 3),
        ]]);
    }

    // Pengaturan approval yang bisa membuat dokumen macet: [judul, keterangan, halaman untuk memperbaiki]
    private function issues(): array
    {
        $issues = [];
        $usable = fn ($c) => $c->user && $c->user->is_active && ! $c->user->trashed();
        $active = ApprovalConfig::active()->with('user')->get()->filter($usable)->groupBy('permit_id');
        foreach (MasterPermit::where('is_active', true)->orderBy('permit_id')->pluck('permit_id') as $permit) {
            $missing = ['CHECKER1' => 'Level 1', 'CHECKER2' => 'Level 2', 'APPROVAL' => 'Level 3'];
            $missing = array_values(array_diff_key($missing, ($active[$permit] ?? collect())->keyBy('type')->all()));
            if ($missing) {
                $issues[] = ["Produk {$permit} belum lengkap", 'Belum ada petugas aktif di '.implode(', ', $missing).'.', '/admin/approvals'];
            }
        }

        // Delegasi: baris yang punya tanggal selesai dan sudah lewat atau tinggal 7 hari
        ApprovalConfig::with('user')->whereNotNull('valid_to')->where('valid_to', '<=', today()->addDays(7))->get()
            ->groupBy(fn ($c) => $c->nik.'|'.$c->valid_to->toDateString())
            ->each(function ($rows) use (&$issues) {
                $c = $rows->first();
                $state = $c->valid_to->lt(today()) ? 'sudah berakhir' : 'segera berakhir';
                $issues[] = ["Delegasi {$state}", ($c->user?->name ?? $c->nik).' ('.$rows->pluck('permit_id')->unique()->implode(', ').'), sampai '.$c->valid_to->locale('id')->translatedFormat('d M Y').'.', '/admin/approvals'];
            });

        // Petugas yang sudah nonaktif tapi masih terdaftar
        ApprovalConfig::with('user')->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', today()))->get()
            ->reject($usable)->groupBy('nik')
            ->each(function ($rows, $nik) use (&$issues) {
                $issues[] = ['Pengguna nonaktif masih terdaftar', ($rows->first()->user?->name ?? $nik).' di produk '.$rows->pluck('permit_id')->unique()->implode(', ').'.', '/admin/approvals'];
            });

        return $issues;
    }
}
