<?php

namespace Tests\Feature;

use App\Models\IrrDocument;
use App\Models\User;
use App\Support\Permissions;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    private function as(string $nik): self
    {
        return $this->actingAs(User::where('nik', $nik)->first());
    }

    public function test_admin_checklist_is_enforced_on_server(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $f = fn ($n) => UploadedFile::fake()->create($n, 10);
        $this->as('111001')->post('/documents', ['permit_id' => 'IBC', 'site_id' => 'JKT001', 'irr_type' => 'NEW',
            'files' => ['CUSTOMER_REVENUE' => $f('a.pdf')]]);
        $doc = IrrDocument::first();
        $file = $doc->attachments()->first();

        $this->put('/admin/permissions', ['granted' => []])->assertForbidden(); // bukan admin
        $this->get("/attachments/{$file->id}/download")->assertOk();
        $this->get('/reports/timeline')->assertOk();

        // Kosongkan semua hak BR; centang yang tidak berlaku untuk perannya diabaikan
        $this->as('111000')->get('/admin/permissions')->assertOk();
        $this->put('/admin/permissions', ['granted' => ['INITIATOR' => [], 'CHECKER1' => ['create', 'download']]])->assertRedirect();
        $this->assertSame(['download'], Permissions::of(User::where('nik', '111002')->first()));

        $this->as('111001')->get('/documents/create')->assertForbidden();
        $this->post('/documents', [])->assertForbidden();
        $this->delete("/documents/{$doc->id}")->assertForbidden();
        $this->get("/attachments/{$file->id}/download")->assertForbidden();
        $this->get("/attachments/{$file->id}/view")->assertOk();
        $this->get('/reports/timeline')->assertForbidden();
        $this->get('/reports/timeline/export')->assertForbidden();
    }
}
