<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) { // aman diulang bila percobaan sebelumnya gagal di tengah (DDL MySQL tidak transaksional)
            Schema::create('settings', function (Blueprint $t) {
                $t->string('key')->primary();
                $t->string('value');
            });
        }
        DB::table('settings')->insertOrIgnore(['key' => 'workflow_type', 'value' => '1']); // 1 lanjut, 2 ulang dari awal (global)

        // Nomor urut bersama lintas produk, reset per tahun.
        Schema::table('irr_documents', function (Blueprint $t) {
            if (Schema::hasIndex('irr_documents', ['permit_id', 'year', 'sequence_no'], 'unique')) {
                $t->dropUnique(['permit_id', 'year', 'sequence_no']);
            }
            if (! Schema::hasIndex('irr_documents', ['year', 'sequence_no'], 'unique')) {
                $t->unique(['year', 'sequence_no']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('irr_documents', function (Blueprint $t) {
            $t->dropUnique(['year', 'sequence_no']);
            $t->unique(['permit_id', 'year', 'sequence_no']);
        });
        Schema::dropIfExists('settings');
    }
};
