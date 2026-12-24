<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dollars bought with a voucher (Enjaz Dollar heads); copied to the Expense when the voucher is paid. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('payment_vouchers', 'usd_amount')) {
            Schema::table('payment_vouchers', fn (Blueprint $table) => $table->decimal('usd_amount', 12, 2)->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('payment_vouchers', fn (Blueprint $table) => $table->dropColumn('usd_amount'));
    }
};
