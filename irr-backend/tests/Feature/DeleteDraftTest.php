<?php

namespace Tests\Feature;

use App\Models\IrrDocument;
use App\Models\User;
use App\Services\WorkflowEngine;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteDraftTest extends TestCase
{
    use RefreshDatabase;

    private function draft(): IrrDocument
    {
        $br = User::where('nik', '111001')->first();

        return app(WorkflowEngine::class)->create($br, 'IBC', 'JKT001', 7, 2026);
    }

    // Draft dihapus pembuatnya: hilang dari aplikasi, tetap ada di database, draft tidak memakai nomor resmi
    public function test_creator_soft_deletes_draft_and_number_is_not_reused(): void
    {
        $this->seed(DatabaseSeeder::class);
        $doc = $this->draft();

        $this->actingAs(User::where('nik', '111001')->first())->delete("/documents/{$doc->id}")->assertRedirect('/documents');

        $this->assertSoftDeleted('irr_documents', ['id' => $doc->id]);
        $this->assertDatabaseHas('irr_activity_logs', ['irr_document_id' => $doc->id, 'event_type' => 'DELETE_DOC']);
        $this->get("/documents/{$doc->id}")->assertNotFound();
        $this->get('/documents')->assertInertia(fn ($p) => $p->has('docs.data', 0));
        // Pencarian per kolom
        $this->draft();
        foreach (['by=no&q=0002' => 0, 'by=product&q=IBC' => 1, 'by=site&q=JKT001' => 1, 'by=no&q=JKT001' => 0, 'q=JKT001' => 1, 'by=aneh&q=0002' => 0] as $query => $count) {
            $this->get("/documents?{$query}")->assertInertia(fn ($p) => $p->has('docs.data', $count));
        }
        IrrDocument::query()->whereNull('deleted_at')->forceDelete(); // hanya draft tambahan; yang soft delete tetap
        $this->get('/trash')->assertInertia(fn ($p) => $p->component('Admin/Trash')->has('docs.data', 1));
        $this->get('/documents?status=DELETED')->assertInertia(fn ($p) => $p->has('docs.data', 0)); // tidak lagi lewat Dokumen IRR
        $this->actingAs(User::where('nik', '111002')->first())->get('/trash')->assertInertia(fn ($p) => $p->has('docs.data', 1)->has('docs.data.0.creator.name')->has('docs.data.0.deleted_at')); // semua user bisa melihat
        $this->actingAs(User::where('nik', '111001')->first());
        $this->assertNull($this->draft()->sequence_no); // draft tidak memakai nomor resmi
    }

    // Orang lain, atau dokumen yang sudah dikirim, tidak boleh dihapus
    public function test_others_and_submitted_documents_cannot_be_deleted(): void
    {
        $this->seed(DatabaseSeeder::class);
        $doc = $this->draft();

        $this->actingAs(User::where('nik', '111002')->first())->delete("/documents/{$doc->id}")->assertForbidden();
        foreach (['VERIF_1', 'REVISION_REQUIRED'] as $status) {
            $doc->update(['status' => $status, 'rejected_from_stage' => 'VERIF_1']);
            $this->actingAs(User::where('nik', '111001')->first())->delete("/documents/{$doc->id}")->assertForbidden();
        }
        $this->assertNotSoftDeleted('irr_documents', ['id' => $doc->id]);
    }

    // Admin melihat dokumen terhapus lalu mengembalikannya; peran lain ditolak
    public function test_only_admin_can_list_and_restore_deleted_documents(): void
    {
        $this->seed(DatabaseSeeder::class);
        $doc = $this->draft();
        $br = User::where('nik', '111001')->first();
        app(WorkflowEngine::class)->delete($doc, $br);

        $this->actingAs($br)->get('/admin/trash')->assertForbidden();
        $this->post("/admin/trash/{$doc->id}/restore")->assertForbidden();

        $this->actingAs(User::where('nik', '111000')->first())->get('/admin/trash')
            ->assertInertia(fn ($p) => $p->component('Admin/Trash')->has('docs.data', 1)->where('docs.data.0.document_no', $doc->document_no));
        $this->post("/admin/trash/{$doc->id}/restore")->assertSessionHas('success');

        $this->assertNotSoftDeleted('irr_documents', ['id' => $doc->id]);
        $this->assertDatabaseHas('irr_activity_logs', ['irr_document_id' => $doc->id, 'event_type' => 'RESTORE_DOC']);
        $this->actingAs($br)->get("/documents/{$doc->id}")->assertOk();
    }
}
