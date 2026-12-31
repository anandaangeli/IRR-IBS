<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Sapaan pengguna (Bapak/Ibu), diisi Admin; tidak ditebak dari nama
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('salutation', 5)->nullable()->after('name'));
    }

    // Batalkan: hapus kolom sapaan
    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('salutation'));
    }
};
