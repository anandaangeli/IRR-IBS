<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_sites', function (Blueprint $t) {
            $t->unsignedInteger('total_floor')->nullable();
            $t->unsignedInteger('building_tower_count')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('master_sites', fn (Blueprint $t) => $t->dropColumn(['total_floor', 'building_tower_count']));
    }
};
