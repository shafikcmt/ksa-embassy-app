<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_opens_and_loads_the_shared_look(): void
    {
        $this->seed(RolesPermissionsSeeder::class);
        $admin = User::create(['name' => 'Root', 'email' => 'root@x.test', 'password' => 'secret1234', 'is_active' => true]);
        $admin->forceFill(['is_super_admin' => true])->save();

        $this->actingAs($admin)->get(route('super-admin.dashboard'))->assertOk()->assertSee('css/ui.css', false);
    }
}
