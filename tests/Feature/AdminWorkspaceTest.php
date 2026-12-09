<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_workspace_and_sidebar_show_real_empty_catalog(): void
    {
        $user=User::factory()->create();$user->forceFill(['role'=>'admin'])->save();
        $this->actingAs($user)->get('/admin')->assertOk()
            ->assertSee('id="admin-sidebar"',false)
            ->assertSee('Total anime')
            ->assertSee('No episodes yet')
            ->assertSee('Website traffic')
            ->assertSee(route('admin.monetization.index'),false);
        $this->get('/admin/anime')->assertOk()->assertSee('aria-current="page"',false);
    }

    public function test_editor_navigation_hides_admin_only_management(): void
    {
        $user=User::factory()->create();$user->forceFill(['role'=>'editor'])->save();
        $this->actingAs($user)->get('/admin')->assertOk()
            ->assertSee('id="admin-sidebar"',false)
            ->assertDontSee(route('admin.users.index'),false)
            ->assertDontSee(route('admin.monetization.index'),false)
            ->assertDontSee('Website traffic');
        $this->get('/admin/monetization')->assertForbidden();
    }

    public function test_login_has_no_admin_sidebar(): void
    {
        $this->get('/admin/login')->assertOk()->assertDontSee('id="admin-sidebar"',false);
    }
}
