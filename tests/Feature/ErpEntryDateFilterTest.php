<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\MofaEntry;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use App\Support\EntryDate;
use App\Support\MonthRange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErpEntryDateFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_month_is_the_bangladesh_month_of_entry_not_the_mofa_date(): void
    {
        $agency = Agency::create(['name' => 'A', 'slug' => 'a', 'status' => 'active']);
        $add = function (string $passport, string $createdUtc, ?string $mofaDate) use ($agency) {
            $this->travelTo($createdUtc.' UTC');
            MofaEntry::create(['agency_id' => $agency->id, 'full_name' => $passport, 'passport_no' => $passport, 'mofa_date' => $mofaDate]);
        };
        $add('OCT-LAST', '2026-10-31 17:59:59', '2026-11-05');  // 31 Oct 23:59 in Dhaka
        $add('NOV-FIRST', '2026-10-31 18:00:00', '2026-10-01'); // 1 Nov 00:00 in Dhaka
        $add('NOV-LAST', '2026-11-30 17:59:59', null);          // 30 Nov 23:59 in Dhaka
        $add('DEC-FIRST', '2026-11-30 18:00:00', '2026-11-30'); // 1 Dec 00:00 in Dhaka

        [$from, $to] = MonthRange::bounds('2026-11');
        $found = EntryDate::apply(MofaEntry::forAgency($agency->id), $from, $to)->orderBy('id')->pluck('passport_no')->all();

        $this->assertSame(['NOV-FIRST', 'NOV-LAST'], $found);
        $this->assertSame(4, EntryDate::apply(MofaEntry::forAgency($agency->id), '', 'not-a-date')->count());
    }

    public function test_every_list_opens_with_both_ways_of_dating(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $plan = Plan::create(['name' => 'T', 'slug' => 't', 'price' => 0, 'duration_days' => 365, 'is_active' => true]);
        $agency = Agency::create(['name' => 'B', 'slug' => 'b', 'status' => 'active']);
        Subscription::create(['agency_id' => $agency->id, 'plan_id' => $plan->id, 'start_date' => now()->subDay(), 'end_date' => now()->addYear(), 'status' => 'active', 'payment_status' => 'paid', 'amount' => 0]);
        $admin = User::create(['name' => 'B', 'email' => 'b@b.test', 'password' => 'secret1234', 'agency_id' => $agency->id, 'is_active' => true]);
        $admin->assignRole('agency_admin');
        $this->actingAs($admin);

        foreach (['erp.mofa', 'erp.bmet.index', 'erp.visa-stamping.index', 'erp.medical', 'erp.delivery', 'erp.double-mofa'] as $list) {
            foreach ([['month' => '2026-11'], ['month' => '2026-11', 'date_field' => 'record']] as $query) {
                $this->get(route($list, $query))->assertOk()->assertSee('Entry date');
            }
        }
        foreach (['erp.delivery', 'erp.double-mofa', 'erp.mofa', 'erp.bmet', 'erp.medical'] as $module) {
            $query = ['month' => '2026-11', 'date_field' => 'record'];
            $this->get(route($module.'.print', $query))->assertOk();
            $this->get(route($module.'.export', $query))->assertOk()->streamedContent();
        }
    }
}
