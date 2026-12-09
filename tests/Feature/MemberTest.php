<?php
namespace Tests\Feature;

use App\Models\{Anime,User,MobileToken};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Hash};
use Tests\TestCase;

class MemberTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $email='member@example.test'): User
    {
        return User::factory()->create(['email'=>$email,'password'=>'Strong-password-123','role'=>'member']);
    }
    private function signIn(User $u,string $device='Flutter test'): string
    {
        return $this->postJson('/api/v1/auth/login',['email'=>$u->email,'password'=>'Strong-password-123','device_name'=>$device])
            ->assertOk()->json('data.token');
    }
    private function catalog(): array
    {
        $anime=Anime::create(['title'=>'Member Example','slug'=>'member-example','description'=>'Original synopsis.','is_published'=>true]);
        $season=$anime->seasons()->create(['number'=>1,'title'=>'First Season','description'=>'Original season synopsis.','is_published'=>true]);
        $episode=$season->episodes()->create(['number'=>1,'is_published'=>true,'published_at'=>now()->subDay()]);
        $episode->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/xabc123','rights_confirmed'=>true]);
        return [$anime,$episode];
    }

    public function test_mobile_home_uses_published_catalog(): void
    {
        [$anime,$episode]=$this->catalog();
        Anime::create(['title'=>'Draft Anime','slug'=>'draft-anime','is_published'=>false]);
        $this->getJson('/api/v1/home')->assertOk()->assertJsonCount(1,'data.latest')->assertJsonPath('data.latest.0.id',$episode->id)->assertJsonCount(1,'data.recent');
    }

    public function test_register_does_not_allow_privilege_escalation_and_token_is_hashed(): void
    {
        $data=['name'=>'New Member','email'=>'NEW@example.test','password'=>'Strong-password-123','password_confirmation'=>'Strong-password-123','device_name'=>'Android','role'=>'admin','is_active'=>false];
        $response=$this->postJson('/api/v1/auth/register',$data)->assertCreated();
        $plain=$response->json('data.token');$user=User::where('email','new@example.test')->firstOrFail();
        $this->assertSame('member',$user->role);$this->assertTrue($user->is_active);$this->assertTrue(Hash::check($data['password'],$user->password));
        $this->assertDatabaseHas('mobile_tokens',['user_id'=>$user->id,'token_hash'=>hash('sha256',$plain)]);
        $this->assertDatabaseMissing('mobile_tokens',['token_hash'=>$plain]);
        $this->getJson('/api/v1/me',['Authorization'=>'Bearer '.$plain])->assertOk()->assertJsonPath('data.id',$user->id)->assertJsonMissingPath('data.password')->assertJsonMissingPath('data.role')->assertHeader('X-Robots-Tag','noindex, follow');
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_mobile_tokens_expire_and_logout_revokes_only_the_current_token(): void
    {
        $u=$this->member();$first=$this->signIn($u,'Android');$second=$this->signIn($u,'iOS');
        $this->postJson('/api/v1/auth/logout',[],['Authorization'=>'Bearer '.$first])->assertNoContent();
        $this->getJson('/api/v1/me',['Authorization'=>'Bearer '.$first])->assertUnauthorized();
        $this->getJson('/api/v1/me',['Authorization'=>'Bearer '.$second])->assertOk();
        MobileToken::where('token_hash',hash('sha256',$second))->update(['expires_at'=>now()->subMinute()]);
        $this->getJson('/api/v1/me',['Authorization'=>'Bearer '.$second])->assertUnauthorized();
    }

    public function test_libraries_are_shared_but_members_are_isolated(): void
    {
        [$anime,$episode]=$this->catalog();$a=$this->member('a@example.test');$b=$this->member('b@example.test');
        $one=['Authorization'=>'Bearer '.$this->signIn($a)];$two=['Authorization'=>'Bearer '.$this->signIn($b)];
        $this->putJson('/api/v1/bookmarks/'.$anime->id,[],$one)->assertOk();
        $this->putJson('/api/v1/bookmarks/'.$anime->id,[],$one)->assertOk();
        $this->assertDatabaseCount('bookmarks',1);
        $this->putJson('/api/v1/animes/'.$anime->id.'/follow',[],$one)->assertOk();
        $this->putJson('/api/v1/watch-history/'.$episode->id,['position_seconds'=>42,'duration_seconds'=>600,'completed'=>false],$one)->assertNoContent();
        $this->getJson('/api/v1/bookmarks',$two)->assertOk()->assertJsonCount(0,'data');
        $this->getJson('/api/v1/watch-history',$two)->assertOk()->assertJsonCount(0,'data');
        $this->deleteJson('/api/v1/bookmarks/'.$anime->id,[],$two)->assertNoContent();
        $this->getJson('/api/v1/bookmarks',$one)->assertOk()->assertJsonPath('data.0.id',$anime->id);
        $this->getJson('/api/v1/watch-history',$one)->assertOk()->assertJsonPath('data.0.position_seconds',42);
        $this->getJson('/api/v1/animes/'.$anime->id.'/my-state',$one)->assertJsonPath('data.following',true);
        $this->actingAs($a)->get('/account/bookmarks')->assertOk()->assertSee('Member Example');
        $this->get('/account/history')->assertOk()->assertSee('00:00:42');
        $this->post(route('member.bookmark',$anime->id),['enabled'=>0])->assertRedirect();
        $this->getJson('/api/v1/bookmarks',$one)->assertJsonCount(0,'data');
        $anime->update(['is_published'=>false]);
        $this->getJson('/api/v1/watch-history',$one)->assertJsonCount(0,'data');
        $this->putJson('/api/v1/bookmarks/'.$anime->id,[],$one)->assertNotFound();
    }

    public function test_ratings_are_unique_and_aggregate_real_member_scores(): void
    {
        [$anime]=$this->catalog();$a=$this->member('a@example.test');$b=$this->member('b@example.test');
        $one=['Authorization'=>'Bearer '.$this->signIn($a)];$two=['Authorization'=>'Bearer '.$this->signIn($b)];
        $path='/api/v1/animes/'.$anime->id.'/rating';
        $this->putJson($path,['score'=>5],$one)->assertOk()->assertJsonPath('data.count',1);
        $this->putJson($path,['score'=>3],$one)->assertOk()->assertJsonPath('data.count',1);
        $this->putJson($path,['score'=>5],$two)->assertOk()->assertJsonPath('data.count',2)->assertJsonPath('data.average',4);
        $this->putJson($path,['score'=>6],$one)->assertUnprocessable();
        $this->get('/anime/member-example')->assertOk()->assertSee('4.0/5 (2 ratings)');
        $this->getJson('/api/v1/animes/'.$anime->id)->assertJsonPath('data.rating.count',2);
        $this->deleteJson($path,[],$one)->assertNoContent();
        $this->getJson('/api/v1/animes/'.$anime->id)->assertJsonPath('data.rating.count',1);
    }

    public function test_only_admin_can_suspend_members_and_tokens_are_revoked(): void
    {
        $u=$this->member();$plain=$this->signIn($u);
        $editor=User::factory()->create();$editor->forceFill(['role'=>'editor'])->save();
        $admin=User::factory()->create();$admin->forceFill(['role'=>'admin'])->save();
        $this->actingAs($editor)->patch(route('admin.users.status',$u),['is_active'=>0])->assertForbidden();
        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee($u->email);
        $this->patch(route('admin.users.status',$u),['is_active'=>0])->assertRedirect();
        $this->assertFalse($u->fresh()->is_active);
        $this->getJson('/api/v1/me',['Authorization'=>'Bearer '.$plain])->assertUnauthorized();
        $this->postJson('/api/v1/auth/login',['email'=>$u->email,'password'=>'Strong-password-123','device_name'=>'Android'])->assertUnprocessable();
        $this->patch(route('admin.users.status',$admin),['is_active'=>0])->assertNotFound();
    }

    public function test_password_change_invalidates_tokens(): void
    {
        $u=$this->member();$first=$this->signIn($u);$second=$this->signIn($u);
        $this->putJson('/api/v1/auth/password',['current_password'=>'Strong-password-123','password'=>'New-strong-password-456','password_confirmation'=>'New-strong-password-456'],['Authorization'=>'Bearer '.$first])->assertOk();
        $this->assertDatabaseMissing('mobile_tokens',['user_id'=>$u->id]);
        $this->getJson('/api/v1/me',['Authorization'=>'Bearer '.$second])->assertUnauthorized();
        $this->assertTrue(Hash::check('New-strong-password-456',$u->fresh()->password));
    }

    public function test_website_registration_login_and_private_pages(): void
    {
        $this->get('/account')->assertRedirect(route('member.login'));
        $this->get('/register')->assertOk()->assertHeader('X-Robots-Tag','noindex, follow');
        $this->post('/register',['name'=>'Website Member','email'=>'web@example.test','password'=>'Strong-password-123','password_confirmation'=>'Strong-password-123'])->assertRedirect(route('member.account'));
        $this->get('/account')->assertOk()->assertSee('Website Member')->assertHeader('X-Robots-Tag','noindex, follow');
        $this->post('/logout')->assertRedirect(route('public.home'));
        $this->post('/login',['email'=>'web@example.test','password'=>'Strong-password-123'])->assertRedirect(route('member.account'));
        $this->get('/admin')->assertForbidden();
    }
}
