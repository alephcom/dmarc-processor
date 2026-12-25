<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_profile_links_back_to_the_dashboard(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create();
        $user->tenants()->attach($tenant, ['role' => User::ROLE_ADMIN]);

        $this->actingAs($user)->get('/app/profile')
            ->assertOk()
            ->assertSee('Back to dashboard')
            ->assertSee('href="'.url("/app/{$tenant->slug}").'"', false);
    }

    public function test_admin_profile_links_back_to_the_dashboard(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_super_admin' => true, 'app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();

        $this->actingAs($admin)->get('/admin/profile')
            ->assertOk()
            ->assertSee('fi-sidebar', false)
            ->assertSee('href="'.url('/admin').'"', false);
    }
}
