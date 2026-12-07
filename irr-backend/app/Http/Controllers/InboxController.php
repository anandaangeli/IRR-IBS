<?php

namespace App\Http\Controllers;

use App\Services\WorkflowEngine;
use Inertia\Inertia;

class InboxController extends Controller
{
    // Daftar dokumen yang menunggu tindakan user yang sedang login
    public function __invoke(WorkflowEngine $wf)
    {
        return Inertia::render('Inbox', [
            'docs' => $wf->queue(request()->user())->map(fn ($d) => $d->only('id', 'document_no', 'status', 'irr_type', 'permit_id', 'site_id', 'updated_at', 'revised') + ['site_name' => $d->site?->site_name, 'permit_desc' => $d->permit?->permit_desc]),
        ]);
    }
}
