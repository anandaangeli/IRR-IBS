<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    private function ask(string $nik, string $email, string $password, string $repeat)
    {
        return $this->artisan('irr:buat-admin')
            ->expectsQuestion('NIK', $nik)
            ->expectsQuestion('Nama', 'Admin Pertama')
            ->expectsQuestion('Email', $email)
            ->expectsQuestion('Password (minimal 8 karakter)', $password)
            ->expectsQuestion('Ulangi password', $repeat);
    }

    public function test_creates_active_admin(): void
    {
        $this->ask('999001', 'admin@contoh.co.id', 'rahasia-sekali', 'rahasia-sekali')->assertSuccessful();

        $u = User::where('nik', '999001')->firstOrFail();
        $this->assertSame(['ADMIN', 'IT', true], [$u->role, $u->department, (bool) $u->is_active]);
        $this->assertTrue(Hash::check('rahasia-sekali', $u->password));
    }

    public function test_rejects_weak_or_mismatched_password_and_duplicate_nik(): void
    {
        $this->ask('999001', 'a@contoh.co.id', 'pendek', 'pendek')->assertFailed();
        $this->ask('999001', 'a@contoh.co.id', 'rahasia-sekali', 'beda-sekali')->assertFailed();
        $this->assertSame(0, User::count());

        $this->ask('999001', 'a@contoh.co.id', 'rahasia-sekali', 'rahasia-sekali')->assertSuccessful();
        $this->ask('999001', 'b@contoh.co.id', 'rahasia-sekali', 'rahasia-sekali')->assertFailed();
        $this->assertSame(1, User::count());
    }
}
