<?php

namespace Tests\Feature;

use App\Models\IrrDocument;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Carbon::setTestNow('2026-07-15'); // bulan/tahun dokumen otomatis dari tanggal sekarang
    }

    private function as(string $nik) { return $this->actingAs(User::where('nik', $nik)->first()); }

    public function test_simpan_dan_kirim_langsung_ke_verifikasi_satu(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $f = fn () => UploadedFile::fake()->create('a.pdf', 10);
        $data = ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW', 'files' => ['CUSTOMER_REVENUE' => $f(), 'LAYOUT_BUILDING' => $f(), 'ANTENNA_POLE' => $f()]];

        $this->as('111001')->post('/documents', $data)->assertSessionHas('success');
        $this->assertSame('DRAFT', IrrDocument::latest('id')->first()->status);
        $this->post('/documents', ['send' => 1] + $data)->assertSessionHas('success');
        $this->assertSame('VERIF_1', IrrDocument::latest('id')->first()->status);
        // Tabel Dokumen IRR: draft boleh diubah dan dihapus, yang sudah dikirim tidak
        $this->get('/documents')->assertInertia(fn ($p) => $p->where('docs.data.0.acts', ['edit' => false, 'delete' => false])->where('docs.data.1.acts', ['edit' => true, 'delete' => true]));
        // Draft boleh tanpa berkas, tapi tidak bisa dikirim sebelum lengkap
        $this->post('/documents', ['files' => []] + $data)->assertSessionHasNoErrors();
        $doc = IrrDocument::latest('id')->first();
        $this->post("/documents/{$doc->id}/submit")->assertSessionHasErrors('action');
    }

    // Renewal: Riwayat P&L dari IRR terakhir yang disetujui bisa dipakai ulang, disalin dengan nama renewal-
    public function test_renewal_can_reuse_pnl_from_last_approved_irr(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $u = User::where('nik', '111001')->first();
        $old = IrrDocument::create(['document_no' => 'IRR/IBC/01/2025/0001', 'permit_id' => 'IBC', 'site_id' => 'JKT001', 'month' => 1, 'year' => 2025, 'sequence_no' => 1, 'status' => 'APPROVED', 'created_by' => User::where('nik', '111002')->value('id')]);
        Storage::disk('local')->put('irr/old/pnl.pdf', 'x');
        $pnl = $old->attachments()->create(['file_type' => 'PNL_HISTORY', 'version' => 1, 'original_name' => 'pnl.pdf', 'file_path' => 'irr/old/pnl.pdf', 'file_size' => 1, 'mime_type' => 'application/pdf', 'uploaded_by' => $u->id]);
        $this->as('111001')->getJson('/documents/site-history?site_id=JKT001')->assertJsonPath('history.document_no', 'IRR/IBC/01/2025/0001')->assertJsonPath('history.list.0.pnl_id', $pnl->id);
        $lay = $old->attachments()->create(['file_type' => 'LAYOUT_BUILDING', 'version' => 1, 'original_name' => 'layout.pdf', 'file_path' => 'irr/old/pnl.pdf', 'file_size' => 1, 'mime_type' => 'application/pdf', 'uploaded_by' => $u->id]);
        $this->getJson('/documents/site-history?site_id=JKT001')->assertJsonPath('history.list.0.docs.1.url', "/attachments/{$lay->id}/view"); // berkas lain hanya untuk dilihat
        $this->get("/attachments/{$lay->id}/view")->assertOk();
        $this->get("/attachments/{$pnl->id}/view")->assertOk(); // pembuat dokumen boleh melihat P&L acuan
        $newer = IrrDocument::create(['document_no' => 'IRR/IBC/01/2026/0001', 'permit_id' => 'IBC', 'site_id' => 'JKT001', 'month' => 1, 'year' => 2026, 'sequence_no' => 1, 'status' => 'APPROVED', 'created_by' => $u->id]);
        $newer->attachments()->create(['file_type' => 'PNL_HISTORY', 'version' => 1, 'original_name' => 'n.pdf', 'file_path' => 'irr/old/pnl.pdf', 'file_size' => 1, 'mime_type' => 'application/pdf', 'uploaded_by' => $u->id]);
        $this->get("/attachments/{$pnl->id}/view")->assertForbidden(); // sudah ada IRR yang lebih baru: yang lama bukan acuan lagi
        $newer->forceDelete();
        $this->getJson('/documents/site-history?site_id=LAIN')->assertJsonPath('history', null);
        // P&L baris asli = lembar final; bisa dibuka lewat hak riwayat walau bukan pembuatnya, dan tertutup kalau haknya dicabut
        $old->update(['created_by' => User::where('nik', '111002')->value('id')]);
        $sheet = "/documents/{$old->id}/pre-irr?final=1";
        $this->getJson('/documents/site-history?site_id=JKT001')->assertJsonPath('history.list.0.pnl_url', $sheet);
        $this->get($sheet)->assertOk();
        \Illuminate\Support\Facades\DB::table('role_permissions')->where('permission', 'view_history')->delete();
        $this->get($sheet)->assertForbidden();
        $this->getJson('/documents/site-history?site_id=JKT001')->assertJsonPath('history', null);
        \Illuminate\Support\Facades\DB::table('role_permissions')->insert(['role' => 'INITIATOR', 'permission' => 'view_history']);

        $f = fn () => UploadedFile::fake()->create('a.pdf', 10);
        $data = ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'RENEWAL', 'send' => 1, 'files' => ['CUSTOMER_REVENUE' => $f(), 'LAYOUT_BUILDING' => $f(), 'ANTENNA_POLE' => $f()]];
        $this->post('/documents', $data)->assertSessionHasErrors('files.PNL_HISTORY'); // tanpa P&L dan tanpa pakai ulang
        $this->post('/documents', ['reuse_pnl' => $pnl->id, 'irr_type' => 'NEW'] + $data)->assertSessionHasErrors('reuse_pnl'); // hanya Renewal
        $this->post('/documents', ['reuse_pnl' => $pnl->id] + $data)->assertSessionHasNoErrors();
        $new = IrrDocument::latest('id')->first();
        $this->assertSame('VERIF_1', $new->status);
        $this->assertSame('renewal-pnl.pdf', $new->attachments()->where('file_type', 'PNL_HISTORY')->value('original_name'));
    }

    // Data contoh: riwayat P&L tiruan bisa dilihat dan dipakai ulang selama saklarnya menyala
    public function test_renewal_dummy_pnl_history(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        config(['services.pnl_history.dummy' => true]);
        $h = $this->as('111001')->getJson('/documents/site-history?site_id=JKT001&years=0')->assertJsonPath('history.dummy', true)->assertJsonCount(3, 'history.list')->json('history');
        $this->assertSame(now()->year - 1, $h['year']); // terbaru paling atas
        $this->assertCount(3, $h['list'][0]['docs']);
        $this->get($h['list'][0]['docs'][0]['url'])->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get($h['list'][1]['pnl_url'])->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $f = fn () => UploadedFile::fake()->create('a.pdf', 10);
        $this->post('/documents', ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'RENEWAL', 'send' => 1, 'reuse_pnl' => $h['list'][1]['pnl_id'],
            'files' => ['CUSTOMER_REVENUE' => $f(), 'LAYOUT_BUILDING' => $f(), 'ANTENNA_POLE' => $f()]])->assertSessionHasNoErrors();
        $this->assertSame("renewal-pnl-contoh-{$h['list'][1]['year']}.pdf", IrrDocument::first()->attachments()->where('file_type', 'PNL_HISTORY')->value('original_name'));
        config(['services.pnl_history.dummy' => false]);
        $this->get($h['list'][1]['pnl_url'])->assertNotFound();
    }

    // Berkas ZIP boleh diunggah, selain PDF, Office, dan gambar
    public function test_zip_files_are_accepted(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $zip = UploadedFile::fake()->create('lampiran.zip', 10, 'application/zip');
        $this->as('111001')->post('/documents', ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW', 'files' => ['ANTENNA_POLE' => $zip]])->assertSessionHasNoErrors();
        $this->post('/documents', ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW', 'files' => ['ANTENNA_POLE' => UploadedFile::fake()->create('x.exe', 10)]])->assertSessionHasErrors('files.ANTENNA_POLE');
    }

    public function test_br_creates_uploads_submits_and_checker_rejects_back(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $files = fn () => ['CUSTOMER_REVENUE' => UploadedFile::fake()->create('a.pdf', 10), 'LAYOUT_BUILDING' => UploadedFile::fake()->create('b.pdf', 10), 'ANTENNA_POLE' => UploadedFile::fake()->create('c.pdf', 10)];
        $base = ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW', 'month' => 7, 'year' => 2026];

        $this->as('111003')->post('/documents', $base + ['files' => $files()])->assertForbidden(); // bukan BR
        $this->as('111001')->post('/documents', ['send' => 1, 'irr_type' => 'RENEWAL', 'files' => ['LAYOUT_BUILDING' => UploadedFile::fake()->create('b.pdf', 10)]] + $base)->assertSessionHasErrors(['files.CUSTOMER_REVENUE', 'files.PNL_HISTORY']);
        $this->post('/documents', ['send' => 1] + $base)->assertSessionHasErrors(['files.CUSTOMER_REVENUE', 'files.LAYOUT_BUILDING', 'files.ANTENNA_POLE'])
            ->assertSessionDoesntHaveErrors(['files.PNL_HISTORY']); // New: tiga berkas wajib, tanpa Riwayat P&L
        $this->post('/documents', $base + ['files' => $files()])->assertRedirect();
        $doc = IrrDocument::first();
        $this->get("/documents/{$doc->id}")->assertInertia(fn ($p) => $p->missing('doc.logs')); // log tidak terlihat oleh user biasa
        $this->assertNull($doc->sequence_no); // draft belum bernomor
        $this->assertCount(3, $doc->attachments);

        $this->post("/documents/{$doc->id}/submit")->assertSessionHasNoErrors();
        $this->assertSame('VERIF_1', $doc->refresh()->status);
        $this->assertSame('IRR/IBC/07/2026/0001', $doc->document_no); // nomor dibuat saat dikirim
        $this->post("/documents/{$doc->id}/submit")->assertForbidden(); // BR tidak bisa submit lagi di Verif 1

        $this->as('111002')->get("/documents/{$doc->id}")->assertInertia(fn ($p) => $p->where('actions', ['edit', 'submit', 'reject']));
        $this->post("/documents/{$doc->id}/reject", ['reason' => ''])->assertSessionHasErrors('reason');
        foreach (['.', '...', '  - ', '!!??', 'ok'] as $bad) {
            $this->post("/documents/{$doc->id}/reject", ['reason' => $bad])->assertSessionHasErrors('reason');
        }
        $this->post("/documents/{$doc->id}/reject", ['reason' => 'kurang lengkap']);
        $this->assertSame('REVISION_REQUIRED', $doc->refresh()->status);

        $this->as('111001')->get("/documents/{$doc->id}")->assertInertia(fn ($p) => $p->where('actions', ['upload', 'submit'])->where('rejection.reason', 'kurang lengkap'));
        $this->get("/attachments/{$doc->attachments->first()->id}/download")->assertOk();
        $this->assertDatabaseHas('irr_activity_logs', ['event_type' => 'DOWNLOAD_FILE']);
    }

    // Draft New tanpa salah satu berkas wajib tidak bisa dikirim
    public function test_new_requires_three_files_before_submit(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $f = fn ($n) => UploadedFile::fake()->create($n, 10);
        $this->as('111001')->post('/documents', ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW',
            'files' => ['CUSTOMER_REVENUE' => $f('a.pdf'), 'LAYOUT_BUILDING' => $f('b.pdf'), 'ANTENNA_POLE' => $f('c.pdf')]])->assertSessionHasNoErrors();
        $doc = IrrDocument::first();
        $doc->attachments()->where('file_type', 'LAYOUT_BUILDING')->delete();

        $this->get("/documents/{$doc->id}")->assertInertia(fn ($p) => $p->where('missing', ['LAYOUT_BUILDING'])->has('required', 3));
        $this->post("/documents/{$doc->id}/submit")->assertSessionHasErrors('action');
        $this->post("/documents/{$doc->id}/attachments", ['file_type' => 'LAYOUT_BUILDING', 'file' => $f('b2.pdf')]);
        $this->post("/documents/{$doc->id}/submit")->assertSessionHasNoErrors();
        $this->assertSame('VERIF_1', $doc->refresh()->status);
    }

    public function test_checkers_edit_data_paraf_print_and_reach_approval(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $f = fn ($n) => UploadedFile::fake()->create($n, 10);
        $this->as('111001')->post('/documents', ['permit_id' => 'OPN', 'site_id' => 'JKT002', 'irr_type' => 'RENEWAL', 'month' => 7, 'year' => 2026,
            'files' => ['CUSTOMER_REVENUE' => $f('a.pdf'), 'LAYOUT_BUILDING' => $f('b.pdf'), 'ANTENNA_POLE' => $f('c.pdf'), 'PNL_HISTORY' => $f('d.pdf')]]);
        $doc = IrrDocument::first();
        $this->assertSame('RENEWAL', $doc->irr_type);
        $this->post("/documents/{$doc->id}/submit");

        $this->as('111002')->post("/documents/{$doc->id}/submit")->assertSessionHasErrors('action'); // 4 field hasil belum diisi
        $this->put("/documents/{$doc->id}/data", ['technical' => [], 'financial' => ['irr' => 1]])->assertSessionHasErrors(['financial.npv', 'financial.ebitda_margin', 'financial.payback_year']);
        // draft otomatis: boleh belum lengkap, dan tidak menghapus nilai wajib yang sudah ada
        $this->putJson("/documents/{$doc->id}/data", ['autosave' => true, 'financial' => ['irr' => 7]])->assertNoContent();
        $this->putJson("/documents/{$doc->id}/data", ['autosave' => true, 'financial' => ['irr' => null, 'npv' => 5]])->assertNoContent();
        $this->assertEquals([7, 5], [$doc->refresh()->financial_info['irr'], $doc->financial_info['npv']]);
        $this->put("/documents/{$doc->id}/data", ['technical' => ['others' => '<p>Cable FO 17</p><script>x</script>'], 'financial' => ['irr' => 18.5, 'npv' => 100, 'ebitda_margin' => 40, 'payback_year' => 3, 'extra' => [['title' => 'Biaya lain', 'value' => '1.000']]], 'footnote' => "Scope MS\nSemua perangkat milik BM"])->assertSessionHasNoErrors();
        // Field tambahan Financial Summary maksimal 10
        $this->putJson("/documents/{$doc->id}/data", ['autosave' => true, 'financial' => ['extra' => array_fill(0, 11, ['title' => 'x'])]])
            ->assertJsonValidationErrors(['financial.extra' => 'Field tambahan maksimal 10.']);
        $this->assertSame(100, $doc->refresh()->financial_info['npv']);
        $this->assertSame('Biaya lain', $doc->financial_info['extra'][0]['title']);
        $this->assertDatabaseHas('irr_activity_logs', ['event_type' => 'UPDATE_DATA']);
        $this->post("/documents/{$doc->id}/submit");
        $this->assertSame('VERIF_2', $doc->refresh()->status);
        $this->assertNull($doc->footnote); // Notes dari Corporate Finance diabaikan
        $brFile = $doc->attachments()->where('file_type', 'CUSTOMER_REVENUE')->first();
        $this->post("/attachments/{$brFile->id}/replace", ['file' => $f('cf.pdf')])->assertForbidden(); // C1 sudah lewat gilirannya
        $this->as('111003')->post("/attachments/{$brFile->id}/replace", ['file' => $f('budget.pdf')])->assertSessionHasNoErrors(); // Budget boleh ganti berkas BR
        $this->assertSame(['budget.pdf', 2], array_values($doc->attachments()->where('file_type', 'CUSTOMER_REVENUE')->where('is_current', true)->first()->only(['original_name', 'version'])));
        $this->as('111002');
        $this->put("/documents/{$doc->id}/data", ['technical' => [], 'financial' => []])->assertForbidden(); // C1 tidak boleh edit di Verif 2

        $this->as('111003')->put("/documents/{$doc->id}/data", ['technical' => $doc->technical_info, 'financial' => $doc->financial_info, 'footnote' => "Scope MS
Semua perangkat milik BM"])->assertSessionHasNoErrors();
        $this->post("/documents/{$doc->id}/submit")->assertSessionHasErrors('action'); // paraf belum ada
        $this->get("/documents/{$doc->id}/pre-irr")->assertOk()->assertSee('IRR/OPN/07/2026/0001')->assertDontSee('Antena PKS BM')->assertSee('Cable FO 17')->assertDontSee('<script>', false)->assertSee('Biaya lain')->assertDontSee('Approved by')->assertSee('Prepared by')->assertSee('<p>Scope MS</p>', false)->assertSee('Renewal Site');
        $this->assertDatabaseHas('irr_activity_logs', ['event_type' => 'PRINT_PRE_IRR']);
        $this->post("/documents/{$doc->id}/paraf", ['file' => UploadedFile::fake()->create('x.exe', 1)])->assertSessionHasErrors('file');
        $this->post("/documents/{$doc->id}/paraf", ['file' => UploadedFile::fake()->create('paraf.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
        $this->assertSame('PRE_APPROVED_PARAF', $doc->refresh()->status);
        $this->post("/documents/{$doc->id}/submit");
        $this->assertSame(['IN_APPROVAL', 1], [$doc->refresh()->status, $doc->current_approval_level]);

        $this->as('111003')->get("/documents/{$doc->id}/pre-irr")->assertOk(); // Budget tetap bisa mencetak setelah mengirim
        $this->as('111002')->get("/documents/{$doc->id}/pre-irr")->assertForbidden(); // peran lain hanya saat gilirannya
    }

    public function test_new_and_renewal_filter_and_cmp_works(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class); // seeder aman dijalankan ulang
        $f = fn ($n) => UploadedFile::fake()->create($n, 10);
        foreach (['NEW', 'RENEWAL'] as $type) {
            $this->as('111001')->post('/documents', ['permit_id' => 'CMP', 'site_id' => 'JKT001', 'irr_type' => $type, 'month' => 7, 'year' => 2026,
                'files' => ['CUSTOMER_REVENUE' => $f('a.pdf'), 'LAYOUT_BUILDING' => $f('b.pdf'), 'ANTENNA_POLE' => $f('c.pdf'), 'PNL_HISTORY' => $f('d.pdf')]])->assertSessionHasNoErrors();
        }
        $this->assertSame([null, null], IrrDocument::orderBy('id')->pluck('sequence_no')->all()); // draft belum bernomor
        $this->get('/documents?type=RENEWAL')->assertInertia(fn ($p) => $p->has('docs.data', 1)->where('docs.data.0.irr_type', 'RENEWAL'));
        $this->get('/documents?type=NEW')->assertInertia(fn ($p) => $p->has('docs.data', 1)->where('docs.data.0.irr_type', 'NEW'));
        $this->get('/documents/create')->assertInertia(fn ($p) => $p->has('permits', 3));
    }

    public function test_site_info_is_editable_by_br_only_and_files_are_versioned(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $f = fn ($n) => UploadedFile::fake()->create($n, 10);
        $this->as('111001')->post('/documents', ['permit_id' => 'IBC', 'site_id' => 'JKT002', 'irr_type' => 'NEW', 'month' => 7, 'year' => 2026,
            'site_info' => ['address' => 'Alamat sudah dikoreksi BR', 'total_floor' => 70],
            'files' => ['CUSTOMER_REVENUE' => $f('a.pdf'), 'LAYOUT_BUILDING' => $f('b.pdf'), 'ANTENNA_POLE' => $f('c.pdf')]])->assertSessionHasNoErrors();
        $doc = IrrDocument::first();
        $this->assertSame('World Capital Tower', $doc->siteData()['site_name']); // dari master
        $this->assertSame('Jl. Mega Kuningan Barat No. 3, Kuningan, Jakarta', $doc->siteData()['address']); // alamat dikunci, kiriman diabaikan
        $this->assertEquals(70, $doc->siteData()['total_floor']); // timpaan BR
        $this->assertSame('Jl. Mega Kuningan Barat No. 3, Kuningan, Jakarta', $doc->site->address); // master utuh

        $this->put("/documents/{$doc->id}/site", ['site_info' => ['region' => 'Jakarta Selatan']])->assertSessionHasNoErrors();
        $this->assertSame('Jakarta Selatan', $doc->refresh()->siteData()['region']);
        $this->assertSame('Jl. Mega Kuningan Barat No. 3, Kuningan, Jakarta', $doc->siteData()['address']);

        $this->post("/documents/{$doc->id}/attachments", ['file_type' => 'LAYOUT_BUILDING', 'file' => $f('b2.pdf')]);
        $layout = $doc->attachments()->where('file_type', 'LAYOUT_BUILDING')->orderBy('version')->get();
        $this->assertSame([[1, true]], $layout->map(fn ($a) => [$a->version, $a->is_current])->all()); // Draft: tanpa riwayat versi
        $this->assertSame('b2.pdf', $layout[0]->original_name);
        $this->assertSame(3, $doc->attachments()->where('is_current', true)->count());

        $this->post("/documents/{$doc->id}/submit");
        $this->as('111002')->put("/documents/{$doc->id}/site", ['site_info' => ['region' => 'x']])->assertForbidden(); // Checker 1 tidak boleh
    }

    public function test_emails_have_deep_link_no_cc_and_reject_reason(): void
    {
        config(['services.email_api.redirect_to' => null, 'services.email_api.endpoint' => 'http://email.test/send', 'services.email_api.user' => 'u', 'services.email_api.pass' => 'p']);
        Http::fake(['email.test/*' => Http::response(['status' => true])]);
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $f = fn ($n) => UploadedFile::fake()->create($n, 10);
        $this->as('111001')->post('/documents', ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW', 'month' => 7, 'year' => 2026,
            'files' => ['CUSTOMER_REVENUE' => $f('a.pdf'), 'LAYOUT_BUILDING' => $f('b.pdf'), 'ANTENNA_POLE' => $f('c.pdf')]]);
        $doc = IrrDocument::first();
        $this->post("/documents/{$doc->id}/submit");
        $this->as('111002')->post("/documents/{$doc->id}/reject", ['reason' => 'Revenue belum lengkap']);

        $mails = Http::recorded()->map(fn ($p) => $p[0]->data());
        $this->assertCount(2, $mails); // tiap langkah hanya ke penerima berikutnya, pelaku tidak diemail
        [$toCf, $toBr] = [$mails[0], $mails[1]];
        $this->assertSame(['cf@ibs.id'], $toCf['email_to']);
        $this->assertSame([], $toCf['email_cc']); // CC matrix tidak ikut dikirimi
        $this->assertSame('IRR', $toCf['app_name']);
        $this->assertStringContainsString(url("/documents/{$doc->id}"), $toCf['email_body']);
        $this->assertSame(['br@ibs.id'], $toBr['email_to']);
        $this->assertStringContainsString('Revenue belum lengkap', $toBr['email_subject'].$toBr['email_body']);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization') && $r->url() === 'http://email.test/send');
    }

    public function test_approver_inbox_waiting_names_and_inline_pdf_view(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $f = fn ($n) => UploadedFile::fake()->create($n, 10);
        $this->as('111001')->post('/documents', ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW', 'month' => 7, 'year' => 2026,
            'files' => ['CUSTOMER_REVENUE' => $f('a.pdf'), 'LAYOUT_BUILDING' => $f('b.pdf'), 'ANTENNA_POLE' => $f('c.pdf')]]);
        $doc = IrrDocument::first();
        $this->post("/documents/{$doc->id}/submit");
        $this->as('111002')->put("/documents/{$doc->id}/data", ['technical' => [], 'financial' => ['irr' => 18.5, 'npv' => 100, 'ebitda_margin' => 40, 'payback_year' => 3]]);
        $this->post("/documents/{$doc->id}/submit");
        $this->as('111003')->post("/documents/{$doc->id}/paraf", ['file' => UploadedFile::fake()->create('paraf.pdf', 10, 'application/pdf')]);
        $this->post("/documents/{$doc->id}/submit");

        $this->as('111005')->get('/inbox')->assertInertia(fn ($p) => $p->has('docs', 0)); // Approver 2 belum gilirannya
        $this->as('111004')->get('/inbox')->assertInertia(fn ($p) => $p->has('docs', 1)->where('docs.0.id', $doc->id));
        $this->get("/documents/{$doc->id}")->assertInertia(fn ($p) => $p->where('waiting', ['Lilis S.']));

        $paraf = $doc->attachments()->where('file_type', 'INITIALED_PARAF')->first();
        $this->get("/attachments/{$paraf->id}/view")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertDatabaseHas('irr_activity_logs', ['event_type' => 'DOWNLOAD_FILE', 'description' => 'Lihat paraf.pdf']);

        $this->post("/documents/{$doc->id}/approve");
        $this->as('111005')->get('/inbox')->assertInertia(fn ($p) => $p->has('docs', 1));
        $this->get("/documents/{$doc->id}")->assertInertia(fn ($p) => $p->where('waiting', ['Gaga']));
    }

    public function test_final_print_with_barcodes_only_after_approval(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $f = fn ($n) => UploadedFile::fake()->create($n, 10);
        $this->as('111001')->post('/documents', ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW', 'month' => 7, 'year' => 2026,
            'files' => ['CUSTOMER_REVENUE' => $f('a.pdf'), 'LAYOUT_BUILDING' => $f('b.pdf'), 'ANTENNA_POLE' => $f('c.pdf')]]);
        $doc = IrrDocument::first();
        $this->post("/documents/{$doc->id}/submit");
        $this->as('111002')->put("/documents/{$doc->id}/data", ['technical' => [], 'financial' => ['irr' => 18.5, 'npv' => 100, 'ebitda_margin' => 40, 'payback_year' => 3]]);
        $this->post("/documents/{$doc->id}/submit");
        $this->as('111003')->post("/documents/{$doc->id}/paraf", ['file' => UploadedFile::fake()->create('paraf.pdf', 10, 'application/pdf')]);
        $this->post("/documents/{$doc->id}/submit");

        $this->as('111001')->get("/documents/{$doc->id}/pre-irr?final=1")->assertForbidden();
        foreach (['111004', '111005', '111006', '111007', '111008'] as $nik) {
            $this->as($nik)->post("/documents/{$doc->id}/approve");
        }
        $this->assertSame('APPROVED', $doc->refresh()->status);

        $this->as('111001')->get("/documents/{$doc->id}/pre-irr?final=1")->assertOk()->assertSee('<svg', false)->assertSee('Approved by system')->assertSee('<svg', false);
        $this->as('111000')->get("/documents/{$doc->id}/pre-irr?final=1")->assertForbidden();
    }

    public function test_access_limited_to_involved_parties(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        User::create(['nik' => '111090', 'name' => 'BR Lain', 'email' => 'br2@ibs.id', 'password' => 'password', 'department' => 'BR', 'role' => 'INITIATOR']);
        $f = fn ($n) => UploadedFile::fake()->create($n, 10);
        $this->as('111001')->post('/documents', ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW', 'month' => 7, 'year' => 2026,
            'files' => ['CUSTOMER_REVENUE' => $f('a.pdf'), 'LAYOUT_BUILDING' => $f('b.pdf'), 'ANTENNA_POLE' => $f('c.pdf')]]);
        $doc = IrrDocument::first();
        $file = $doc->attachments->first();

        // Draft: hanya pembuat. Checker, approver, admin, dan BR lain ditolak.
        foreach (['111002', '111003', '111004', '111000', '111090'] as $nik) {
            $this->as($nik)->get("/documents/{$doc->id}")->assertForbidden();
            $this->get("/attachments/{$file->id}/download")->assertForbidden();
            $this->get('/documents')->assertInertia(fn ($p) => $p->has('docs.data', 0));
        }
        $this->as('111090')->post("/documents/{$doc->id}/submit")->assertForbidden(); // BR lain tidak bisa mengirim
        $this->as('111090')->post("/documents/{$doc->id}/attachments", ['file_type' => 'OTHER', 'file' => $f('x.pdf')])->assertForbidden();

        // Setelah submit: Checker 1 dan 2 melihat; approver belum; BR lain dan admin tetap tidak.
        $this->as('111001')->post("/documents/{$doc->id}/submit");
        foreach (['111002', '111003'] as $nik) {
            $this->as($nik)->get("/documents/{$doc->id}")->assertOk();
            $this->get("/attachments/{$file->id}/download")->assertOk();
        }
        foreach (['111004', '111000', '111090'] as $nik) {
            $this->as($nik)->get("/documents/{$doc->id}")->assertForbidden();
        }
        $this->as('111001')->get('/dashboard')->assertInertia(fn ($p) => $p->where('kpi.progress', 1)->where('kpi.mine', 0));
        $this->as('111090')->get('/dashboard')->assertInertia(fn ($p) => $p->where('kpi.progress', 0));
    }

    public function test_extra_supporting_files_are_optional_and_limited_to_stage_owners(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $f = fn ($n) => UploadedFile::fake()->create($n, 10);
        $this->as('111001')->post('/documents', ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW', 'month' => 7, 'year' => 2026,
            'files' => ['CUSTOMER_REVENUE' => $f('a.pdf'), 'LAYOUT_BUILDING' => $f('b.pdf'), 'ANTENNA_POLE' => $f('c.pdf')], 'extra' => [$f('foto1.jpg'), $f('foto2.jpg')]])->assertSessionHasNoErrors();
        $doc = IrrDocument::first();
        $this->assertSame(2, $doc->attachments()->where('file_type', 'OTHER')->count());
        $this->assertSame(2, $doc->attachments()->where('file_type', 'OTHER')->where('is_current', true)->count()); // tidak ada versi untuk tambahan

        $this->post("/documents/{$doc->id}/extra", ['label' => 'Lagi', 'files' => [$f('lagi.pdf')]])->assertSessionHasNoErrors(); // BR di Draft
        $this->assertSame(3, $doc->attachments()->where('file_type', 'OTHER')->count());
        $this->post("/documents/{$doc->id}/submit");
        $this->post("/documents/{$doc->id}/extra", ['files' => [$f('telat.pdf')]])->assertForbidden(); // BR sudah menyerahkan
        $this->as('111002')->post("/documents/{$doc->id}/extra", ['label' => 'CF', 'files' => [$f('cf.xlsx')]])->assertSessionHasNoErrors(); // Checker 1 di Verifikasi 1
        $this->as('111003')->post("/documents/{$doc->id}/extra", ['files' => [$f('x.pdf')]])->assertForbidden(); // Checker 2 belum gilirannya
        $this->as('111002')->post("/documents/{$doc->id}/extra", ['files' => []])->assertSessionHasErrors('files');
        $this->assertSame(4, $doc->attachments()->where('file_type', 'OTHER')->count());

        // Ganti isi berkas tambahan: hanya peran pengunggahnya; setelah submit versi lama tetap tersimpan
        $cfFile = $doc->attachments()->where('original_name', 'cf.xlsx')->first();
        $brFile = $doc->attachments()->where('original_name', 'lagi.pdf')->first();
        $this->post("/attachments/{$brFile->id}/replace", ['file' => $f('y.pdf')])->assertForbidden();
        $this->post("/attachments/{$cfFile->id}/replace", ['file' => $f('cf2.xlsx')])->assertSessionHasNoErrors();
        $new = $doc->attachments()->where('original_name', 'cf2.xlsx')->first();
        $this->assertSame([2, $cfFile->id, true], [$new->version, $new->replaces_id, $new->is_current]);
        $this->assertFalse($cfFile->refresh()->is_current);
        $this->post("/attachments/{$cfFile->id}/replace", ['file' => $f('z.pdf')])->assertForbidden(); // versi lama tidak bisa diganti

        // Hapus berkas tambahan: hanya Budget, milik peran mana pun, beserta versi lamanya
        $this->delete("/attachments/{$new->id}")->assertForbidden(); // Checker 1 tidak punya tombol hapus
        $doc->forceFill(['status' => 'VERIF_2'])->save();
        $this->as('111003')->post("/documents/{$doc->id}/extra", ['label' => 'Budget', 'files' => [$f('bg.pdf')]])->assertSessionHasNoErrors();
        $bg = $doc->attachments()->where('original_name', 'bg.pdf')->first();
        $this->post("/attachments/{$bg->id}/replace", ['file' => $f('bg2.pdf')])->assertSessionHasNoErrors();
        $bg2 = $doc->attachments()->where('original_name', 'bg2.pdf')->first();
        $this->delete("/attachments/{$new->id}")->assertSessionHasNoErrors(); // milik Checker 1 juga bisa dihapus Budget
        $this->assertSame(0, $doc->attachments()->whereIn('id', [$cfFile->id, $new->id])->count());
        $this->delete("/attachments/{$bg2->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, $doc->attachments()->whereIn('id', [$bg->id, $bg2->id])->count());
    }

    public function test_pdf_and_images_open_inline_and_views_are_logged(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $f = fn ($n, $mime) => UploadedFile::fake()->create($n, 10, $mime);
        $this->as('111001')->post('/documents', ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW', 'month' => 7, 'year' => 2026,
            'files' => ['CUSTOMER_REVENUE' => $f('rev.pdf', 'application/pdf'), 'LAYOUT_BUILDING' => $f('denah.png', 'image/png'), 'ANTENNA_POLE' => $f('antena.pdf', 'application/pdf')]]);
        $doc = IrrDocument::first();
        $png = $doc->attachments()->where('original_name', 'denah.png')->first();
        $res = $this->get("/attachments/{$png->id}/view")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringContainsString('inline', $res->headers->get('Content-Disposition'));
        $this->get("/attachments/{$png->id}/download")->assertOk();
        $this->assertDatabaseHas('irr_activity_logs', ['event_type' => 'DOWNLOAD_FILE', 'description' => 'Lihat denah.png']);
        $this->as('111003')->get("/attachments/{$png->id}/view")->assertForbidden(); // bukan pihak terlibat (Draft)
    }

    public function test_simpan_otomatis_memperbarui_draft_yang_sama(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $data = ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW', 'autosave' => 1];
        $file = fn () => ['CUSTOMER_REVENUE' => UploadedFile::fake()->create('a.pdf', 10)];

        $id = $this->as('111001')->post('/documents', $data + ['files' => $file()])->assertOk()->json('id');
        $this->post('/documents', ['draft_id' => $id, 'site_info' => ['region' => 'Bali'], 'clear' => ['CUSTOMER_REVENUE'], 'files' => $file()] + $data)->assertOk()->assertJson(['id' => $id]);

        $this->assertSame(1, IrrDocument::count());
        $this->assertSame('Bali', IrrDocument::find($id)->site_info['region']);
        $this->assertSame(1, IrrDocument::find($id)->attachments()->count());
        // orang lain tidak boleh menimpa draft ini
        $this->as('111002')->post('/documents', ['draft_id' => $id] + $data)->assertForbidden();
    }

    public function test_draft_belum_lengkap_tersimpan_dan_bisa_dilanjutkan(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $id = $this->as('111001')->post('/documents', ['irr_type' => 'NEW', 'autosave' => 1, 'site_id' => 'JKT001'])->assertOk()->json('id');
        $this->get("/documents/{$id}")->assertRedirect("/documents/create?draft={$id}");
        $this->get("/documents/create?draft={$id}")->assertOk();
        $this->post('/documents', ['draft_id' => $id, 'irr_type' => 'NEW', 'site_id' => 'JKT001', 'permit_id' => 'IBC', 'autosave' => 1])->assertOk();
        $this->get("/documents/{$id}")->assertOk();
        $this->assertSame(1, IrrDocument::count());
    }

    public function test_berkas_tambahan_bernama_bisa_disimpan_dan_dikirim(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $f = fn () => UploadedFile::fake()->create('a.pdf', 10);
        $this->as('111001')->post('/documents', ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW', 'send' => 1, 'extra' => [$f()], 'extra_labels' => ['Surat izin'],
            'files' => ['CUSTOMER_REVENUE' => $f(), 'LAYOUT_BUILDING' => $f(), 'ANTENNA_POLE' => $f()]])->assertSessionHasNoErrors();
        $this->assertSame('Surat izin', IrrDocument::first()->attachments()->where('file_type', 'OTHER')->value('label'));
    }
}
