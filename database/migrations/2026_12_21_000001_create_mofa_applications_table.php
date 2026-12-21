<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * New "MOFA Application" tab (embassy-format application printout).
 * Additive only: a separate table — existing mofa_entries rows are never touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mofa_applications')) {
            Schema::create('mofa_applications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('agency_id')->constrained()->cascadeOnDelete();

                // Header block (printed top-right)
                $table->string('application_no', 40)->nullable();
                $table->date('application_date')->nullable();

                // Field table
                $table->string('saudi_mission', 100)->nullable()->default('Dhaka');
                $table->string('visa_type', 60)->nullable()->default('Work');
                $table->string('entries', 60)->nullable()->default('Single - 90 Day');
                $table->string('sponsor_name', 200)->nullable();
                $table->string('arabic_name', 200)->nullable();
                $table->string('name', 200)->nullable();
                $table->string('passport_no', 30)->nullable();
                $table->string('passport_type', 40)->nullable()->default('Normal');
                $table->date('passport_expiry')->nullable();
                $table->date('date_of_birth')->nullable();
                $table->string('place_of_birth', 100)->nullable();
                $table->string('nationality', 80)->nullable()->default('Bangladesh');
                $table->string('gender', 20)->nullable();
                $table->string('occupation', 150)->nullable();
                $table->string('purpose', 60)->nullable()->default('WORK');

                // Lookup helpers (not printed)
                $table->string('visa_no', 40)->nullable();
                $table->string('sponsor_id', 40)->nullable();

                $table->string('photo_path')->nullable();
                $table->string('source', 20)->default('manual'); // manual | lookup | extension | pdf
                $table->string('status', 20)->default('draft');  // draft | ready

                $table->foreignId('hr_profile_id')->nullable()->constrained('hr_profiles')->nullOnDelete();
                $table->foreignId('mofa_entry_id')->nullable()->constrained('mofa_entries')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['agency_id', 'passport_no']);
                $table->index(['agency_id', 'application_no']);
                $table->index(['agency_id', 'status']);
            });
        }

        if (! Schema::hasTable('extension_tokens')) {
            Schema::create('extension_tokens', function (Blueprint $table) {
                $table->id();
                $table->foreignId('agency_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('name', 80)->default('Browser extension');
                $table->string('token_hash', 64)->unique();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('extension_tokens');
        Schema::dropIfExists('mofa_applications');
    }
};
