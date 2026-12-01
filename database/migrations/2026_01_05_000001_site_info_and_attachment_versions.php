<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Salinan data site per dokumen (diisi dari master, bisa diedit BR).
        Schema::table('irr_documents', fn (Blueprint $t) => $t->json('site_info')->nullable()->after('site_id'));
        Schema::table('irr_attachments', function (Blueprint $t) {
            $t->unsignedInteger('version')->default(1);
            $t->boolean('is_current')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('irr_documents', fn (Blueprint $t) => $t->dropColumn('site_info'));
        Schema::table('irr_attachments', fn (Blueprint $t) => $t->dropColumn(['version', 'is_current']));
    }
};
