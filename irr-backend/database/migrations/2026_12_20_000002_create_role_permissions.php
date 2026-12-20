<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Ceklis hak akses per peran; isian awal sama dengan aturan sebelumnya
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $t) {
            $t->string('role', 50);
            $t->string('permission', 50);
            $t->primary(['role', 'permission']);
        });

        $all = ['INITIATOR', 'CHECKER1', 'CHECKER2', 'APPROVER'];
        $awal = ['create' => ['INITIATOR'], 'delete_draft' => ['INITIATOR'], 'download' => $all,
            'print_pre' => ['CHECKER2'], 'replace_files' => ['CHECKER2'], 'reports' => $all];
        foreach ($awal as $permission => $roles) {
            foreach ($roles as $role) {
                DB::table('role_permissions')->insert(compact('role', 'permission'));
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};
