<?php

namespace Tests\Feature;

use App\Models\IrrDocument;
use App\Models\User;
use App\Services\WorkflowEngine;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function u(string $nik) { return User::where('nik', $nik)->first(); }

    private function approvedDoc(): IrrDocument
    {
        $wf = app(WorkflowEngine::class);
        $as = fn (string $nik) => tap($this->u($nik), fn ($u) => $this->actingAs($u)); // aktor tercatat di audit log
        $d = $wf->create($as('111001'), 'IBC', 'JKT001', 7, 2026);
        $wf->submit($d, $as('111001'));
        $wf->submit($d, $as('111002'));
        $wf->uploadParaf($d, $as('111003'), 'p.pdf');
        $d = $wf->submit($d, $as('111003'));
        foreach (['111004', '111005', '111006', '111007', '111008'] as $nik) {
            $d = $wf->approve($d, $as($nik));
        }

        return $d;
    }

    public function test_timeline_rows_and_access(): void
    {
        $this->seed(DatabaseSeeder::class);
        $d = $this->approvedDoc();

        $this->actingAs($this->u('111001'))->get('/reports/timeline')->assertInertia(fn ($p) => $p->where('levels', 5)->has('rows.data', 1)
            ->where('rows.data.0.document_no', $d->document_no)->where('rows.data.0.done', true)
            ->has('rows.data.0.points', 9)->where('rows.data.0.points.8', fn ($v) => $v !== null)); // approval ke-5 terisi
        $this->actingAs(User::create(['nik' => '111090', 'name' => 'BR Lain', 'email' => 'br2@ibs.id', 'password' => 'password', 'department' => 'BR', 'role' => 'INITIATOR']))
            ->get('/reports/timeline')->assertInertia(fn ($p) => $p->has('rows.data', 0)); // bukan pihak terlibat
        $this->actingAs($this->u('111000'))->get('/reports/timeline')->assertInertia(fn ($p) => $p->has('rows.data', 1)); // Admin memantau semua
        $this->get("/documents/{$d->id}")->assertForbidden(); // tetap tidak boleh membuka isi dokumen
    }

    public function test_timeline_excel_export_is_valid(): void
    {
        $this->seed(DatabaseSeeder::class);
        $d = $this->approvedDoc();
        $this->actingAs($this->u('111001'));

        foreach (['timeline'] as $kind) {
            $res = $this->get("/reports/{$kind}/export")->assertOk();
            $file = $res->baseResponse->getFile()->getPathname();
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($file) === true);
            $this->assertStringContainsString($d->document_no, $zip->getFromName('xl/worksheets/sheet1.xml'));
            $zip->close();
            copy($file, sys_get_temp_dir()."/irr-$kind-test.xlsx"); // diperiksa openpyxl di luar tes
        }
    }
}
