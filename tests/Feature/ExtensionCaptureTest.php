<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\ExtensionToken;
use App\Models\MofaApplication;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExtensionCaptureTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_captured_page_only_fills_empty_values_of_a_known_passport(): void
    {
        Storage::fake('local');
        $this->seed(RolesPermissionsSeeder::class);
        $plan = Plan::create(['name' => 'T', 'slug' => 't', 'price' => 0, 'duration_days' => 30, 'is_active' => true]);
        $agency = Agency::create(['name' => 'B', 'status' => 'active']);
        Subscription::create(['agency_id' => $agency->id, 'plan_id' => $plan->id, 'start_date' => today(), 'end_date' => today()->addDays(9),
            'status' => 'active', 'payment_status' => 'paid', 'amount' => 0]);
        $user = User::factory()->create(['agency_id' => $agency->id, 'is_active' => true]);
        $user->assignRole('agency_admin');
        [, $token] = ExtensionToken::issue($user);
        $app = MofaApplication::create(array_merge(MofaApplication::DEFAULTS, ['agency_id' => $agency->id, 'passport_no' => 'A0000001',
            'name' => 'Typed Name', 'application_no' => 'E1']));

        ob_start();
        imagejpeg(imagecreatetruecolor(166, 200));
        $photo = 'data:image/jpeg;base64,'.base64_encode(ob_get_clean());
        $send = fn (array $fields) => $this->withToken($token)->postJson('/ext-api/mofa-applications/capture', ['fields' => $fields, 'photo' => $photo]);

        $send(['passport_no' => 'ZZ999999'])->assertOk()->assertJson(['matched' => false]);
        $this->assertSame(1, MofaApplication::count());

        $send(['passport_no' => 'a0000001', 'application_no' => 'E1', 'name' => 'Other Name', 'arabic_name' => 'عينة'])
            ->assertOk()->assertJson(['matched' => true, 'photo' => true]);
        $app->refresh();
        $this->assertSame('Typed Name', $app->name);
        $this->assertSame('عينة', $app->arabic_name);
        $this->assertNotNull($app->photo_path);
    }
}
