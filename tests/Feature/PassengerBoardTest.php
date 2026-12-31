<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\BmetEntry;
use App\Models\Delivery;
use App\Models\Medical;
use App\Models\MofaEntry;
use App\Models\Plan;
use App\Models\Stamping;
use App\Models\Subscription;
use App\Models\User;
use App\Services\PassengerBoardService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PassengerBoardTest extends TestCase
{
    use RefreshDatabase;

    private Agency $agency;

    private Agency $other;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolesPermissionsSeeder::class);
        $plan = Plan::create(['name' => 'Test', 'slug' => 'test', 'price' => 0, 'duration_days' => 365, 'is_active' => true]);
        $this->agency = $this->makeAgency('alpha', $plan);
        $this->other = $this->makeAgency('beta', $plan);
        $this->admin = $this->makeUser($this->agency, 'admin@alpha.test', 'agency_admin');
    }

    private function makeAgency(string $slug, Plan $plan): Agency
    {
        $agency = Agency::create(['name' => ucfirst($slug).' Agency', 'slug' => $slug, 'status' => 'active']);
        Subscription::create([
            'agency_id' => $agency->id, 'plan_id' => $plan->id,
            'start_date' => now()->subDay(), 'end_date' => now()->addYear(),
            'status' => 'active', 'payment_status' => 'paid', 'amount' => 0,
        ]);

        return $agency;
    }

    private function makeUser(Agency $agency, string $email, string $role): User
    {
        $user = User::create([
            'name' => $email, 'email' => $email, 'password' => Hash::make('secret1234'),
            'agency_id' => $agency->id, 'is_super_admin' => false, 'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function medical(Agency $agency, string $passport, string $status, int $days): void
    {
        Medical::create(['agency_id' => $agency->id, 'full_name' => 'Person '.$passport, 'father_name' => 'F', 'passport_no' => $passport,
            'medical_status' => $status, 'medical_expire_date' => today('Asia/Dhaka')->addDays($days)->format('Y-m-d')]);
    }

    public function test_records_of_one_passport_become_one_row_with_flags(): void
    {
        $this->medical($this->agency, 'AA1111111', 'fit', 10);
        MofaEntry::create(['agency_id' => $this->agency->id, 'full_name' => 'Person', 'passport_no' => 'aa1111111 ', 'mofa_date' => today(), 'mofa_number' => 'E1']);
        $this->medical($this->agency, 'BB2222222', 'unfit', 40);
        $this->medical($this->other, 'CC3333333', 'fit', 40);

        $rows = app(PassengerBoardService::class)->rows($this->agency->id)->keyBy('passport');

        $this->assertSame(['AA1111111', 'BB2222222'], $rows->keys()->sort()->values()->all());
        $this->assertSame('waiting', $rows['AA1111111']['stage']);
        $this->assertSame(['medical_done', 'mofa_done'], $rows['AA1111111']['flags']);
        $this->assertSame('problem', $rows['BB2222222']['stage']);
        $this->assertSame(['mofa_pending'], $rows['BB2222222']['flags']);
    }

    public function test_page_filters_and_hides_other_agencies(): void
    {
        $this->medical($this->agency, 'AA1111111', 'fit', 90);
        $this->medical($this->agency, 'BB2222222', 'unfit', 90);
        $this->medical($this->other, 'CC3333333', 'unfit', 90);

        $this->actingAs($this->admin)->get(route('erp.passengers'))
            ->assertOk()->assertSee('AA1111111')->assertSee('BB2222222')->assertDontSee('CC3333333');
        $this->get(route('erp.passengers', ['filter' => 'medical_done']))
            ->assertOk()->assertSee('AA1111111')->assertDontSee('BB2222222')->assertDontSee('CC3333333')
            ->assertSee('Stamping completed')->assertDontSee('Profession mismatch');
        $this->get(route('erp.passengers', ['q' => 'aa111', 'print' => 1]))->assertOk()->assertDontSee('BB2222222');
    }

    public function test_completed_steps_are_flagged(): void
    {
        $base = ['agency_id' => $this->agency->id, 'full_name' => 'Done', 'passport_no' => 'DD4444444'];
        Stamping::create($base + ['stamp_date' => today(), 'status' => 'stamped']);
        BmetEntry::create($base + ['passport_number' => 'DD4444444', 'status' => 'cleared', 'ec_date' => today()->subDays(120)]);
        Delivery::create($base + ['delivery_date' => today(), 'status' => 'delivered']);

        $row = app(PassengerBoardService::class)->rows($this->agency->id)->firstWhere('passport', 'DD4444444');

        $this->assertSame(['stamped', 'bmet_done', 'delivered'], $row['flags']);
    }
}
