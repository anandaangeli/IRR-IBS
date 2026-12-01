<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('irr_documents', fn (Blueprint $t) => $t->string('irr_type', 20)->default('NEW')->after('site_id')); // NEW | RENEWAL
    }

    public function down(): void
    {
        Schema::table('irr_documents', fn (Blueprint $t) => $t->dropColumn('irr_type'));
    }
};
