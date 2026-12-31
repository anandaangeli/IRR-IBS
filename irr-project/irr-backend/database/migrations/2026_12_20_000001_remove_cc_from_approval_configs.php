<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Level CC sudah tidak dipakai
return new class extends Migration
{
    public function up(): void
    {
        DB::table('approval_configs')->where('type', 'CC')->delete();
    }
};
