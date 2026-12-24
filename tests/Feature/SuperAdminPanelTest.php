<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function super(): User
    {
        return User::factory()->create(['is_super_admin' => true]);
    }

    private function plan(): Plan
    {
        return Plan::create(['name' => 'Basic', 'slug' => 'basic', 'price' => 1000, 'duration_days' => 30, 'is_active' => true]);
    }

    public function test_every_super_admin_page_opens(): void
    {
        $plan = $this->plan();
        $agency = Agency::create(['name' => 'Test Travels', 'status' => 'active']);
        $sub = Subscription::create(['agency_id' => $agency->id, 'plan_id' => $plan->id, 'start_date' => today(), 'end_date' => today()->addDays(5),
            'status' => 'active', 'payment_status' => 'pending', 'amount' => 1000]);
        $this->actingAs($this->super());

        foreach ([
            route('super-admin.dashboard'), route('super-admin.agencies.index'), route('super-admin.agencies.create'),
            route('super-admin.agencies.show', $agency), route('super-admin.agencies.edit', $agency),
            route('super-admin.plans.index'), route('super-admin.plans.create'), route('super-admin.plans.edit', $plan),
            route('super-admin.subscriptions.index'), route('super-admin.subscriptions.create'), route('super-admin.subscriptions.edit', $sub),
            route('super-admin.payments.index'), route('super-admin.settings.index'), route('super-admin.agents.index'),
            route('super-admin.hr.index'), route('super-admin.embassy-lists.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_agency_and_subscription_filters(): void
    {
        $plan = $this->plan();
        $ending = Agency::create(['name' => 'Ending Soon Co', 'status' => 'active']);
        Agency::create(['name' => 'Planless Co', 'status' => 'active']);
        Subscription::create(['agency_id' => $ending->id, 'plan_id' => $plan->id, 'start_date' => today(), 'end_date' => today()->addDays(3),
            'status' => 'active', 'payment_status' => 'paid', 'amount' => 1000]);
        $this->actingAs($this->super());

        $this->get(route('super-admin.agencies.index', ['plan' => 'none']))->assertSee('Planless Co')->assertDontSee('Ending Soon Co');
        $this->get(route('super-admin.agencies.index', ['plan' => 'ending']))->assertSee('Ending Soon Co')->assertDontSee('Planless Co');
        $this->get(route('super-admin.subscriptions.index', ['payment_status' => 'pending']))->assertSee('No subscriptions found');
    }

    public function test_plan_can_be_switched_off(): void
    {
        $plan = $this->plan();
        $this->actingAs($this->super())->put(route('super-admin.plans.update', $plan), [
            'name' => 'Basic', 'price' => 1000, 'currency' => 'BDT', 'max_hr' => 1, 'max_users' => 1, 'max_agents' => 0,
            'max_embassy_lists_monthly' => 0, 'max_pdf_monthly' => 0, 'storage_limit_mb' => 1, 'duration_days' => 30,
        ])->assertSessionHasNoErrors();

        $this->assertFalse($plan->fresh()->is_active);
    }

    public function test_maintenance_mode_closes_agency_pages_only(): void
    {
        $agency = Agency::create(['name' => 'Test Travels', 'status' => 'active']);
        $user = User::factory()->create(['agency_id' => $agency->id]);
        Setting::set('maintenance_mode', '1');

        $this->actingAs($user)->get(route('dashboard'))->assertStatus(503);
        $this->actingAs($this->super())->get(route('super-admin.dashboard'))->assertOk();
    }
}
