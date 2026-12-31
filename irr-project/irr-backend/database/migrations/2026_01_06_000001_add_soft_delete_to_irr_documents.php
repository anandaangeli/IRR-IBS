<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tambah kolom deleted_at: dokumen "dihapus" hanya ditandai, datanya tetap tersimpan
    public function up(): void
    {
        Schema::table('irr_documents', fn (Blueprint $t) => $t->softDeletes());
    }

    // Batalkan: hapus kolom deleted_at
    public function down(): void
    {
        Schema::table('irr_documents', fn (Blueprint $t) => $t->dropSoftDeletes());
    }
};
