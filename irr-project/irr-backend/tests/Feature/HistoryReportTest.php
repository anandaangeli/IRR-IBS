<?php

namespace Tests\Feature;

use App\Models\IrrDocument;
use App\Models\User;
use App\Services\WorkflowEngine;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

// Laporan Riwayat Dokumen: khusus Admin, bisa disaring dan diunduh
class HistoryReportTest extends TestCase
{
    use RefreshDatabase;

    private function u(string $nik) { return User::where('nik', $nik)->first(); }

    // Dokumen yang sudah dikirim BR, lalu ditolak Corporate Finance
    private function rejectedDoc(): IrrDocument
    {
        $this->seed(DatabaseSeeder::class);
        $wf = app(WorkflowEngine::class);
        $as = fn (string $nik) => tap($this->u($nik), fn ($u) => $this->actingAs($u));
        $d = $wf->create($as('111001'), 'IBC', 'JKT001', 7, 2026);
        $wf->submit($d, $as('111001'));
        $wf->reject($d->fresh(), $as('111002'), 'Data kurang');

        return $d->fresh();
    }

    // Isi sheet Excel hasil unduhan
    private function sheet(string $query = ''): string
    {
        $res = $this->get("/admin/history/export{$query}")->assertOk();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()) === true);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        return $xml;
    }

    public function test_only_admin_can_open_and_export(): void
    {
        $this->rejectedDoc();
        $this->actingAs($this->u('111001'))->get('/admin/history')->assertForbidden();
        $this->get('/admin/history/export')->assertForbidden();
        $this->actingAs($this->u('111000'))->get('/admin/history')->assertOk();
    }

    public function test_rows_are_newest_first_and_filterable(): void
    {
        $d = $this->rejectedDoc();
        $this->actingAs($this->u('111000'));

        $this->get('/admin/history')->assertInertia(fn ($p) => $p->component('Reports/History')
            ->has('rows.data', 2)
            ->where('rows.data.0.document_no', $d->document_no)
            ->where('rows.data.0.action', 'Ditolak')
            ->where('rows.data.0.stage', 'Verifikasi 1')
            ->where('rows.data.0.reason', 'Data kurang')
            ->where('rows.data.1.action', 'Dikirim')
            ->where('rows.data.1.stage', 'Building Relation'));

        $this->get('/admin/history?permit_id=OPN')->assertInertia(fn ($p) => $p->has('rows.data', 0));
        $this->get('/admin/history?q=tidak-ada')->assertInertia(fn ($p) => $p->has('rows.data', 0));
        $today = now('Asia/Jakarta')->toDateString(); // filter riwayat memakai tanggal WIB
        $this->get("/admin/history?from={$today}&to={$today}")->assertInertia(fn ($p) => $p->has('rows.data', 2));
        $this->get('/admin/history?from='.now('Asia/Jakarta')->addDay()->toDateString())->assertInertia(fn ($p) => $p->has('rows.data', 0));
        $this->get('/admin/history?to='.now('Asia/Jakarta')->subDay()->toDateString())->assertInertia(fn ($p) => $p->has('rows.data', 0));
    }

    public function test_time_and_date_filter_use_wib(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-03-01 18:30', 'UTC')); // = 2 Maret 01.30 WIB
        $this->rejectedDoc();
        $this->actingAs($this->u('111000'));

        $this->get('/admin/history?from=2026-03-02&to=2026-03-02')->assertInertia(fn ($p) => $p->has('rows.data', 2));
        $this->get('/admin/history?from=2026-03-01&to=2026-03-01')->assertInertia(fn ($p) => $p->has('rows.data', 0));
        $this->assertStringContainsString('02/03/2026 01:30', $this->sheet());
    }

    public function test_zip_contains_excel_and_attachments(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $d = $this->rejectedDoc();
        // Dua versi berkas yang sama, satu nama berbahaya, dan satu berkas yang hilang dari disk
        foreach ([[1, 'studi.pdf', true], [2, 'studi.pdf', true], [3, '../../jahat.pdf', true], [4, 'hilang.pdf', false]] as [$v, $name, $exists]) {
            if ($exists) {
                \Illuminate\Support\Facades\Storage::disk('local')->put("irr/{$d->id}/{$v}.pdf", "isi-{$v}");
            }
            $d->attachments()->create(['file_type' => 'OTHER', 'version' => $v, 'original_name' => $name, 'file_path' => "irr/{$d->id}/{$v}.pdf",
                'file_size' => 5, 'mime_type' => 'application/pdf', 'uploaded_by' => $d->created_by]);
        }
        $this->actingAs($this->u('111001'))->get('/admin/history/zip')->assertForbidden();
        $this->actingAs($this->u('111000'));

        $open = function (string $query) {
            $res = $this->get("/admin/history/zip{$query}")->assertOk();
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()) === true);
            $names = array_map(fn ($i) => $zip->getNameIndex($i), range(0, $zip->numFiles - 1));

            return [$zip, $names];
        };

        [$zip, $names] = $open('');
        $folder = str_replace('/', '-', $d->document_no);
        $this->assertContains('irr-document-history.xlsx', $names);
        $files = array_values(array_filter($names, fn ($n) => str_starts_with($n, "{$folder}/")));
        $this->assertCount(3, $files);
        $this->assertSame(['isi-1', 'isi-2', 'isi-3'], array_map(fn ($n) => $zip->getFromName($n), $files));
        foreach ($names as $n) {
            $this->assertStringNotContainsString('..', $n);
        }
        $this->assertStringContainsString('hilang.pdf', $zip->getFromName('berkas-tidak-ditemukan.txt'));
        $zip->close();
        $this->assertDatabaseHas('irr_activity_logs', ['irr_document_id' => $d->id, 'event_type' => 'DOWNLOAD_FILE']);

        [$zip, $names] = $open('?permit_id=OPN');
        $this->assertSame(['irr-document-history.xlsx'], $names);
        $zip->close();
    }

    public function test_export_follows_filters_and_skips_deleted_documents(): void
    {
        $d = $this->rejectedDoc();
        $this->actingAs($this->u('111000'));

        $xml = $this->sheet();
        $this->assertStringContainsString($d->document_no, $xml);
        $this->assertStringContainsString('Data kurang', $xml);
        $this->assertStringNotContainsString($d->document_no, $this->sheet('?permit_id=OPN'));

        $d->delete();
        $this->assertStringNotContainsString($d->document_no, $this->sheet());
    }
}
