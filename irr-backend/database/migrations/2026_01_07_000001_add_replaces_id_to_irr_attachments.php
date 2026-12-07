<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Berkas tambahan (OTHER) tidak punya jenis unik, jadi rantai versinya dicatat per berkas
    public function up(): void
    {
        Schema::table('irr_attachments', fn (Blueprint $t) => $t->unsignedBigInteger('replaces_id')->nullable());
    }

    public function down(): void
    {
        Schema::table('irr_attachments', fn (Blueprint $t) => $t->dropColumn('replaces_id'));
    }
};
