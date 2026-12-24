<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Website & Marketing form saved the old, long stock hero texts, so a new default alone would
 * not show. Only rows still holding exactly a stock text are changed; edited text is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $stock = [
            'site_hero_lead' => [[
                'Type the candidate once. VisaDeskPro generates the Application, Forwarding, Agreement and Checklist in the official KSA A4 format — with barcode and photo placed correctly.',
                'Type the candidate once — get the Application, Forwarding, Agreement and Checklist in the official KSA A4 format.',
            ], 'Type a candidate once. The MOFA application, visa file and embassy list follow.'],
            'site_cta_text' => [['Start Now — Create Account'], 'Start free'],
        ];

        foreach ($stock as $key => [$old, $new]) {
            DB::table('settings')->whereNull('agency_id')->where('key', $key)->whereIn('value', $old)->update(['value' => $new]);
        }
    }

    public function down(): void
    {
        // The old wording is not worth restoring; the Super Admin can type any text.
    }
};
