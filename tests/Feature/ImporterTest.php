<?php
namespace Tests\Feature;

use App\Models\{Anime,Episode,ImportBatch,ImportCatalog,ImportScan,User};
use App\Services\Importer\{CatalogSnapshot,DraftImporter,FeedTransport};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImporterTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role='admin'): User
    {
        $user=User::factory()->create(); $user->forceFill(['role'=>$role])->save();
        return $user;
    }

    private function snapshot(): array
    {
        return ['animes'=>[['key'=>'example','title'=>'Example Donghua','type'=>'series','status'=>'ongoing','year'=>2025,
            'seasons'=>[['number'=>1,'episodes'=>[
                ['number'=>1,'kind'=>'full','title'=>'First episode','sources'=>[['url'=>'https://www.youtube.com/watch?v=dQw4w9WgXcQ','language'=>'en','quality'=>'auto']]],
                ['number'=>2,'kind'=>'full'],
                ['number'=>3,'kind'=>'preview'],
            ]],['number'=>2,'episodes'=>[['number'=>1,'kind'=>'full']]]]]]];
    }

    private function stage(): ImportCatalog
    {
        $this->post(route('admin.importer.stage'),['provider'=>'licensed','authorized'=>'1','snapshot'=>json_encode($this->snapshot())])
            ->assertRedirect(route('admin.importer.index',['provider'=>'licensed']))->assertSessionHasNoErrors();
        return ImportCatalog::firstOrFail();
    }

    private function queue(ImportCatalog $catalog,string $target='new',array $extra=[]): ImportBatch
    {
        $this->post(route('admin.importer.queue',$catalog),array_replace([
            'target'=>$target,'digest'=>DraftImporter::digest($catalog),'numbering_confirmed'=>'1','all'=>'1',
        ],$extra))->assertRedirect()->assertSessionHasNoErrors();
        return ImportBatch::latest('id')->firstOrFail();
    }

    public function test_admin_only_access_and_disabled_feed(): void
    {
        $this->get('/admin/importer')->assertRedirect(route('admin.login'));
        $this->actingAs($this->staff('editor'))->get('/admin/importer')->assertForbidden();
        $this->post(route('admin.importer.stage'),[])->assertForbidden();
        $this->actingAs($this->staff())->get('/admin/importer')->assertOk()->assertSee('Content Importer')->assertSee('Live scanning is not configured');
        $this->post(route('admin.importer.scan'),['provider'=>'donghuastream'])->assertSessionHasErrors('provider');
        $this->assertDatabaseCount('import_scans',0);
    }

    public function test_complete_anime_import_is_draft_bounded_and_idempotent(): void
    {
        $this->actingAs($this->staff());
        $catalog=$this->stage();
        $this->get(route('admin.importer.review',$catalog))->assertOk()->assertSee('Example Donghua')->assertSee('excluded');
        $batch=$this->queue($catalog,'new',['authorize_sources'=>'1']);
        $anime=$batch->anime;
        $this->assertFalse($anime->is_published);
        $this->assertSame(3,$batch->total);
        $this->artisan('donghua:import-process',['--limit'=>1])->assertSuccessful();
        $this->assertSame(1,$batch->fresh()->processed);
        $this->artisan('donghua:import-process')->assertSuccessful();
        $this->assertSame('completed',$batch->fresh()->status);
        $this->assertSame(3,$batch->fresh()->created);
        $this->assertDatabaseCount('episodes',3);
        $this->assertDatabaseCount('seasons',2);
        $this->assertDatabaseCount('episode_sources',1);
        $this->assertSame(0,Episode::published()->count());
        $ep=$anime->seasons()->where('number',1)->firstOrFail()->episodes()->where('number',1)->firstOrFail();
        $this->assertSame('First episode',$ep->title);
        $this->assertTrue($ep->sources()->firstOrFail()->rights_confirmed);
        $this->assertStringNotContainsString('youtube',DB::table('episode_sources')->value('source_url'));
        $this->assertStringNotContainsString('youtube',DB::table('import_catalogs')->value('payload'));
        $this->get(route('admin.importer.batch',$batch))->assertOk();
        $catalog->refresh();
        $repeat=$this->queue($catalog,(string)$anime->id);
        $this->artisan('donghua:import-process')->assertSuccessful();
        $this->assertSame(3,$repeat->fresh()->skipped);
        $this->assertDatabaseCount('episodes',3);
        $this->assertDatabaseCount('episode_sources',1);
    }

    public function test_single_episode_import_does_not_attach_unapproved_sources(): void
    {
        $this->actingAs($this->staff());
        $catalog=$this->stage();
        $anime=Anime::create(['title'=>'Local title','slug'=>'local-title','status'=>'ongoing','type'=>'series','is_published'=>false]);
        $batch=$this->queue($catalog,(string)$anime->id,['all'=>'0','episodes'=>['1:1','1:3']]);
        $this->artisan('donghua:import-process')->assertSuccessful();
        $this->assertSame(1,$batch->fresh()->created);
        $this->assertDatabaseCount('episode_sources',0);
        $this->assertDatabaseCount('episodes',1);
        $this->assertSame($anime->id,$catalog->fresh()->anime_id);
        $this->get(route('admin.importer.review',$catalog))->assertOk()->assertSee('draft');
    }

    public function test_stale_review_conflicts_unsupported_sources_and_duplicates_are_rejected(): void
    {
        $this->actingAs($this->staff());
        $catalog=$this->stage();
        $this->post(route('admin.importer.queue',$catalog),[
            'target'=>'new','digest'=>str_repeat('a',64),'all'=>'1','numbering_confirmed'=>'1',
        ])->assertSessionHasErrors('episodes');
        $snapshot=$this->snapshot();
        $snapshot['animes'][0]['seasons'][0]['episodes'][0]['sources'][0]['url']='https://example.test/player';
        $this->post(route('admin.importer.stage'),['provider'=>'licensed','authorized'=>'1','snapshot'=>json_encode($snapshot)])->assertSessionHasErrors('snapshot');
        $snapshot=$this->snapshot();
        $snapshot['animes'][0]['seasons'][0]['episodes'][]=$snapshot['animes'][0]['seasons'][0]['episodes'][0];
        $this->post(route('admin.importer.stage'),['provider'=>'licensed','authorized'=>'1','snapshot'=>json_encode($snapshot)])->assertSessionHasErrors('snapshot');
        $this->assertDatabaseCount('animes',0);
    }

    public function test_cancel_resume_preserves_drafts(): void
    {
        $this->actingAs($this->staff());
        $batch=$this->queue($this->stage());
        $this->artisan('donghua:import-process',['--limit'=>1])->assertSuccessful();
        $this->post(route('admin.importer.status',$batch),['action'=>'cancel'])->assertRedirect();
        $this->artisan('donghua:import-process')->assertSuccessful();
        $this->assertSame(1,$batch->fresh()->processed);
        $this->post(route('admin.importer.status',$batch),['action'=>'resume'])->assertRedirect();
        $this->artisan('donghua:import-process')->assertSuccessful();
        $this->assertSame('completed',$batch->fresh()->status);
        $this->assertDatabaseCount('episodes',3);
    }

    public function test_authorized_feed_scans_and_failure_retains_catalog(): void
    {
        config(['importer.feeds.licensed.url'=>'https://catalog.example.org/feed.json','importer.feeds.licensed.authorized'=>true]);
        $transport=$this->mock(FeedTransport::class);
        $transport->shouldReceive('get')->once()->with('https://catalog.example.org/feed.json')->andReturn(json_encode($this->snapshot()));
        $this->artisan('donghua:import-scan',['--provider'=>'licensed'])->assertSuccessful();
        $this->assertDatabaseCount('import_catalogs',1);
        $this->assertDatabaseHas('import_scans',['provider'=>'licensed','status'=>'success','titles'=>1]);
        $transport->shouldReceive('get')->once()->with('https://catalog.example.org/feed.json')->andReturn('invalid json');
        $this->artisan('donghua:import-scan',['--provider'=>'licensed'])->assertExitCode(1);
        $this->assertDatabaseCount('import_catalogs',1);
        $this->assertDatabaseHas('import_scans',['provider'=>'licensed','status'=>'failed']);
        $this->assertDatabaseCount('animes',0);
    }

    public function test_feed_transport_rejects_non_https_and_ip_literal_without_fetching(): void
    {
        foreach(['http://example.org/feed','https://127.0.0.1/feed','https://user:pass@example.org/feed','https://example.org:8443/feed'] as $url) {
            try {
                (new FeedTransport())->get($url);
                $this->fail('Unsafe URL accepted');
            } catch(\RuntimeException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }
}
