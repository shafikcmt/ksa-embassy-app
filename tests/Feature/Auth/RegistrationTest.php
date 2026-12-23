<?php

namespace Tests\Feature\Auth;

use App\Models\Agency;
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

    public function test_a_new_agency_waits_and_then_gets_a_free_month(): void
    {
        $this->post('/register', $this->form())->assertRedirect(route('login'));
        $this->assertGuest();
        $agency = Agency::firstOrFail();
        $this->assertSame(['pending', 'suspended'], [$agency->approval_status, $agency->status]);
        $this->assertSame(0, $agency->subscriptions()->count());

        $owner = User::where('email', 'owner@example.com')->firstOrFail();
        $this->actingAs($owner)->get('/dashboard')->assertRedirect(route('agency.suspended'));
        $this->get(route('agency.suspended'))->assertOk()->assertSee('Waiting for approval');
        $this->patch(route('super-admin.agencies.approve', $agency))->assertForbidden();

        $this->actingAs($this->superAdmin())->patch(route('super-admin.agencies.approve', $agency))->assertRedirect();
        $subscription = $agency->fresh()->activeSubscription;
        $this->assertTrue($subscription->isActive());
        $this->assertSame(30, (int) $subscription->start_date->diffInDays($subscription->end_date));
        $this->assertSame('active', $agency->fresh()->status);
    }

    public function test_the_same_rl_number_cannot_register_twice(): void
    {
        $this->post('/register', $this->form())->assertSessionHasNoErrors();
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
