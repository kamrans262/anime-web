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

    public function test_authorized_snapshot_keeps_more_than_five_unique_servers_and_appends_without_duplicates(): void
    {
        $this->actingAs($this->staff());
        $snapshot=$this->snapshot();
        $sources=[];
        for($i=1;$i<=8;$i++) $sources[]=['url'=>'https://www.dailymotion.com/video/xtest'.$i,'language'=>'en','quality'=>'auto'];
        $sources[]=['url'=>'https://geo.dailymotion.com/player/test.html?video=xtest1','language'=>'en','quality'=>'auto'];
        $snapshot['animes'][0]['seasons'][0]['episodes'][0]['sources']=$sources;
        $this->post(route('admin.importer.stage'),['provider'=>'licensed','authorized'=>'1','snapshot'=>json_encode($snapshot)])->assertSessionHasNoErrors();
        $catalog=ImportCatalog::firstOrFail();
        $this->assertCount(8,$catalog->payload['seasons'][0]['episodes'][0]['sources']);
        $batch=$this->queue($catalog,'new',['authorize_sources'=>'1']);
        $this->artisan('donghua:import-process')->assertSuccessful();
        $this->assertDatabaseCount('episode_sources',8);
        $repeat=$this->queue($catalog->fresh(),(string)$batch->anime_id,['append_sources'=>'1','authorize_sources'=>'1']);
        $this->artisan('donghua:import-process')->assertSuccessful();
        $this->assertDatabaseCount('episode_sources',8);
        $this->assertSame(0,$repeat->fresh()->failed);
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

    public function test_number_mapping_and_licensed_metadata_are_preserved(): void
    {
        $this->actingAs($this->staff());
        $snapshot=$this->snapshot();
        $a=&$snapshot['animes'][0];
        $a['description']='Original licensed synopsis';
        $a['poster_url']='https://images.example.org/poster.webp';
        $a['studio']='Example Studio';
        $a['genres']=['Fantasy','Action'];
        $a['seasons'][0]['banner_url']='https://images.example.org/banner.webp';
        $a['seasons'][0]['episodes'][0]['description']='Authorized episode description';
        $a['seasons'][0]['episodes'][0]['thumbnail_url']='https://images.example.org/episode.webp';
        $this->post(route('admin.importer.stage'),['provider'=>'licensed','authorized'=>'1','snapshot'=>json_encode($snapshot)])->assertSessionHasNoErrors();
        $catalog=ImportCatalog::firstOrFail();
        $map=[1=>['season'=>3,'offset'=>100],2=>['season'=>4,'offset'=>0]];
        $this->get(route('admin.importer.review',$catalog).'?'.http_build_query(['mapping'=>$map]))->assertOk()->assertSee('E101');
        $batch=$this->queue($catalog,'new',['mapping'=>$map,'metadata_authorized'=>'1']);
        $this->artisan('donghua:import-process')->assertSuccessful();
        $anime=$batch->anime;
        $this->assertSame('Original licensed synopsis',$anime->description);
        $this->assertSame('Example Studio',$anime->studio->name);
        $this->assertSame(2,$anime->genres()->count());
        $season=$anime->seasons()->where('number',3)->firstOrFail();
        $this->assertSame('https://images.example.org/banner.webp',$season->banner_url);
        $episode=$season->episodes()->where('number',101)->firstOrFail();
        $this->assertSame('Authorized episode description',$episode->description);
        $this->assertFalse($episode->is_published);
        $this->assertSame(0,Episode::published()->count());
        $catalog->refresh();
        $this->assertSame($map[1]['season'],$catalog->number_mapping[1]['season']);
        $this->assertSame($map[1]['offset'],$catalog->number_mapping[1]['offset']);
        $this->post(route('admin.importer.queue',$catalog),[
            'target'=>(string)$anime->id,'digest'=>DraftImporter::digest($catalog),'numbering_confirmed'=>'1','all'=>'1',
            'mapping'=>[1=>['season'=>3,'offset'=>99]],
        ])->assertSessionHasErrors('mapping');
    }

    public function test_number_mapping_collision_is_rejected_before_creating_anime(): void
    {
        $this->actingAs($this->staff());
        $catalog=$this->stage();
        $this->post(route('admin.importer.queue',$catalog),[
            'target'=>'new','digest'=>DraftImporter::digest($catalog),'numbering_confirmed'=>'1','all'=>'1',
            'mapping'=>[1=>['season'=>1,'offset'=>0],2=>['season'=>1,'offset'=>0]],
        ])->assertSessionHasErrors('mapping');
        $this->assertDatabaseCount('animes',0);
        $this->assertDatabaseCount('import_batches',0);
    }

    public function test_metadata_only_import_and_append_sources_are_explicit(): void
    {
        $this->actingAs($this->staff());
        $catalog=$this->stage();
        $batch=$this->queue($catalog,'new',['metadata_only'=>'1']);
        $this->assertSame('completed',$batch->status);
        $this->assertDatabaseCount('seasons',2);
        $this->assertDatabaseCount('episodes',0);
        $anime=$batch->anime;
        $season=$anime->seasons()->where('number',1)->firstOrFail();
        $ep=$season->episodes()->create(['number'=>1,'title'=>'Keep this title','is_published'=>true,'published_at'=>now()]);
        $primary=$ep->sources()->create(['provider'=>'rumble','source_url'=>'https://rumble.com/embed/vexample/','rights_confirmed'=>true,'position'=>0,'language'=>'en']);
        $catalog->refresh();
        $this->post(route('admin.importer.queue',$catalog),[
            'target'=>(string)$anime->id,'digest'=>DraftImporter::digest($catalog),'numbering_confirmed'=>'1','all'=>'1','append_sources'=>'1',
        ])->assertSessionHasErrors('authorize_sources');
        $this->get(route('admin.importer.review',$catalog))->assertOk();
        $batch=$this->queue($catalog,(string)$anime->id,['all'=>'0','episodes'=>['1:1'],'append_sources'=>'1','authorize_sources'=>'1']);
        $this->artisan('donghua:import-process')->assertSuccessful();
        $this->assertSame(1,$batch->fresh()->updated);
        $this->assertSame(2,$ep->sources()->count());
        $this->assertSame($primary->id,$ep->sources()->firstOrFail()->id);
        $this->assertSame('Keep this title',$ep->fresh()->title);
        $this->assertTrue($ep->fresh()->is_published);
        $catalog->refresh();
        $repeat=$this->queue($catalog,(string)$anime->id,['all'=>'0','episodes'=>['1:1'],'append_sources'=>'1','authorize_sources'=>'1']);
        $this->artisan('donghua:import-process')->assertSuccessful();
        $this->assertSame(1,$repeat->fresh()->skipped);
        $this->assertSame(2,$ep->sources()->count());
    }

    public function test_source_health_check_is_non_destructive(): void
    {
        $this->actingAs($this->staff());
        $batch=$this->queue($this->stage(),'new',['authorize_sources'=>'1']);
        $this->artisan('donghua:import-process')->assertSuccessful();
        $source=\App\Models\EpisodeSource::firstOrFail();
        $this->get(route('admin.importer.health'))->assertOk()->assertSee('Not checked');
        $this->mock(FeedTransport::class)->shouldReceive('get')->once()
            ->with(\Mockery::on(fn($url)=>str_starts_with($url,'https://www.youtube.com/oembed?')))
            ->andReturn('{"type":"video","html":"fixture"}');
        $this->post(route('admin.importer.health.check',$source))->assertRedirect(route('admin.importer.health'));
        $this->assertDatabaseHas('import_source_checks',['episode_source_id'=>$source->id,'status'=>'metadata_available']);
        $this->assertDatabaseCount('episode_sources',1);
        $this->get(route('admin.importer.health'))->assertOk()->assertSee('metadata available');
        $source->source_url='https://www.youtube-nocookie.com/embed/abcdefghijk'; $source->save();
        $this->get(route('admin.importer.health'))->assertOk()->assertSee('Not checked');
    }

    public function test_saved_mapping_ignores_json_object_key_order(): void
    {
        $this->actingAs($this->staff());
        $catalog=$this->stage();
        $batch=$this->queue($catalog,'new',['metadata_only'=>'1']);
        $catalog->refresh();
        $digest=DraftImporter::digest($catalog);
        $map=$catalog->number_mapping;
        foreach($map as &$m) $m=['offset'=>$m['offset'],'season'=>$m['season']];
        unset($m);
        $catalog->number_mapping=$map;
        $this->assertSame($digest,DraftImporter::digest($catalog));
        $this->assertSame(['season'=>1,'offset'=>0],\App\Services\Importer\NumberMapping::resolve($catalog)[1]);
    }

    public function test_alerts_are_deduplicated_and_health_checks_are_bounded(): void
    {
        $this->actingAs($this->staff());
        $catalog=$this->stage();
        $batch=$this->queue($catalog,'new',['metadata_only'=>'1']);
        $catalog->refresh();
        $alerts=app(\App\Services\Importer\ImportAlerts::class);
        $rows=app(DraftImporter::class)->comparison($catalog,$batch->anime);
        $alerts->record($catalog,$rows);
        $alerts->record($catalog,$rows);
        $this->assertSame(3,$alerts->unreadCount());
        $this->get('/admin')->assertOk()->assertSee('3 unread missing episode alerts');
        $this->get(route('admin.importer.alerts'))->assertOk()->assertSee('Example Donghua');
        $this->post(route('admin.importer.alerts.read'))->assertRedirect();
        $this->assertSame(0,$alerts->unreadCount());
        $alerts->record($catalog,$rows);
        $this->assertSame(0,$alerts->unreadCount());
        $season=$batch->anime->seasons()->where('number',1)->firstOrFail();
        for($i=1;$i<=3;$i++) {
            $episode=$season->episodes()->create(['number'=>$i,'is_published'=>false]);
            $episode->sources()->create(['provider'=>'youtube','source_url'=>'https://www.youtube-nocookie.com/embed/abcdefghijk','language'=>'en','rights_confirmed'=>true,'position'=>0]);
        }
        $this->artisan('donghua:import-health')->assertSuccessful();
        $this->assertDatabaseCount('import_source_checks',0);
        config(['importer.health_checks_enabled'=>true]);
        $this->mock(FeedTransport::class)->shouldReceive('get')->times(2)->andReturn('{"type":"video","html":"fixture"}');
        $this->artisan('donghua:import-health',['--limit'=>100])->assertSuccessful();
        $this->assertDatabaseCount('import_source_checks',2);
        $this->assertDatabaseCount('episode_sources',3);
    }

    public function test_title_matching_detects_chinese_and_aliases_without_auto_mapping(): void
    {
        $this->actingAs($this->staff());
        $catalog=$this->stage();
        $anime=Anime::create(['title'=>'Different English Title','slug'=>'different-english-title','original_title'=>'仙逆','aliases'=>"Example Donghua\nXian Ni",'type'=>'series','status'=>'ongoing','is_published'=>false]);
        $this->get(route('admin.importer.review',$catalog))->assertOk()->assertSee('Possible existing anime matches')->assertSee($anime->title);
        $this->post(route('admin.importer.queue',$catalog),[
            'target'=>'new','digest'=>DraftImporter::digest($catalog),'numbering_confirmed'=>'1','all'=>'1'
        ])->assertSessionHasErrors('anime_id');
        $this->assertDatabaseCount('animes',1);
        $this->assertNull($catalog->fresh()->anime_id);
        $matches=app(\App\Services\Importer\AnimeMatcher::class)->suggestions(['title'=>'仙逆','type'=>'series']);
        $this->assertSame($anime->id,$matches[0]['id']);
    }

    public function test_range_selection_uses_source_season_and_excludes_previews(): void
    {
        $this->actingAs($this->staff());
        $catalog=$this->stage();
        $batch=$this->queue($catalog,'new',['all'=>'0','selection_mode'=>'range','range_season'=>'1','range_from'=>'2','range_to'=>'3']);
        $this->assertSame(1,$batch->total);
        $this->artisan('donghua:import-process')->assertSuccessful();
        $this->assertDatabaseHas('episodes',['number'=>2]);
        $this->assertDatabaseCount('episodes',1);
        $catalog->refresh();
        $this->post(route('admin.importer.queue',$catalog),[
            'target'=>(string)$batch->anime_id,'digest'=>DraftImporter::digest($catalog),'numbering_confirmed'=>'1',
            'selection_mode'=>'latest','range_season'=>'1'
        ])->assertSessionHasErrors('episodes');
    }

    public function test_latest_selection_uses_date_not_highest_number(): void
    {
        $payload=['seasons'=>[['number'=>1,'episodes'=>[
            ['number'=>8,'kind'=>'full','release_date'=>'2025-01-03'],
            ['number'=>9,'kind'=>'full','release_date'=>'2025-01-02'],
            ['number'=>10,'kind'=>'preview','release_date'=>'2025-01-04'],
        ]]]];
        $this->assertSame([['1:8'],false],\App\Services\Importer\EpisodeSelection::resolve($payload,['selection_mode'=>'latest','range_season'=>1]));
    }

    public function test_bulk_import_creates_multiple_draft_jobs_and_rejects_stale_review(): void
    {
        $this->actingAs($this->staff());
        $one=$this->stage();
        $snapshot=$this->snapshot();
        $snapshot['animes'][0]['key']='example-two';
        $snapshot['animes'][0]['title']='Second Example';
        $this->post(route('admin.importer.stage'),['provider'=>'licensed','authorized'=>'1','snapshot'=>json_encode($snapshot)])->assertSessionHasNoErrors();
        $two=ImportCatalog::where('external_key','example-two')->firstOrFail();
        $this->get(route('admin.importer.index',['provider'=>'all']))->assertOk()->assertSee('Second Example');
        $this->get(route('admin.importer.bulk').'?'.http_build_query(['ids'=>[$one->id,$two->id]]))->assertOk()->assertSee('Second Example');
        $items=[['id'=>$one->id,'digest'=>DraftImporter::digest($one),'target'=>'new'],['id'=>$two->id,'digest'=>str_repeat('a',64),'target'=>'new']];
        $this->post(route('admin.importer.bulk.queue'),['items'=>$items,'numbering_confirmed'=>'1'])->assertSessionHasErrors('episodes');
        $this->assertDatabaseCount('animes',0);
        $items[1]['digest']=DraftImporter::digest($two);
        $this->post(route('admin.importer.bulk.queue'),['items'=>$items,'numbering_confirmed'=>'1'])->assertRedirect()->assertSessionHasNoErrors();
        $this->artisan('donghua:import-process')->assertSuccessful();
        $this->assertDatabaseCount('animes',2);
        $this->assertDatabaseCount('episodes',6);
        $this->assertDatabaseCount('episode_sources',0);
        $this->assertSame(0,Episode::published()->count());
    }

    public function test_scan_all_only_queues_configured_feeds_and_processes_one_per_run(): void
    {
        $this->actingAs($this->staff());
        config(['importer.feeds.licensed.url'=>'https://catalog.example.org/feed.json','importer.feeds.licensed.authorized'=>true,
            'importer.feeds.animexin.url'=>'https://catalog.example.org/second.json','importer.feeds.animexin.authorized'=>true]);
        $this->post(route('admin.importer.scan-all'))->assertRedirect();
        $this->post(route('admin.importer.scan-all'))->assertRedirect();
        $this->assertDatabaseCount('import_scan_requests',2);
        $this->mock(FeedTransport::class)->shouldReceive('get')->once()->with('https://catalog.example.org/second.json')->andReturn(json_encode($this->snapshot()));
        $this->artisan('donghua:import-scan')->assertSuccessful();
        $this->assertDatabaseCount('import_scan_requests',1);
        $this->assertDatabaseCount('import_scans',1);
        $this->assertDatabaseHas('import_scans',['provider'=>'animexin','status'=>'success']);
        $this->assertDatabaseCount('animes',0);
    }
}
