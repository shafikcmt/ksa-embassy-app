<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tutorial;
use App\Models\User;
use App\Services\AgencyRegistrationService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TutorialTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RolesPermissionsSeeder::class);
        $agency = Agency::create(['name' => 'Alpha', 'slug' => 'alpha', 'status' => 'active']);
        $plan = Plan::create(['name' => 'Test', 'slug' => 'test', 'price' => 0, 'duration_days' => 365, 'is_active' => true]);
        Subscription::create(['agency_id' => $agency->id, 'plan_id' => $plan->id, 'start_date' => now()->subDay(), 'end_date' => now()->addYear(),
            'status' => 'active', 'payment_status' => 'paid', 'amount' => 0]);
        $this->admin = User::factory()->create(['agency_id' => $agency->id, 'is_active' => true]);
        $this->admin->assignRole('agency_admin');
    }

    private function tutorial(string $title, array $placements, bool $active = true): Tutorial
    {
        return Tutorial::create(['title' => $title, 'video_url' => 'https://youtu.be/abcdefghijk', 'placements' => $placements, 'is_active' => $active]);
    }

    public function test_super_admin_manages_tutorials_and_agencies_cannot(): void
    {
        $super = User::factory()->create(['is_super_admin' => true, 'agency_id' => null]);
        $this->actingAs($super);
        $this->get(route('super-admin.tutorials.index'))->assertOk()->assertSee('No extension install video yet');
        $this->get(route('super-admin.tutorials.create', ['placement' => 'extension']))->assertOk()->assertSee('How to install the browser extension');

        $data = ['title' => 'Install it', 'video_url' => 'https://youtu.be/abcdefghijk', 'placements' => ['extension'], 'is_active' => 1];
        $this->post(route('super-admin.tutorials.store'), ['video_url' => 'javascript:alert(1)'] + $data)->assertSessionHasErrors('video_url');
        $this->post(route('super-admin.tutorials.store'), ['placements' => ['nowhere']] + $data)->assertSessionHasErrors('placements.0');
        $this->post(route('super-admin.tutorials.store'), $data)->assertRedirect(route('super-admin.tutorials.index'));
        $this->get(route('super-admin.tutorials.index'))->assertSee('Install it')->assertDontSee('No extension install video yet');

        $row = Tutorial::firstOrFail();
        $this->get(route('super-admin.tutorials.edit', $row))->assertOk();
        $this->put(route('super-admin.tutorials.update', $row), ['title' => 'Off', 'video_url' => $row->video_url])->assertSessionHasNoErrors();
        $this->assertFalse($row->fresh()->is_active);
        $this->assertSame([], $row->fresh()->placements);
        $this->delete(route('super-admin.tutorials.destroy', $row));
        $this->assertSame(0, Tutorial::count());

        $this->actingAs($this->admin)->get(route('super-admin.tutorials.index'))->assertForbidden();
    }

    public function test_videos_show_only_where_they_are_placed(): void
    {
        $this->tutorial('HR lesson', ['hr']);
        $this->tutorial('Setup lesson', ['extension']);
        $this->tutorial('Hidden lesson', ['hr'], false);
        $this->actingAs($this->admin);

        $this->get(route('help.index'))->assertOk()->assertSee('HR lesson')->assertSee('Setup lesson')->assertDontSee('Hidden lesson');
        $this->get(route('hr.index'))->assertOk()->assertSee('HR lesson')->assertSee('Setup lesson')->assertDontSee('Hidden lesson');
        $this->get(route('agents.index'))->assertOk()->assertDontSee('HR lesson')->assertDontSee('Setup lesson');
    }

    public function test_pages_that_use_the_extension_share_one_install_guide(): void
    {
        $this->actingAs($this->admin);
        foreach (['hr.index', 'erp.visa-merge', 'erp.mofa-applications.index', 'erp.mofa-applications.create'] as $page) {
            $html = $this->get(route($page))->assertOk()->assertSee('chrome://extensions')
                ->assertSee(route('erp.mofa-applications.extension.download'))->getContent();
            $this->assertSame(1, substr_count($html, '<dialog id="xgDlg"'), $page);
        }
    }

    public function test_staff_without_hr_or_erp_see_help_but_no_extension_steps(): void
    {
        $staff = User::factory()->create(['agency_id' => $this->admin->agency_id, 'is_active' => true]);
        $staff->assignRole('agency_staff');
        $this->actingAs($staff)->get(route('help.index'))->assertOk()->assertDontSee('chrome://extensions');
    }

    public function test_youtube_links_become_player_addresses(): void
    {
        foreach (['https://www.youtube.com/watch?v=abcdefghijk&t=5', 'https://youtube.com/watch?list=x&v=abcdefghijk', 'https://youtu.be/abcdefghijk?si=1', 'https://youtube.com/shorts/abcdefghijk'] as $url) {
            $this->assertSame('https://www.youtube-nocookie.com/embed/abcdefghijk', (new Tutorial(['video_url' => $url]))->embedUrl(), $url);
        }
        $this->assertNull((new Tutorial(['video_url' => 'https://drive.google.com/file/d/1/view']))->embedUrl());
        $this->assertNull((new Tutorial(['video_url' => 'https://evil.test/?u=https://youtu.be/abcdefghijk']))->embedUrl());
    }

    /** Owner: a subscription is needed, but the first month after sign-up is free with everything open. */
    public function test_a_new_agency_can_use_all_of_this_in_its_free_month(): void
    {
        $owner = app(AgencyRegistrationService::class)->register(['agency_name' => 'New Agency', 'name' => 'Owner', 'rl_number' => '1234',
            'phone' => '01700000000', 'address' => 'Dhaka', 'email' => 'owner@new.test', 'password' => 'secret1234']);
        $this->actingAs($owner);

        $this->assertTrue($owner->agency->activeSubscription->isActive());
        foreach (['help.index', 'hr.index', 'hr.create', 'erp.visa-merge', 'erp.mofa-applications.create', 'erp.mofa-applications.extension.download'] as $page) {
            $this->get(route($page))->assertOk();
        }

        $this->travel(AgencyRegistrationService::FREE_DAYS + 1)->days();
        $this->get(route('erp.mofa-applications.create'))->assertRedirect(route('subscription.expired'));
    }
}
