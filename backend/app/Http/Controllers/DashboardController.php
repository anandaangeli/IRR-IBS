<?php

namespace App\Http\Controllers;

use App\Models\ApprovalConfig;
use App\Models\IrrDocument;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $u = request()->user();
        // Hitung dokumen milik user dengan status tertentu
        $count = fn (array $statuses) => IrrDocument::involving($u)->whereIn('status', $statuses)->count();

        // Jumlah dokumen yang menunggu verifikasi, tergantung peran checker
        $verif = match ($u->role) {
            'CHECKER1' => $count(['VERIF_1']),
            'CHECKER2' => $count(['VERIF_2', 'PRE_APPROVED_PARAF']),
            default => 0,
        };

        // Approver: hanya dokumen yang sedang di level miliknya (approval matrix per permit).
        $approval = 0;
        if ($u->role === 'APPROVER') {
            $mine = ApprovalConfig::active()->where(['type' => 'APPROVAL', 'nik' => $u->nik])->get(['permit_id', 'lvl_approval']);
            $approval = IrrDocument::involving($u)->where('status', 'IN_APPROVAL')
                ->where(fn ($q) => $mine->each(fn ($c) => $q->orWhere(fn ($w) => $w->where('permit_id', $c->permit_id)->where('current_approval_level', $c->lvl_approval))))
                ->when($mine->isEmpty(), fn ($q) => $q->whereRaw('1=0'))->count();.
        }

        // 8 dokumen teratas yang menunggu tindakan user
        $queue = app(\App\Services\WorkflowEngine::class)->queue($u, 8)
            ->map(fn ($d) => $d->only('id', 'document_no', 'status', 'irr_type', 'site_id', 'updated_at') + ['site_name' => $d->site?->site_name]);

        // Angka ringkasan (KPI) untuk kartu di dashboard
        return Inertia::render('Dashboard', ['queue' => $queue, 'kpi' => [
            'active' => IrrDocument::involving($u)->where('status', '!=', 'APPROVED')->count(),
            'verif' => $verif,
            'approval' => $approval,
            'approved' => $count(['APPROVED']),
            'revision' => $count(['REVISION_REQUIRED']),
        ]]);
    }
}
