<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\MofaApplication;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MofaPhotoFetchTest extends TestCase
{
    use RefreshDatabase;

    public function test_fetched_photo_is_saved_once_for_the_own_agency(): void
    {
        Storage::fake('local');
        $this->seed(RolesPermissionsSeeder::class);
        $plan = Plan::create(['name' => 'Basic', 'slug' => 'basic', 'price' => 0, 'duration_days' => 30, 'is_active' => true]);
        $make = function (string $name) use ($plan) {
            $agency = Agency::create(['name' => $name, 'status' => 'active']);
            Subscription::create(['agency_id' => $agency->id, 'plan_id' => $plan->id, 'start_date' => today(), 'end_date' => today()->addDays(9),
                'status' => 'active', 'payment_status' => 'paid', 'amount' => 0]);

            $user = User::factory()->create(['agency_id' => $agency->id, 'is_active' => true]);
            $user->assignRole('agency_admin');

            return $user;
        };
        $user = $make('One');
        $other = $make('Two');
        $app = MofaApplication::create(array_merge(MofaApplication::DEFAULTS, ['agency_id' => $user->agency_id, 'passport_no' => 'A0000001', 'name' => 'Test']));

        ob_start();
        imagejpeg(imagecreatetruecolor(166, 200));
        $photo = 'data:image/jpeg;base64,'.base64_encode(ob_get_clean());
        $url = route('erp.mofa-applications.photo.fetch', $app);

        $this->actingAs($other)->post($url, ['photo' => $photo])->assertNotFound();
        $this->actingAs($user)->post($url, ['photo' => $photo, 'application_date' => '2026/01/02'])->assertOk();
        $first = $app->fresh()->photo_path;
        $this->assertNotNull($first);
        $this->post($url, ['photo' => $photo])->assertOk();
        $this->assertSame($first, $app->fresh()->photo_path);
    }
}
