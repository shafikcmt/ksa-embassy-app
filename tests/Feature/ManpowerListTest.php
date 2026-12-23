<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\HrProfile;
use App\Models\Passport;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Visa;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManpowerListTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_and_agreement_are_agency_scoped_and_filled_from_hr(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $plan = Plan::create(['name' => 'T', 'slug' => 't', 'price' => 0, 'duration_days' => 365, 'is_active' => true]);
        $make = function (string $slug, string $passport) use ($plan) {
            $agency = Agency::create(['name' => $slug, 'slug' => $slug, 'status' => 'active']);
            Subscription::create(['agency_id' => $agency->id, 'plan_id' => $plan->id, 'start_date' => now()->subDay(), 'end_date' => now()->addYear(), 'status' => 'active', 'payment_status' => 'paid', 'amount' => 0]);
            $hr = HrProfile::create(['agency_id' => $agency->id, 'full_name_en' => "Worker $slug", 'nationality' => 'Bangladeshi', 'date_of_birth' => '1995-01-01', 'gender' => 'male']);
            Passport::create(['hr_profile_id' => $hr->id, 'passport_number' => $passport]);
            Visa::create(['hr_profile_id' => $hr->id, 'sponsor_name' => "Company $slug", 'profession_en' => 'Chef']);
            $user = User::create(['name' => $slug, 'email' => "$slug@x.test", 'password' => 'secret1234', 'agency_id' => $agency->id, 'is_active' => true]);
            $user->assignRole('agency_admin');

            return [$user, $hr];
        };
        [$mine, $hr] = $make('alpha', 'A00000001');
        [, $other] = $make('beta', 'B00000002');

        $this->actingAs($mine)->get(route('erp.visa-merge'))->assertOk()->assertSee('Company alpha')->assertDontSee('Company beta');
        $this->get(route('erp.visa-merge', ['q' => 'B0000']))->assertOk()->assertDontSee('Company beta');
        $this->get(route('erp.visa-merge', ['passport' => 'A00000001']))->assertOk()->assertSee('E-Visa PDF');
        $this->get(route('erp.visa-merge.agreement', $hr))->assertOk()
            ->assertSee('Company alpha')->assertSee('WORKER ALPHA')->assertSee('A00000001')->assertSee('CHEF')->assertSee('1000 SR');
        $this->get(route('erp.visa-merge.agreement', $other))->assertForbidden();
    }
}
