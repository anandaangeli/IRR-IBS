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

    // Dashboard Admin beda dari peran lain, dan pengguna nonaktif di approval matrix muncul di "Perlu dicek"
    public function test_admin_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        IrrDocument::create(['document_no' => 'IRR/IBC/07/2026/0001', 'permit_id' => 'IBC', 'site_id' => 'JKT001', 'status' => 'VERIF_1', 'month' => 7, 'year' => 2026, 'sequence_no' => 1, 'created_by' => 2]);
        User::where('nik', '111002')->update(['is_active' => false]);

        $this->as('111000')->get('/dashboard')->assertInertia(fn ($p) => $p->component('AdminDashboard')
            ->where('kpi.running', 1)->where('kpi.days', null)->has('stuck', 1)
            ->where('issues', fn ($i) => collect($i)->contains(fn ($x) => $x[0] === 'Pengguna nonaktif masih terdaftar')));
        $this->as('111001')->get('/dashboard')->assertInertia(fn ($p) => $p->component('Dashboard'));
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

    public function test_email_matrix_mengikuti_data_pengguna(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->as('111000');
        $this->post('/admin/approvals', ['permit_ids' => ['IBC'], 'type' => 'APPROVAL', 'lvl_approval' => 7, 'nik' => '111000'])->assertSessionHasNoErrors();
        $row = \App\Models\ApprovalConfig::where('lvl_approval', 7)->first();
        $user = User::where('nik', '111000')->first();
        $this->assertSame($user->email, $row->email_approval);

        $user->update(['email' => 'ganti@ibs.id']);
        $this->assertSame('ganti@ibs.id', $row->fresh()->email_approval);
    }

    public function test_pesan_error_pengguna_berbahasa_indonesia(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->as('111000')->post('/admin/users', ['nik' => '111000', 'email' => 'salah', 'password' => '123'])->assertSessionHasErrors([
            'nik' => 'NIK ini sudah dipakai pengguna lain.',
            'name' => 'Nama wajib diisi.',
            'email' => 'Format email belum benar. Contoh: nama@ibsmulti.com.',
            'password' => 'Password minimal 8 karakter.',
        ]);
    }

    public function test_pesan_error_produk_dan_matrix_berbahasa_indonesia(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->as('111000')->post('/admin/permits', ['product_code' => 'ab'])->assertSessionHasErrors([
            'permit_id' => 'Permit ID wajib diisi.',
            'product_code' => 'Kode produk harus 3 huruf besar. Contoh: CMP.',
        ]);
        $this->post('/admin/approvals', ['permit_ids' => [], 'type' => 'APPROVAL', 'lvl_approval' => 0, 'nik' => '000000', 'valid_fr' => '2026-12-31', 'valid_to' => '2026-12-01'])->assertSessionHasErrors([
            'permit_ids' => 'Pilih minimal satu produk.',
            'lvl_approval' => 'Langkah paling kecil 1.',
            'nik' => 'NIK ini belum terdaftar. Tambahkan dulu di menu Pengguna.',
            'valid_to' => 'Tanggal sampai tidak boleh sebelum tanggal mulai.',
        ]);
    }

    public function test_hapus_semua_delegasi_kedaluwarsa(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->as('111000');
        $base = \App\Models\ApprovalConfig::count();
        $row = ['type' => 'APPROVAL', 'lvl_approval' => 1, 'nik' => '111000', 'email_approval' => 'a@ibs.id'];
        $this->post('/admin/approvals', $row + ['permit_ids' => ['IBC'], 'valid_to' => today()->subDay()->toDateString()]);
        $this->post('/admin/approvals', $row + ['permit_ids' => ['IBC'], 'valid_to' => today()->toDateString()]); // hari ini masih berlaku

        $this->delete('/admin/approvals/expired')->assertSessionHas('success');
        $this->assertSame($base + 1, \App\Models\ApprovalConfig::count());
    }

    public function test_hapus_delegasi_di_semua_produk(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->as('111000');
        $base = \App\Models\ApprovalConfig::count();
        $row = ['type' => 'APPROVAL', 'lvl_approval' => 9, 'nik' => '111000', 'email_approval' => 'a@ibs.id'];
        $permits = \App\Models\MasterPermit::orderBy('permit_id')->limit(2)->pluck('permit_id')->all();
        $this->post('/admin/approvals', $row + ['permit_ids' => $permits]);
        $this->post('/admin/approvals', $row + ['permit_ids' => [$permits[0]], 'valid_to' => today()->toDateString()]); // masa berlaku beda, tidak ikut terhapus
        $id = \App\Models\ApprovalConfig::where('lvl_approval', 9)->whereNull('valid_to')->value('id');

        $this->delete("/admin/approvals/{$id}?all_permits=1")->assertSessionHas('success');
        $this->assertSame($base + 1, \App\Models\ApprovalConfig::count());
    }

    public function test_pengguna_hanya_bisa_dihapus_kalau_belum_dipakai(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->as('111000');
        $this->post('/admin/users', ['nik' => '111098', 'name' => 'Baru', 'email' => 'baru@ibs.id', 'department' => 'BR', 'role' => 'INITIATOR', 'is_active' => true, 'password' => 'rahasia123']);
        $this->delete('/admin/users/'.User::where('nik', '111098')->value('id'))->assertSessionHasNoErrors();
        $this->assertSoftDeleted('users', ['nik' => '111098']);
        $this->delete('/admin/users/'.User::where('nik', '111000')->value('id'))->assertSessionHasErrors('delete'); // akun sendiri
        $approver = User::whereIn('nik', \App\Models\ApprovalConfig::pluck('nik'))->first();
        $this->delete("/admin/users/{$approver->id}")->assertSessionHasErrors('delete'); // ada di approval matrix
        $this->assertNotSoftDeleted('users', ['id' => $approver->id]);

        // hanya tercatat sebagai delegasi (bertanggal): boleh dihapus
        $this->post('/admin/users', ['nik' => '111097', 'name' => 'Delegasi', 'email' => 'delegasi@ibs.id', 'department' => 'BR', 'role' => 'APPROVER', 'is_active' => true, 'password' => 'rahasia123']);
        \App\Models\ApprovalConfig::create(['permit_id' => 'IBC', 'type' => 'APPROVAL', 'lvl_approval' => 1, 'nik' => '111097', 'valid_fr' => today(), 'valid_to' => today()->addWeek()]);
        $this->delete('/admin/users/'.User::where('nik', '111097')->value('id'))->assertSessionHasNoErrors();
        $this->assertSoftDeleted('users', ['nik' => '111097']);
    }

    // Akun yang dinonaktifkan saat sedang login tidak bisa membuka apa pun
    public function test_akun_nonaktif_dikeluarkan(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->as('111001')->get('/dashboard')->assertOk();
        User::where('nik', '111001')->update(['is_active' => false]);
        $this->as('111001')->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }
}
