<?php

namespace Tests\Feature;

use App\Models\IrrDocument;
use App\Models\User;
use App\Services\WorkflowEngine;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private WorkflowEngine $wf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->wf = app(WorkflowEngine::class);
    }

    private function u(string $nik): User { return User::where('nik', $nik)->first(); }

    /** Bawa dokumen sampai IN_APPROVAL level 1. */
    private function toApproval(string $permit): IrrDocument
    {
        $d = $this->wf->create($this->u('111001'), $permit, 'JKT001', 7, 2026);
        $this->wf->submit($d, $this->u('111001'));
        $this->wf->submit($d, $this->u('111002'));
        $this->wf->uploadParaf($d, $this->u('111003'), 'paraf.pdf');
        return $this->wf->submit($d, $this->u('111003'));
    }

    // Draft belum bernomor; nomor dibuat saat dikirim, urut bersama lintas produk, reset tiap tahun
    public function test_numbering_and_year_reset(): void
    {
        $send = function (string $permit, string $date) {
            $this->travelTo(\Illuminate\Support\Carbon::parse($date));
            $d = $this->wf->create($this->u('111001'), $permit, 'JKT001', 1, 2000);
            $this->assertNull($d->sequence_no);

            return $this->wf->submit($d, $this->u('111001'))->document_no;
        };
        $this->assertSame('IRR/IBC/07/2026/0001', $send('IBC', '2026-07-15'));
        $this->assertSame('IRR/IBC/07/2026/0002', $send('IBC', '2026-07-15'));
        $this->assertSame('IRR/OPN/07/2026/0003', $send('OPN', '2026-07-15')); // urutan bersama lintas produk
        $this->assertSame('IRR/IBC/01/2027/0001', $send('IBC', '2027-01-10'));
    }

    public function test_full_approval(): void
    {
        $d = $this->toApproval('IBC');
        $this->assertSame([1, 'IN_APPROVAL'], [$d->current_approval_level, $d->status]);
        foreach (['111004', '111005', '111006', '111007'] as $nik) {
            $d = $this->wf->approve($d, $this->u($nik));
            $this->assertSame('IN_APPROVAL', $d->status);
        }
        $d = $this->wf->approve($d, $this->u('111008')); // approver ke-5 (terakhir)
        $this->assertSame('APPROVED', $d->status);
    }

    public function test_rejection_routing(): void
    {
        $d = $this->wf->create($this->u('111001'), 'IBC', 'JKT001', 7, 2026);
        $this->wf->submit($d, $this->u('111001'));
        $d = $this->wf->reject($d, $this->u('111002'), 'data kurang'); // C1 -> BR
        $this->assertSame(['REVISION_REQUIRED', 'VERIF_1'], [$d->status, $d->rejected_from_stage]);
        $this->wf->submit($d, $this->u('111001'));
        $this->wf->submit($d, $this->u('111002'));
        $d = $this->wf->reject($d, $this->u('111003'), 'capex salah'); // C2 -> C1
        $this->assertSame('VERIF_2', $d->rejected_from_stage);
        $this->wf->submit($d, $this->u('111002')); // C1 kirim ulang -> VERIF_2
        $this->assertSame('VERIF_2', $d->refresh()->status);
    }

    public function test_type1_resumes_at_rejecting_level_type2_restarts(): void
    {
        foreach ([1 => 2, 2 => 1] as $mode => $expectedLevel) {
            \App\Models\Setting::updateOrCreate(['key' => 'workflow_type'], ['value' => $mode]);
            $d = $this->toApproval('IBC');
            $this->wf->approve($d, $this->u('111004'));
            $d = $this->wf->reject($d, $this->u('111005'), 'revisi'); // level 2 menolak
            $this->assertSame(['REVISION_REQUIRED', 'APPROVAL_LVL_2'], [$d->status, $d->rejected_from_stage]);
            $d = $this->wf->submit($d, $this->u('111003'), 'sudah diperbaiki');
            $this->assertSame(['RESUBMIT', 'sudah diperbaiki'], array_values($d->histories()->get()->last()->only(['action', 'reason'])));
            $this->assertSame(['IN_APPROVAL', $expectedLevel], [$d->status, $d->current_approval_level], "mode $mode");
        }
    }

    // Penerima email saat ditolak dan dikirim ulang: tipe 1 tidak boleh mengenai approver level di bawah penolak
    public function test_reject_and_resubmit_email_recipients(): void
    {
        config(['services.email_api.endpoint' => 'http://email.test', 'services.email_api.redirect_to' => null]);
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['status' => true])]);
        $mail = fn (string $nik) => \App\Models\ApprovalConfig::where(['permit_id' => 'IBC', 'nik' => $nik])->value('email_approval');
        // Alamat yang dikirimi sejak pemanggilan terakhir
        $seen = 0;
        $sent = function () use (&$seen) {
            $all = \Illuminate\Support\Facades\Http::recorded()->map(fn ($p) => $p[0]['email_to'][0]);
            $new = $all->slice($seen)->values()->all();
            $seen = $all->count();

            return $new;
        };

        foreach ([1 => [['111003'], ['111005']], 2 => [['111003', '111004'], ['111004']]] as $mode => [$onReject, $onResubmit]) {
            \App\Models\Setting::updateOrCreate(['key' => 'workflow_type'], ['value' => $mode]);
            $d = $this->toApproval('IBC');
            $this->wf->approve($d, $this->u('111004'));
            $sent();
            $d = $this->wf->reject($d, $this->u('111005'), 'revisi berkas');
            $this->assertSame(array_map($mail, $onReject), $sent(), "tolak tipe $mode");
            $this->wf->submit($d, $this->u('111003'), 'sudah diperbaiki');
            $this->assertSame(array_map($mail, $onResubmit), $sent(), "kirim ulang tipe $mode");
        }
    }

    public function test_guards(): void
    {
        $d = $this->wf->create($this->u('111001'), 'IBC', 'JKT001', 7, 2026);
        $this->wf->submit($d, $this->u('111001'));
        $this->expectException(AuthorizationException::class);
        $this->wf->submit($d, $this->u('111003')); // Checker 2 tidak boleh menyelesaikan Verif 1
    }

    public function test_reject_requires_reason(): void
    {
        $d = $this->wf->create($this->u('111001'), 'IBC', 'JKT001', 7, 2026);
        $this->wf->submit($d, $this->u('111001'));
        $this->expectException(DomainException::class);
        $this->wf->reject($d, $this->u('111002'), ' ');
    }
}
