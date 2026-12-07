<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Daftarkan layanan aplikasi (belum ada yang perlu didaftarkan).
     */
    public function register(): void
    {
        //
    }

    /**
     * Jalankan inisialisasi aplikasi saat start (belum ada yang diperlukan).
     */
    public function boot(): void
    {
        //
    }
}
