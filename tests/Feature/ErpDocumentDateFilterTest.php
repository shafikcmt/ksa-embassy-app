<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\MofaEntry;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\VisaStamping;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErpDocumentDateFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_month_shows_the_documents_of_that_month_whenever_they_were_typed_in(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $plan = Plan::create(['name' => 'T', 'slug' => 't', 'price' => 0, 'duration_days' => 365, 'is_active' => true]);
        $agency = Agency::create(['name' => 'B', 'slug' => 'b', 'status' => 'active']);
        Subscription::create(['agency_id' => $agency->id, 'plan_id' => $plan->id, 'start_date' => now()->subDay(), 'end_date' => now()->addYear(), 'status' => 'active', 'payment_status' => 'paid', 'amount' => 0]);
        $admin = User::create(['name' => 'B', 'email' => 'b@b.test', 'password' => 'secret1234', 'agency_id' => $agency->id, 'is_active' => true]);
        $admin->assignRole('agency_admin');
        $this->actingAs($admin);

        // All typed in today; only the documents' dates differ.
        foreach (['OCTDOC01' => '2026-10-31', 'NOVDOC01' => '2026-11-01', 'NOVDOC30' => '2026-11-30', 'DECDOC01' => '2026-12-01', 'NODATE00' => null] as $passport => $date) {
            MofaEntry::create(['agency_id' => $agency->id, 'full_name' => $passport, 'passport_no' => $passport, 'mofa_date' => $date]);
            VisaStamping::create(['agency_id' => $agency->id, 'full_name' => $passport, 'passport_number' => $passport, 'issued_date' => $date, 'stamping_date' => today()]);
        }

        foreach (['erp.mofa', 'erp.visa-stamping.index'] as $list) {
            $this->get(route($list, ['month' => '2026-11']))->assertOk()
                ->assertSee('NOVDOC01')->assertSee('NOVDOC30')
                ->assertDontSee('OCTDOC01')->assertDontSee('DECDOC01')->assertDontSee('NODATE00');
        }
        foreach (['erp.delivery', 'erp.double-mofa', 'erp.mofa', 'erp.bmet', 'erp.medical'] as $module) {
            $query = ['month' => '2026-11'];
            $this->get(route($module.'.print', $query))->assertOk();
            $this->get(route($module.'.export', $query))->assertOk()->streamedContent();
        }
    }
}
