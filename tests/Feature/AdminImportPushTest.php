<?php
namespace Tests\Feature;

use App\Models\{AdminImportPushDevice,ImportCatalog,User};
use App\Services\Importer\AdminImportPush;
use App\Services\Notifications\Firebase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Cache,DB,Http};
use Tests\TestCase;

class AdminImportPushTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user=User::factory()->create();$user->forceFill(['role'=>'admin'])->save();
        return $user;
    }

    private function enable(): void
    {
        config(['app.url'=>'https://example.test','session.driver'=>'database','donghua.fcm_enabled'=>true,
            'donghua.fcm_project_id'=>'donghua-example','donghua.fcm_credentials_path'=>'fixture',
            'importer.admin_push_enabled'=>true,'importer.firebase_web.apiKey'=>'fixture-api-key',
            'importer.firebase_web.appId'=>'fixture-app-id','importer.firebase_web.messagingSenderId'=>'123456',
            'importer.firebase_web.vapidKey'=>'fixture-public-key']);
    }

    public function test_push_is_disabled_by_default_and_admin_only(): void
    {
        $this->actingAs($this->admin());
        $this->get(route('admin.importer.push'))->assertOk()->assertSee('Browser push is disabled');
        $this->get(route('admin.importer.push.worker'))->assertNotFound();
        $this->postJson(route('admin.importer.push.register'),['token'=>'fixture-registration-token'])->assertForbidden();
        $this->assertDatabaseCount('admin_import_push_devices',0);
        $member=User::factory()->create();
        $this->actingAs($member)->get(route('admin.importer.push'))->assertForbidden();
    }

    public function test_session_bound_push_is_encrypted_deduplicated_and_revoked(): void
    {
        $this->enable();$admin=$this->admin();$push=app(AdminImportPush::class);
        $session='fixture-session-id';$token='fixture-registration-token';
        DB::table('sessions')->insert(['id'=>$session,'user_id'=>$admin->id,'payload'=>'fixture','last_activity'=>now()->timestamp]);
        $push->register($admin,$session,$token);
        $this->assertDatabaseCount('admin_import_push_devices',1);
        $raw=DB::table('admin_import_push_devices')->first();
        $this->assertNotSame($session,$raw->session_id);
        $this->assertNotSame($token,$raw->registration_token);
        $catalog=ImportCatalog::create(['provider'=>'animexin','external_key'=>'web:example','title'=>'Example','payload'=>['seasons'=>[]]]);
        DB::table('import_alerts')->insert(['catalog_id'=>$catalog->id,'source_season'=>1,'source_episode'=>1,'kind'=>'website_candidate','created_at'=>now()]);
        $firebase=$this->mock(Firebase::class);
        $firebase->shouldReceive('send')->once()->with($token,\Mockery::on(fn($d)=>$d['admin_web']===true && !str_contains($d['body'],'Example') && $d['web_url']==='https://example.test/admin/importer/alerts'))->andReturn(['status'=>'sent']);
        $this->assertSame(1,$push->run($firebase));
        $this->assertSame(0,$push->run($firebase));
        $push->register($admin,$session,$token);
        $this->assertSame(0,$push->run($firebase));
        AdminImportPush::revoke($session);
        $this->assertDatabaseCount('admin_import_push_devices',0);
    }

    public function test_expired_or_non_admin_session_is_never_sent_to(): void
    {
        $this->enable();$admin=$this->admin();$push=app(AdminImportPush::class);
        $push->register($admin,'expired-session','fixture-registration-token');
        $catalog=ImportCatalog::create(['provider'=>'animexin','external_key'=>'web:example','title'=>'Example','payload'=>['seasons'=>[]]]);
        DB::table('import_alerts')->insert(['catalog_id'=>$catalog->id,'source_season'=>1,'source_episode'=>1,'kind'=>'website_candidate','created_at'=>now()]);
        $firebase=$this->mock(Firebase::class);
        $firebase->shouldNotReceive('send');
        $this->assertSame(0,$push->run($firebase));
        $this->assertDatabaseCount('admin_import_push_devices',0);
    }

    public function test_firebase_web_delivery_payload_preserves_member_delivery_contract(): void
    {
        $this->enable();
        Cache::put('donghua:fcm-access:donghua-example','fixture-access-token',300);
        Http::fake(['https://fcm.googleapis.com/*'=>Http::response(['name'=>'fixture'],200)]);
        $firebase=app(Firebase::class);
        $data=['id'=>1,'title'=>'Generic','body'=>'Review alerts','web_url'=>'https://example.test/admin/importer/alerts','admin_web'=>true];
        $this->assertSame(['status'=>'sent'],$firebase->send('fixture-token',$data));
        Http::assertSent(fn($r)=>$r['message']['webpush']['fcm_options']['link']===$data['web_url'] && !isset($r['message']['android'],$r['message']['data']['episode_id']));
        $data['admin_web']=false;$data['episode_id']=9;$data['anime_id']=8;
        $this->assertSame(['status'=>'sent'],$firebase->send('fixture-token',$data));
        Http::assertSent(fn($r)=>isset($r['message']['android']) && $r['message']['data']['episode_id']==='9' && !isset($r['message']['webpush']));
    }
}
