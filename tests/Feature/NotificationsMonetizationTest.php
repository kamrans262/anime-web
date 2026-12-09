<?php
namespace Tests\Feature;

use App\Models\{Anime,User,MobileToken,UserDevice,NotificationEvent,MemberNotification,PushDelivery,AdPlacement};
use App\Services\Members\{Accounts,Library};
use App\Services\Notifications\{Publisher,Firebase};
use App\Services\Monetization\Analytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationsMonetizationTest extends TestCase
{
    use RefreshDatabase;
    private function member(string $email): User {return User::factory()->create(['email'=>$email]);}
    private function admin(): User
    {
        $u=User::factory()->create();$u->forceFill(['role'=>'admin'])->save();return $u;
    }
    private function authHeaders(User $u): array {return ['Authorization'=>'Bearer '.Accounts::token($u,'Test phone')['token']];}
    private function catalog(): array
    {
        $anime=Anime::create(['title'=>'Example Donghua','slug'=>'example-notifications','description'=>'Original synopsis.','poster_url'=>'https://example.test/poster.webp','is_published'=>true]);
        $season=$anime->seasons()->create(['number'=>1,'title'=>'Example Season','description'=>'Original season synopsis.','is_published'=>true]);
        $episode=$season->episodes()->create(['number'=>1,'description'=>'Episode synopsis.','is_published'=>true,'published_at'=>now()->subMinute()]);
        $episode->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/xabc123','rights_confirmed'=>true]);
        return [$anime,$season,$episode];
    }

    public function test_release_notifications_are_idempotent_and_follow_preferences(): void
    {
        config(['donghua.fcm_enabled'=>false]);
        [$anime,$season,$episode]=$this->catalog();
        $a=$this->member('a@example.test');$b=$this->member('b@example.test');$c=$this->member('c@example.test');$d=$this->member('d@example.test');
        foreach([$a,$b,$d] as $u)Library::add($u,'follows',$anime->id);
        $b->forceFill(['episode_notifications'=>false])->save();
        $d->forceFill(['is_active'=>false])->save();
        $future=$season->episodes()->create(['number'=>2,'is_published'=>true,'published_at'=>now()->addHour()]);
        $future->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/xabc124','rights_confirmed'=>true]);
        $this->artisan('donghua:notifications')->assertSuccessful();
        $this->artisan('donghua:notifications')->assertSuccessful();
        $this->assertDatabaseCount('notification_events',1);
        $this->assertDatabaseCount('member_notifications',1);
        $this->assertDatabaseCount('push_deliveries',0);
        $this->assertNull($future->fresh()->notification_queued_at);
        $item=MemberNotification::firstOrFail();
        $this->assertEquals($a->id,$item->user_id);
        $one=$this->authHeaders($a);$two=$this->authHeaders($c);
        $this->getJson('/api/v1/notifications',$one)->assertOk()->assertJsonPath('unread_count',1)->assertJsonPath('data.0.episode_id',$episode->id);
        $this->getJson('/api/v1/notifications',$two)->assertOk()->assertJsonCount(0,'data');
        $this->patchJson('/api/v1/notifications/'.$item->id.'/read',[],$two)->assertNotFound();
        $this->patchJson('/api/v1/notifications/'.$item->id.'/read',[],$one)->assertNoContent();
        $this->getJson('/api/v1/notifications',$one)->assertJsonPath('unread_count',0);
        $this->actingAs($a)->get('/account/notifications')->assertOk()->assertSee('Example Donghua')->assertHeader('X-Robots-Tag','noindex, follow');
        $episode->update(['is_published'=>false]);
        $this->getJson('/api/v1/notifications',$one)->assertJsonCount(0,'data');
    }

    public function test_admin_announcements_require_opt_in_and_confirmation(): void
    {
        $a=$this->member('a@example.test');$b=$this->member('b@example.test');
        $a->forceFill(['announcement_notifications'=>true])->save();
        $editor=User::factory()->create();$editor->forceFill(['role'=>'editor'])->save();
        $this->actingAs($editor)->post('/admin/notifications',['title'=>'News','body'=>'Update','confirm'=>1])->assertForbidden();
        $this->actingAs($this->admin())->get('/admin/notifications')->assertOk();
        $this->post('/admin/notifications',['title'=>'News','body'=>'Update'])->assertSessionHasErrors('confirm');
        $this->post('/admin/notifications',['title'=>'News','body'=>'Update','confirm'=>1])->assertSessionHasNoErrors()->assertRedirect();
        app(Publisher::class)->fanout();
        $this->assertDatabaseCount('member_notifications',1);
        $this->assertDatabaseHas('member_notifications',['user_id'=>$a->id]);
        $this->assertDatabaseMissing('member_notifications',['user_id'=>$b->id]);
    }

    public function test_device_token_is_encrypted_and_revoked_with_mobile_session(): void
    {
        $user=$this->member('a@example.test');$headers=$this->authHeaders($user);
        $registration='test-registration-token-123456';
        $this->putJson('/api/v1/devices',['registration_token'=>$registration,'platform'=>'android'],$headers)->assertOk();
        $device=UserDevice::firstOrFail();
        $this->assertSame($registration,$device->registration_token);
        $this->assertNotSame($registration,DB::table('user_devices')->where('id',$device->id)->value('registration_token'));
        $this->putJson('/api/v1/notification-preferences',['episode_notifications'=>true,'announcement_notifications'=>false,'push_notifications'=>true],$headers)->assertOk()->assertJsonPath('data.push_notifications',true);
        $this->postJson('/api/v1/auth/logout',[],$headers)->assertNoContent();
        $this->assertDatabaseCount('user_devices',0);
    }

    public function test_push_dispatch_uses_opt_in_and_does_not_resend_success(): void
    {
        config(['donghua.fcm_enabled'=>true]);
        [$anime]=$this->catalog();$user=$this->member('a@example.test');Library::add($user,'follows',$anime->id);
        $user->forceFill(['push_notifications'=>true])->save();
        $headers=$this->authHeaders($user);$registration='test-registration-token-abcdef';
        $this->putJson('/api/v1/devices',['registration_token'=>$registration,'platform'=>'ios'],$headers)->assertOk();
        $fake=\Mockery::mock(Firebase::class);
        $fake->shouldReceive('send')->once()->with($registration,\Mockery::on(fn($data)=>$data['anime_id']===$anime->id && $data['episode_id']!==null))->andReturn(['status'=>'sent']);
        $this->app->instance(Firebase::class,$fake);
        $this->artisan('donghua:notifications')->assertSuccessful();
        $this->artisan('donghua:notifications')->assertSuccessful();
        $this->assertDatabaseHas('push_deliveries',['status'=>'sent','attempts'=>1]);
    }

    public function test_ads_are_safe_disabled_by_default_and_admin_only(): void
    {
        [$anime]=$this->catalog();
        config(['donghua.ads_enabled'=>false]);
        $admin=$this->admin();$this->actingAs($admin)->get('/admin/monetization')->assertOk();
        $payload=['enabled'=>1,'title'=>'Example sponsor','image_url'=>'https://example.test/banner.webp','target_url'=>'https://example.test/sponsor'];
        $this->put('/admin/monetization/ads/sidebar',$payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->put('/admin/monetization/ads/mobile_home',$payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->put('/admin/monetization/ads/home_below_hero',array_replace($payload,['target_url'=>'javascript:alert(1)']))->assertSessionHasErrors('target_url');
        $this->get('/')->assertOk()->assertDontSee('Example sponsor');
        $this->getJson('/api/v1/ads')->assertJsonCount(0,'data');
        config(['donghua.ads_enabled'=>true]);
        $this->get('/')->assertOk()->assertSee('Example sponsor')->assertSee('rel="sponsored noopener noreferrer"',false);
        $this->getJson('/api/v1/ads')->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.placement','mobile_home');
        $this->actingAs($this->member('user@example.test'))->put('/admin/monetization/ads/sidebar',$payload)->assertForbidden();
    }

    public function test_page_views_count_real_page_requests_not_bots_or_api(): void
    {
        config(['donghua.analytics_enabled'=>true]);
        [$anime,$season,$episode]=$this->catalog();$path='/anime/example-notifications/season-1/episode-1';
        $this->get($path,['User-Agent'=>'Mozilla/5.0 ExampleBrowser'])->assertOk();
        $this->get($path,['User-Agent'=>'Mozilla/5.0 ExampleBrowser'])->assertOk();
        $this->get($path,['User-Agent'=>'Googlebot'])->assertOk();
        $this->getJson('/api/v1/episodes/'.$episode->id,['User-Agent'=>'Mozilla/5.0 ExampleBrowser'])->assertOk();
        $this->get('/not-a-real-page',['User-Agent'=>'Mozilla/5.0 ExampleBrowser'])->assertNotFound();
        $this->assertDatabaseHas('daily_page_views',['kind'=>'episode','content_id'=>$episode->id,'views'=>2]);
        $this->assertEquals(2,Analytics::report(7)['total']);
        $this->assertEquals($anime->id,Analytics::popular()->first()->id);
        $this->get('/')->assertOk()->assertSee('Popular This Week');
    }
}
