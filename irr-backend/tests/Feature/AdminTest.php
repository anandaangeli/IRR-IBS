<?php

namespace Tests\Feature;

use App\Models\ApprovalConfig;
use App\Models\IrrDocument;
use App\Models\MasterPermit;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function as(string $nik) { return $this->actingAs(User::where('nik', $nik)->first()); }

    public function test_only_admin_and_crud_with_guards(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->as('111001')->get('/admin/permits')->assertForbidden();
        $this->as('111001')->put('/admin/settings', ['workflow_type' => 2])->assertForbidden();

        $this->as('111000')->get('/admin/permits')->assertOk()->assertInertia(fn ($p) => $p->component('Admin/Resource'));
        $this->get('/admin/sites')->assertNotFound(); // menu site sudah dihapus

        // produk yang sudah dipakai dokumen tidak bisa dihapus
        IrrDocument::create(['document_no' => 'IRR/IBC/07/2026/0001', 'permit_id' => 'IBC', 'site_id' => 'JKT001', 'month' => 7, 'year' => 2026, 'sequence_no' => 1, 'created_by' => 1]);
        $this->delete('/admin/permits/'.MasterPermit::where('permit_id', 'IBC')->value('id'))->assertSessionHasErrors('delete');

        // mode alur global dan audit master data
        $this->put('/admin/settings', ['workflow_type' => 2]);
        $this->assertSame(2, Setting::workflowType());
        $this->assertDatabaseHas('irr_activity_logs', ['event_type' => 'MASTER_DATA', 'description' => 'Ubah mode alur setelah reject']);
    }

    // Satu kali tambah berlaku untuk semua produk yang dicentang; yang sudah ada dilewati
    public function test_approval_add_to_many_permits_at_once(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->as('111000');
        $row = ['type' => 'APPROVAL', 'lvl_approval' => 6, 'nik' => '111004', 'email_approval' => 'approver1@ibs.id'];
        $count = fn () => ApprovalConfig::where('lvl_approval', 6)->count();

        $this->post('/admin/approvals', $row + ['permit_ids' => ['IBC']])->assertSessionHasNoErrors();
        $this->post('/admin/approvals', $row + ['permit_ids' => ['CMP', 'IBC', 'OPN']])->assertSessionHasNoErrors();
        $this->assertSame(3, $count()); // IBC tidak dobel

        $this->post('/admin/approvals', $row + ['permit_ids' => []])->assertSessionHasErrors('permit_ids');
        $this->post('/admin/approvals', $row + ['permit_ids' => ['XXX']])->assertSessionHasErrors('permit_ids.0');
    }

    // Filter halaman pengguna: departemen dan status bisa digabung dengan pencarian
    public function test_user_list_filters(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->as('111000');
        User::where('nik', '111001')->update(['is_active' => false]);

        $expected = User::where('department', 'IT')->count();
        $this->get('/admin/users?department=IT')->assertInertia(fn ($p) => $p->has('rows.data', $expected)->where('filters.department', 'IT')->has('selects', 2));
        $this->get('/admin/users?is_active=0')->assertInertia(fn ($p) => $p->has('rows.data', 1)->where('rows.data.0.nik', '111001'));
        $this->get('/admin/users?is_active=0&q=111000')->assertInertia(fn ($p) => $p->has('rows.data', 0));
    }

    public function test_approval_matrix_delegation_and_user_password(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->as('111000');
        $this->post('/admin/users', ['nik' => '111099', 'name' => 'Pengganti', 'email' => 'sub@ibs.id', 'department' => 'MANAGEMENT', 'role' => 'APPROVER', 'is_active' => true, 'password' => 'rahasia123'])->assertSessionHasNoErrors();
        $this->post('/admin/approvals', ['permit_id' => 'IBC', 'type' => 'APPROVAL', 'lvl_approval' => 1, 'nik' => '111099', 'email_approval' => 'sub@ibs.id', 'valid_fr' => '2026-12-01', 'valid_to' => '2026-12-31'])->assertSessionHasNoErrors();
        $this->post('/admin/approvals', ['permit_id' => 'IBC', 'type' => 'APPROVAL', 'lvl_approval' => 1, 'nik' => '000000', 'email_approval' => 'x@ibs.id'])->assertSessionHasErrors('nik'); // NIK harus ada
        $this->post('/admin/approvals', ['permit_id' => 'IBC', 'type' => 'APPROVAL', 'lvl_approval' => 1, 'nik' => '111099', 'email_approval' => 'sub@ibs.id', 'valid_fr' => '2026-12-31', 'valid_to' => '2026-12-01'])->assertSessionHasErrors('valid_to');

        $id = User::where('nik', '111099')->value('id');
        $this->put("/admin/users/{$id}", ['nik' => '111099', 'name' => 'Pengganti 2', 'email' => 'sub@ibs.id', 'department' => 'MANAGEMENT', 'role' => 'APPROVER', 'is_active' => true, 'password' => ''])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->post('/login', ['login' => '111099', 'password' => 'rahasia123'])->assertRedirect('/dashboard'); // password lama tetap
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_pengguna_hanya_bisa_dihapus_kalau_belum_dipakai(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->as('111000');
        $this->post('/admin/users', ['nik' => '111098', 'name' => 'Baru', 'email' => 'baru@ibs.id', 'department' => 'BR', 'role' => 'INITIATOR', 'is_active' => true, 'password' => 'rahasia123']);
        $this->delete('/admin/users/'.User::where('nik', '111098')->value('id'))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('users', ['nik' => '111098']);
        $this->delete('/admin/users/'.User::where('nik', '111000')->value('id'))->assertSessionHasErrors('delete'); // akun sendiri
        $approver = User::whereIn('nik', \App\Models\ApprovalConfig::pluck('nik'))->first();
        $this->delete("/admin/users/{$approver->id}")->assertSessionHasErrors('delete'); // ada di approval matrix
        $this->assertDatabaseHas('users', ['id' => $approver->id]);
    }
}
