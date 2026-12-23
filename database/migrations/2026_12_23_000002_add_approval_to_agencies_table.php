<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Self-registration approval. Additive: NULL = agency created by Super Admin (nothing changes for it). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('agencies', 'approval_status')) {
            Schema::table('agencies', function (Blueprint $table) {
                $table->string('approval_status', 20)->nullable()->after('status');
                $table->timestamp('approved_at')->nullable()->after('approval_status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('agencies', 'approval_status')) {
            Schema::table('agencies', function (Blueprint $table) {
                $table->dropColumn(['approval_status', 'approved_at']);
            });
        }
    }
};
