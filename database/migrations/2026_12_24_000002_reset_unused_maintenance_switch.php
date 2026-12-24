<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The maintenance switch did nothing until now. It starts "off", so a box ticked long ago
 * cannot lock every agency out the moment it begins to work.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->whereNull('agency_id')->where('key', 'maintenance_mode')->update(['value' => '0']);
    }

    public function down(): void {}
};
