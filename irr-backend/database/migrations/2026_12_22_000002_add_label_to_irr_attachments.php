<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Nama berkas tambahan (opsional) yang diberikan pengunggah, supaya jelas isinya apa
    public function up(): void
    {
        Schema::table('irr_attachments', fn (Blueprint $t) => $t->string('label', 100)->nullable()->after('file_type'));
    }

    // Batalkan: hapus kolom label
    public function down(): void
    {
        Schema::table('irr_attachments', fn (Blueprint $t) => $t->dropColumn('label'));
    }
};
