<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_by_nik_and_email_then_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->post('/login', ['login' => '111001', 'password' => 'wrong'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => '111001', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->post('/logout');
        $this->post('/login', ['login' => 'approver1@ibs.id', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertInertia(fn ($p) => $p->component('Dashboard')->has('kpi.approval')->where('auth.user.nik', '111004'));
    }

    public function test_deep_link_requires_login_then_returns_to_document(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->get('/documents/99')->assertRedirect('/login'); // tautan email tanpa sesi
        $this->post('/login', ['login' => '111001', 'password' => 'password'])->assertRedirect('http://localhost/documents/99');
    }
}
