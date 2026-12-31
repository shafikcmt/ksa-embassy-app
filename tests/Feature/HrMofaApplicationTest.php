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

    public function test_missing_drafts_are_made_once_and_printing_shows_three_pages(): void
    {
        $agency = Agency::create(['name' => 'B', 'slug' => 'b', 'status' => 'active']);
        $hr = HrProfile::create(['agency_id' => $agency->id, 'full_name_en' => 'SAMPLE TWO', 'nationality' => 'Bangladeshi', 'date_of_birth' => '1995-03-12', 'gender' => 'male']);
        Passport::create(['hr_profile_id' => $hr->id, 'passport_number' => 'A00000002', 'passport_type' => 'regular']);
        $service = app(HrMofaApplicationService::class);

        $this->assertSame(1, $service->createMissingDrafts($agency->id, null));
        $this->assertSame(0, $service->createMissingDrafts($agency->id, null));
        MofaApplication::first()->delete();
        $this->assertSame(0, $service->createMissingDrafts($agency->id, null)); // deleted stays deleted

        $data = $service->printData($hr->fresh());
        $pdf = $service->download($data, 'x')->getContent();
        $this->assertSame(3, preg_match_all('#/Type\s*/Page\b#', $pdf));
        $this->assertSame(1, preg_match_all('#/Type\s*/Page\b#', $service->download($data, 'x', 1)->getContent()));
    }

    public function test_the_printout_keeps_the_sponsor_label_but_never_the_name(): void
    {
        $app = new MofaApplication(['name' => 'SAMPLE THREE', 'sponsor_name' => 'SAMPLE SPONSOR']);
        $page = app(\App\Services\MofaPrintLayout::class)->pages($app, null, null, false)[1];
        $texts = array_column($page, 'text');

        $this->assertContains('SAMPLE THREE', $texts);
        $this->assertContains('Sponsor', $texts);
        $this->assertNotContains('SAMPLE SPONSOR', $texts);
        // The value slot of the Sponsor Name box is empty (it used to print a dot without a name).
        $slot = array_filter($page, fn ($s) => $s['type'] === 'text' && $s['x'] === 388.73 && abs($s['y'] - 171.0) < 0.01);
        $this->assertSame([''], array_column($slot, 'text'));
    }
}
