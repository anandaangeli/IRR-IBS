<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tambah kolom deleted_at: pengguna yang resign "dihapus" hanya ditandai, riwayat dokumennya tetap utuh
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->softDeletes());
    }

    // Batalkan: hapus kolom deleted_at
    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropSoftDeletes());
    }
};
