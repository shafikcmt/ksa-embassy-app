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

    public function test_list_is_agency_scoped_and_opens_the_hr_contract(): void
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
        $this->get(route('erp.visa-merge'))->assertSee(route('hr.contract', $hr), false)
            ->assertDontSee(route('hr.contract', $other), false);
        $this->get(route('hr.index'))->assertOk()->assertDontSee(route('hr.contract', $hr), false);

        // The extension ZIP has manifest.json at its root, pointed at this site.
        $zip = new \ZipArchive();
        $zip->open($this->get(route('erp.mofa-applications.extension.download'))->assertOk()->baseResponse->getFile()->getPathname());
        $manifest = (string) $zip->getFromName('manifest.json');
        $this->assertStringContainsString('http://localhost/*', $manifest);
        $this->assertStringNotContainsString('__APP_MATCH__', $manifest);
        $zip->close();

        // Visa Enjaz file: joined, kept private, only for the own agency. Edit popup saves to HR.
        \Illuminate\Support\Facades\Storage::fake('local');
        $pdf = function () {
            $m = new \Mpdf\Mpdf(['tempDir' => storage_path('app/mpdf-tmp')]);
            $m->WriteHTML('x');

            return \Illuminate\Http\UploadedFile::fake()->createWithContent('a.pdf', $m->Output('', 'S'));
        };
        $this->post(route('erp.visa-merge.file.save', $hr), ['evisa' => $pdf(), 'enjaz' => $pdf()])->assertOk()->assertJsonStructure(['url']);
        $this->get(route('erp.visa-merge.file', $hr))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->post(route('erp.visa-merge.file.save', $other), ['evisa' => $pdf(), 'enjaz' => $pdf()])->assertForbidden();
        $this->get(route('erp.visa-merge.file', $other))->assertForbidden();

        $this->post(route('erp.visa-merge.parties', $hr), ['second_party' => 'New Name', 'first_party' => ''])->assertRedirect();
        $this->assertSame('New Name', $hr->fresh()->full_name_en);
        $this->assertSame('Company alpha', $hr->fresh()->visa->sponsor_name);
        $this->post(route('erp.visa-merge.parties', $other), ['second_party' => 'x'])->assertForbidden();
    }

    public function test_hr_staff_reach_manpower_without_erp(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $plan = Plan::create(['name' => 'T', 'slug' => 't', 'price' => 0, 'duration_days' => 365, 'is_active' => true]);
        $agency = Agency::create(['name' => 'gamma', 'slug' => 'gamma', 'status' => 'active']);
        Subscription::create(['agency_id' => $agency->id, 'plan_id' => $plan->id, 'start_date' => now()->subDay(), 'end_date' => now()->addYear(), 'status' => 'active', 'payment_status' => 'paid', 'amount' => 0]);
        $staff = User::create(['name' => 'staff', 'email' => 'staff@x.test', 'password' => 'secret1234', 'agency_id' => $agency->id, 'is_active' => true]);
        $staff->assignRole('agency_staff');
        $staff->givePermissionTo('access_hr', 'access_attendance');

        $this->actingAs($staff)->get(route('erp.visa-merge'))->assertOk()
            ->assertSee(route('attendance.index'), false)->assertDontSee('href="'.route('erp.dashboard').'"', false);
        $this->get(route('erp.mofa-applications.extension.download'))->assertOk();
        $this->get(route('attendance.index'))->assertOk();
        $this->get(route('erp.dashboard'))->assertRedirect(route('dashboard'));

        $staff->revokePermissionTo('access_hr');
        $this->get(route('erp.visa-merge'))->assertRedirect(route('dashboard'));
    }

    public function test_a_page_with_only_a_picture_is_left_out_of_the_fetched_file(): void
    {
        $make = function (array $pages) {
            $pdf = new \Mpdf\Mpdf(['tempDir' => storage_path('app/mpdf-tmp')]);
            foreach ($pages as $i => $text) {
                $pdf->AddPage();
                $pdf->Rect(150, 250, 20, 20, 'F');   // the watermark
                if ($text !== '') {
                    $pdf->WriteHTML($text);
                }
            }
            file_put_contents($path = tempnam(sys_get_temp_dir(), 'mp'), $pdf->Output('', 'S'));

            return $path;
        };
        $merger = new \App\Services\VisaMergeService();
        $site = $make(['', 'Visa application']);
        $scan = $make(['', '']);

        $this->assertSame([['file' => 0, 'page' => 1]], $merger->textlessPages([$site, $scan]));
    }

    public function test_the_fetched_photo_and_date_complete_the_application_without_overwriting(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $agency = Agency::create(['name' => 'delta', 'slug' => 'delta', 'status' => 'active']);
        $hr = HrProfile::create(['agency_id' => $agency->id, 'full_name_en' => 'Worker Delta', 'nationality' => 'Bangladeshi', 'date_of_birth' => '1995-01-01', 'gender' => 'male']);
        Passport::create(['hr_profile_id' => $hr->id, 'passport_number' => 'A00000009']);
        $image = imagecreatetruecolor(200, 240);
        ob_start(); imagejpeg($image); $photo = 'data:image/jpeg;base64,'.base64_encode(ob_get_clean());
        $service = app(\App\Services\HrMofaApplicationService::class);

        $service->completeFromVisaPages($hr, $photo, '2026/12/05', null);
        $app = \App\Models\MofaApplication::forAgency($agency->id)->sole();
        $first = $app->photo_path;
        $this->assertNotNull($first);
        $this->assertSame('2026-12-05', $app->application_date->format('Y-m-d'));
        $this->assertNotNull($service->printData($hr)['photoSrc']);

        $service->completeFromVisaPages($hr, $photo, '2027/01/01', null);
        $app->refresh();
        $this->assertSame($first, $app->photo_path);
        $this->assertSame('2026-12-05', $app->application_date->format('Y-m-d'));
        $this->assertSame('2026-12-05', $service->printData($hr)['app']->application_date->format('Y-m-d'));
    }
}
