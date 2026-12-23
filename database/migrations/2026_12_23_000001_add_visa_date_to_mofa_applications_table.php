<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Hijri visa date printed under the visa barcode. Additive and nullable. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mofa_applications', 'visa_date')) {
            Schema::table('mofa_applications', function (Blueprint $table) {
                $table->string('visa_date', 20)->nullable()->after('visa_no');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('mofa_applications', 'visa_date')) {
            Schema::table('mofa_applications', function (Blueprint $table) {
                $table->dropColumn('visa_date');
            });
        }
    }
};
