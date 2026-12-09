<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_and_api_are_noindex(): void
    {
        $this->get('/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, follow');
        $this->getJson('/api/v1/status')->assertOk()
            ->assertJsonPath('data.api_version', 'v1')
            ->assertHeader('X-Robots-Tag', 'noindex, follow');
    }

    public function test_admin_requires_authorized_role(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $member = User::factory()->create();
        $this->actingAs($member)->get('/admin')->assertForbidden();
        $member->forceFill(['role' => 'editor'])->save();
        $this->actingAs($member)->get('/admin')->assertOk()->assertSee('Dashboard');
    }

    public function test_member_cannot_sign_into_admin(): void
    {
        $member = User::factory()->create(['password' => 'valid-password']);
        $this->post('/admin/login', ['email' => $member->email, 'password' => 'valid-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_sign_in_and_out(): void
    {
        $admin = User::factory()->create(['password' => 'valid-password']);
        $admin->forceFill(['role' => 'admin'])->save();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'valid-password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk()->assertSee('Dashboard')
            ->assertHeader('X-Robots-Tag', 'noindex, follow');
        $this->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = new User(['name' => 'Example', 'email' => 'test@example.com', 'password' => 'valid-password']);
        $user->fill(['role' => 'admin']);
        $this->assertFalse($user->isAdmin());
    }
}
