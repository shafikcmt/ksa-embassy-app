<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Delivery;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryListTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_delivered_files_are_listed_and_adding_completes_the_waiting_row(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $plan = Plan::create(['name' => 'T', 'slug' => 't', 'price' => 0, 'duration_days' => 365, 'is_active' => true]);
        $agency = Agency::create(['name' => 'A', 'slug' => 'a', 'status' => 'active']);
        Subscription::create(['agency_id' => $agency->id, 'plan_id' => $plan->id, 'status' => 'active', 'payment_status' => 'paid', 'amount' => 0, 'start_date' => now()->subDay(), 'end_date' => now()->addYear()]);
        $user = User::factory()->create(['agency_id' => $agency->id, 'is_active' => true]);
        $user->assignRole('agency_admin');

        $waiting = Delivery::create(['agency_id' => $agency->id, 'delivery_date' => '2026-01-01', 'full_name' => 'WAITING PERSON',
            'passport_no' => 'T0000001', 'visa_serial' => 'V1', 'total_amount' => 0, 'status' => 'pending']);

        $this->actingAs($user);
        $this->get(route('erp.delivery'))->assertOk()->assertDontSee('WAITING PERSON');

        $this->post(route('erp.delivery.store'), ['delivery_date' => '2026-02-02', 'full_name' => 'WAITING PERSON',
            'passport_no' => 'T0000001', 'amount' => '500', 'extra_mofa' => '0', 'status' => 'delivered'])->assertSessionHasNoErrors();

        $this->assertSame(1, Delivery::count());
        $waiting->refresh();
        $this->assertSame(['delivered', 'V1', '500.00'], [$waiting->status, $waiting->visa_serial, (string) $waiting->total_amount]);
        $this->get(route('erp.delivery'))->assertSee('WAITING PERSON');
    }
}
