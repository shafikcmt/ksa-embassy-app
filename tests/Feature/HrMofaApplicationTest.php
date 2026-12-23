<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\HrProfile;
use App\Models\MofaApplication;
use App\Models\Passport;
use App\Services\HrMofaApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrMofaApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_fills_from_the_hr_record_without_saving_and_prefers_a_saved_application(): void
    {
        $agency = Agency::create(['name' => 'A', 'slug' => 'a', 'status' => 'active']);
        $hr = HrProfile::create(['agency_id' => $agency->id, 'full_name_en' => 'SAMPLE ONE', 'nationality' => 'Bangladeshi', 'date_of_birth' => '1995-03-12', 'gender' => 'male']);
        Passport::create(['hr_profile_id' => $hr->id, 'passport_number' => 'A00000001', 'passport_type' => 'regular']);
        $service = app(HrMofaApplicationService::class);

        $app = $service->printData($hr->fresh())['app'];
        $this->assertSame(['SAMPLE ONE', 'A00000001', 'Dhaka'], [$app->name, $app->passport_no, $app->saudi_mission]);
        $this->assertSame('Bangladesh', $app->nationality);
        $this->assertSame(0, MofaApplication::count());

        MofaApplication::create(['agency_id' => $agency->id, 'name' => 'SAVED NAME', 'passport_no' => 'A00000001']);
        $this->assertSame('SAVED NAME', $service->printData($hr->fresh())['app']->name);
    }
}
