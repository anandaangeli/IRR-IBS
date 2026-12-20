<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Nomor dokumen baru dibuat saat dikirim, jadi draft boleh belum bernomor
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('irr_documents', function (Blueprint $t) {
            $t->string('document_no', 100)->nullable()->change();
            $t->unsignedInteger('sequence_no')->nullable()->change();
        });
    }

    public function down(): void {}
};
