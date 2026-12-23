<?php

namespace Tests\Feature\Auth;

use App\Models\Agency;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\ExternalLookup\BairaAgencyLookupService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolesPermissionsSeeder::class);
    }

    private function form(array $over = []): array
    {
        return array_merge(['rl_number' => '1234', 'agency_name' => 'Sample Overseas', 'name' => 'Owner', 'phone' => '01700000000',
            'address' => 'Dhaka', 'email' => 'owner@example.com', 'password' => 'password', 'password_confirmation' => 'password'], $over);
    }

    private function superAdmin(): User
    {
        return User::create(['name' => 'Root', 'email' => 'root@example.com', 'password' => 'x', 'is_super_admin' => true, 'is_active' => true]);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertStatus(200)->assertSee('RL Number');
    }

    public function test_a_new_agency_can_use_everything_at_once_for_thirty_days(): void
    {
        $this->post('/register', $this->form())->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
        $agency = Agency::firstOrFail();
        $this->assertSame('active', $agency->status);
        $subscription = $agency->activeSubscription;
        $this->assertTrue($subscription->isActive());
        $this->assertSame(30, (int) $subscription->start_date->diffInDays($subscription->end_date));
    }

    public function test_a_payment_extends_the_plan_only_after_it_is_verified(): void
    {
        $this->post('/register', $this->form());
        $agency = Agency::firstOrFail();
        $plan = Plan::create(['name' => 'Basic', 'slug' => 'basic', 'price' => 2000, 'duration_days' => 30, 'is_active' => true]);
        $pay = ['plan_id' => $plan->id, 'method' => 'bkash', 'sender_number' => '01700000000', 'trx_id' => 'abc123xyz'];

        $this->get(route('subscription.payments'))->assertOk()->assertSee('Basic');
        $this->post(route('subscription.payments.store'), $pay)->assertSessionHasNoErrors();
        $this->post(route('subscription.payments.store'), $pay)->assertSessionHasErrors('trx_id');
        $payment = SubscriptionPayment::firstOrFail();
        $this->assertSame(['ABC123XYZ', 'pending', 1], [$payment->trx_id, $payment->status, $agency->subscriptions()->count()]);

        $this->patch(route('super-admin.payments.approve', $payment));
        $this->assertSame('pending', $payment->fresh()->status); // an agency cannot approve itself

        $admin = $this->superAdmin();
        $this->actingAs($admin)->get(route('super-admin.payments.index'))->assertOk()->assertSee('ABC123XYZ');
        $this->patch(route('super-admin.payments.approve', $payment));
        $this->patch(route('super-admin.payments.approve', $payment));

        $this->assertSame(2, $agency->subscriptions()->count());
        $new = $agency->subscriptions()->orderByDesc('id')->first();
        $this->assertSame(['active', 'paid'], [$new->status, $new->payment_status]);
        // 30 free days are kept and 30 paid days follow them.
        $this->assertSame(60, (int) today()->diffInDays($new->end_date));
    }

    public function test_the_same_rl_number_cannot_register_twice(): void
    {
        $this->post('/register', $this->form())->assertSessionHasNoErrors();
        auth()->logout();
        $this->getJson(route('register.lookup', ['rl_number' => $this->form()['rl_number']]))->assertJson(['taken' => true]);
        $this->post('/register', $this->form(['email' => 'second@example.com']))->assertSessionHasErrors('rl_number');
        $this->assertSame(1, Agency::count());
    }

    public function test_directory_page_is_read_by_rl_number(): void
    {
        $row = fn ($label, $value) => "<tr><td>$label</td><td><strong>:</strong></td><td>$value</td></tr>";
        Http::fake(['*' => Http::response('<table>'.$row('Name of Agency', 'Sample Overseas').$row('Recruiting Licence No.', '1234')
            .$row('Contact Person', 'Ms. Owner').$row('Address', 'House 1, Banani').$row('City', 'Dhaka').$row('Mobile', '01700000000').'</table>')]);

        $this->getJson(route('register.lookup', ['rl_number' => '1234']))->assertOk()
            ->assertJsonPath('fields.agency_name', 'Sample Overseas')->assertJsonPath('fields.address', 'House 1, Banani, Dhaka');
        $this->assertNull(app(BairaAgencyLookupService::class)->parse('<table></table>', '1'));
    }
}
