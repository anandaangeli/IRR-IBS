<?php

namespace App\Http\Controllers;

use App\Models\IrrDocument;
use Inertia\Inertia;

class DashboardController extends Controller
{
    // Dashboard: jumlah dokumen per kelompok dan 8 antrean teratas
    public function __invoke()
    {
        $u = request()->user();
        // Tiga kelompok yang tidak tumpang tindih: perlu tindakan saya, sedang diproses pihak lain, disetujui
        $mine = app(\App\Services\WorkflowEngine::class)->queue($u);
        $queue = $mine->take(8)
            ->map(fn ($d) => $d->only('id', 'document_no', 'status', 'irr_type', 'site_id', 'updated_at', 'revised') + ['site_name' => $d->site?->site_name]);

        return Inertia::render('Dashboard', ['queue' => $queue, 'kpi' => [
            'mine' => $mine->count(),
            'progress' => IrrDocument::involving($u)->where('status', '!=', 'APPROVED')->whereNotIn('id', $mine->pluck('id'))->count(),
            'approved' => IrrDocument::involving($u)->where('status', 'APPROVED')->count(),
        ]]);
    }
}
