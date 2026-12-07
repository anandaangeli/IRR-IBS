<?php

namespace Tests\Feature;

use App\Models\IrrApprovalHistory;
use App\Models\IrrDocument;
use App\Models\User;
use App\Support\QrSign;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrVerifyTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_link_shows_signer_and_tampered_or_unsigned_is_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);
        $u = User::first();
        $doc = IrrDocument::create(['document_no' => 'IRR/IBC/07/2026/0001', 'permit_id' => 'IBC', 'site_id' => 'JKT001', 'month' => 7, 'year' => 2026, 'sequence_no' => 1, 'created_by' => $u->id, 'status' => 'APPROVED']);
        $h = IrrApprovalHistory::create(['irr_document_id' => $doc->id, 'user_id' => $u->id, 'stage' => 'APPROVAL_LVL_2', 'action' => 'APPROVE', 'acted_at' => now()]);

        $this->get(QrSign::url($doc->id, $h->id))->assertOk()->assertSee($u->name)->assertSee('Approved by system')->assertDontSee($u->nik);
        $this->get(QrSign::url($doc->id, 'prep'))->assertOk()->assertSee('Prepared by');
        $this->get("/v/{$doc->id}/{$h->id}/0000000000000000")->assertForbidden();
        $u2 = QrSign::url($doc->id, $h->id);
        $this->get(substr($u2, 0, -1).(substr($u2, -1) === '0' ? '1' : '0'))->assertForbidden();
        $this->assertStringContainsString('<image', QrSign::svg(QrSign::url($doc->id, 'prep'), 90));
    }
}
