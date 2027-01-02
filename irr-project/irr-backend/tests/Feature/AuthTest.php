<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_by_nik_then_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->post('/login', ['login' => '111001', 'password' => 'wrong'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => '111001', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->post('/logout');
        $this->post('/login', ['login' => 'approver1@ibs.id', 'password' => 'password'])->assertSessionHasErrors('login'); // email tidak bisa dipakai masuk
        $this->post('/login', ['login' => '111004', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertInertia(fn ($p) => $p->component('Dashboard')->has('kpi.mine')->where('auth.user.nik', '111004'));
    }

    public function test_empty_or_wrong_credentials_show_message_and_stay_logged_out(): void
    {
        $this->seed(DatabaseSeeder::class);
        // Kolom kosong: tiap kolom punya pesan sendiri
        $this->post('/login', ['login' => '', 'password' => ''])->assertSessionHasErrors([
            'login' => 'NIK wajib diisi.',
            'password' => 'Password wajib diisi.',
        ]);
        $this->post('/login', ['login' => '111001', 'password' => 'wrong'])->assertSessionHasErrors(['login' => 'NIK atau password salah.']);
        $this->assertGuest();
    }

    public function test_deep_link_requires_login_then_returns_to_document(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->get('/documents/99')->assertRedirect('/login'); // tautan email tanpa sesi
        $this->post('/login', ['login' => '111001', 'password' => 'password'])->assertRedirect('http://localhost/documents/99');
    }

    public function test_login_is_locked_after_five_wrong_attempts(): void
    {
        $this->seed(DatabaseSeeder::class);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => '111001', 'password' => 'wrong'])->assertSessionHasErrors(['login' => 'NIK atau password salah.']);
        }
        // Percobaan ke-6 ditolak walau password benar
        $this->post('/login', ['login' => '111001', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('login'));
        $this->assertGuest();

        // Akun lain tidak ikut terkunci, dan kunci lepas setelah satu menit
        $this->post('/login', ['login' => '111002', 'password' => 'password'])->assertRedirect();
        $this->post('/logout');
        $this->travel(61)->seconds();
        $this->post('/login', ['login' => '111001', 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticated();
    }
}
