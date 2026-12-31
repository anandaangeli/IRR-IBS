<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Hak akses "Lihat riwayat site"; awalnya hanya BR, seperti perilaku sebelumnya
return new class extends Migration
{
    public function up(): void
    {
        DB::table('role_permissions')->insertOrIgnore(['role' => 'INITIATOR', 'permission' => 'view_history']);
    }

    public function down(): void
    {
        DB::table('role_permissions')->where('permission', 'view_history')->delete();
    }
};
