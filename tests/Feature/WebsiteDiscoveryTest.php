<?php
namespace Tests\Feature;

use App\Models\{ImportBatch,ImportCatalog,User};
use App\Services\Importer\{DraftImporter,FeedTransport,RobotsPolicy,WebsiteCatalogParser};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class WebsiteDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user=User::factory()->create(); $user->forceFill(['role'=>'admin'])->save();
        return $user;
    }

    // Deliberately synthetic fixtures: these do not certify the external site's current markup.
    private function series(): string
    {
        return <<<'HTML'
<html><body><h1>Example Series</h1>
<a href="/example-series-episode-1-english-subtitles">1 Example Series Episode 1 English subtitles</a>
<a href="/example-series-episode-2-english-subtitles">2 Example Series Episode 2 English subtitles</a>
<a href="/example-series-episode-3-preview">3 Example Series Episode 3 Preview</a>
<a href="/example-series-episode-4">42 Example Series Episode 4</a>
<a href="/example-series-episode-5">5 Example Series Episode 6</a>
<a href="/example-series-episode-7-a">7 Example Series Episode 7</a>
<a href="/example-series-episode-7-b">7 Example Series Episode 7</a>
<a href="https://unrelated.example/example-series-episode-8">8 Example Series Episode 8</a>
<a href="/other-series-episode-9">Other Series Episode 9</a>
<a href="/example-series-episode-10">Example Series Episode 10.5</a>
<a href="/example-series-episode-11">Example Series Episode 11-12</a>
<script>irrelevant</script><iframe src="https://video.example/player"></iframe>
</body></html>
HTML;
    }

    public function test_donghuaworld_is_default_and_accepts_only_exact_series_urls(): void
    {
        config(['importer.websites.donghuaworld.authorized'=>true]);
        $this->actingAs($this->admin());
        $this->get(route('admin.importer.index'))->assertOk()->assertSee('Quick episode discovery')->assertSee('Series URL');
        $this->post(route('admin.importer.website.series'),['slug'=>'https://other.example/anime/example-series'])->assertSessionHasErrors('slug');
        $this->post(route('admin.importer.website.series'),['slug'=>'https://donghuaworld.com/anime/example-series/?redirect=1'])->assertSessionHasErrors('slug');
        $transport=$this->mock(\App\Services\Importer\FeedTransport::class);
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/robots.txt','text/plain')->andReturn("User-agent: *\nDisallow: /wp-admin/");
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/anime/example-series/','text/html')->andReturn($this->series());
        $this->post(route('admin.importer.website.series'),['slug'=>'https://donghuaworld.com/anime/example-series/'])->assertOk()->assertSee('2 conservative number candidates');
    }

    public function test_four_active_sources_and_nested_chinese_episode_paths(): void
    {
        $this->assertSame(['donghuaworld','chineseanimetv','donghua4k','animexin'],array_keys(config('importer.websites')));
        config(['importer.websites.anime4i.authorized'=>true]);
        $this->assertFalse(app(\App\Services\Importer\WebsiteDiscovery::class)->enabled('anime4i'));
        $parser=new WebsiteCatalogParser();
        $html='<h1>Example Series</h1><a href="/watch/example-series-episode-2">EP 2 Example Series Episode 2 SUB</a><a href="/watch/example-series-episode-2.5">EP 2.5 Episode 2.5</a><a href="/watch/example-series-episode-3-preview">Episode 3 Preview</a>';
        $html.='<div hidden><a href="/watch/example-series-episode-8">Episode 8</a></div><a href="/watch/example-series-episode-4-5">Episode 4</a>';
        $this->assertSame([['number'=>2,'path'=>'/watch/example-series-episode-2']],$parser->episodes($html,'chineseanimetv.com','example-series')['episodes']);
    }

    public function test_all_four_configured_websites_have_media_discovery_enabled(): void
    {
        foreach(['donghuaworld','chineseanimetv','donghua4k','animexin'] as $provider) {
            $this->assertTrue(\App\Services\Importer\WebsiteDiscovery::mediaPermitted($provider));
        }
        $this->actingAs($this->admin());
        $this->get(route('admin.importer.index'))->assertOk()->assertSee('Video discovery enabled')->assertDontSee('Video discovery disabled');
    }

    public function test_public_listing_ui_does_not_require_media_authorization(): void
    {
        foreach(['donghuaworld','chineseanimetv','donghua4k','animexin'] as $provider) {
            config(['importer.websites.'.$provider.'.authorized'=>true,'importer.websites.'.$provider.'.media_authorized'=>false]);
            $this->assertTrue(app(\App\Services\Importer\WebsiteDiscovery::class)->enabled($provider));
            $this->assertFalse(\App\Services\Importer\WebsiteDiscovery::mediaPermitted($provider));
        }
        $this->actingAs($this->admin());
        $this->get(route('admin.importer.index'))->assertOk()->assertSee('Ready to browse')->assertDontSee('Permission required');
    }

    public function test_parser_only_returns_unambiguous_factual_candidates(): void
    {
        $parser=new WebsiteCatalogParser();
        $rows=$parser->episodes($this->series(),'donghuaworld.com','example-series');
        $this->assertSame('Example Series',$rows['title']);
        $this->assertSame([1,2],array_column($rows['episodes'],'number'));
        $this->assertSame(1,$rows['conflicts']);
        $catalog=$parser->titles('<html><body><a href="/anime/example-series"><span>Ep 2</span><h2>Example Series</h2><span>Episode 2</span></a><a href="https://other.example/anime/fake">Fake</a><a href="/anime/list-mode/">List mode</a></body></html>','donghuaworld.com');
        $this->assertSame([['slug'=>'example-series','title'=>'Example Series','latest_candidate'=>2]],$catalog);
    }

    public function test_short_cooldown_and_robots_minimum_are_enforced(): void
    {
        config(['importer.cooldown_min'=>5,'importer.cooldown_max'=>10,'importer.websites.donghuaworld.authorized'=>true]);
        $transport=$this->mock(FeedTransport::class);
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/robots.txt','text/plain')->andReturn("User-agent: *\nDisallow: /wp-admin/");
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/anime/example-series/','text/html')->andReturn($this->series());
        $web=app(\App\Services\Importer\WebsiteDiscovery::class);
        $web->series('donghuaworld','example-series');
        $remaining=Cache::get('donghua-web-discovery-donghuaworld')-now()->timestamp;
        $this->assertGreaterThanOrEqual(4,$remaining);
        $this->assertLessThanOrEqual(10,$remaining);
        $this->assertSame(25,RobotsPolicy::minimumDelay("User-agent: *\nCrawl-delay: 24.5\n",'/anime/'));
        $this->expectException(\App\Services\Importer\WebsiteCooldown::class);
        $web->series('donghuaworld','example-series');
    }

    public function test_rate_limit_retry_after_is_shared_by_all_website_jobs(): void
    {
        config(['importer.websites.donghuaworld.authorized'=>true]);
        $transport=$this->mock(FeedTransport::class);
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/robots.txt','text/plain')->andReturn("User-agent: *\nDisallow: /wp-admin/");
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/anime/example-series/','text/html')->andThrow(new \App\Services\Importer\WebsiteHttpException(429,'300'));
        $web=app(\App\Services\Importer\WebsiteDiscovery::class);
        try { $web->series('donghuaworld','example-series'); $this->fail('Expected rate limit.'); }
        catch(\App\Services\Importer\WebsiteHttpException $e) { $this->assertSame(429,$e->status); }
        $this->assertGreaterThanOrEqual(299,Cache::get('donghua-web-discovery-donghuaworld')-now()->timestamp);
        $this->expectException(\App\Services\Importer\WebsiteCooldown::class);
        $web->series('donghuaworld','another-series');
    }

    public function test_robots_policy_is_conservative(): void
    {
        $robots="User-agent: *\nDisallow: /wp-admin/\nDisallow: /anime/private*\nUser-agent: Donghua4All-Catalog\nDisallow: /anime/blocked$\n";
        $this->assertTrue(RobotsPolicy::allows($robots,'/anime/example-series'));
        $this->assertFalse(RobotsPolicy::allows($robots,'/anime/private-title'));
        $this->assertFalse(RobotsPolicy::allows($robots,'/anime/blocked'));
        $this->assertFalse(RobotsPolicy::allows('<html>Access denied</html>','/anime/'));
        $this->assertFalse(RobotsPolicy::allows("User-agent: *\nDisallow: /\nAllow: /anime/",'/anime/'));
        $this->assertFalse(RobotsPolicy::allows("User-agent: *\nCrawl-delay: 120\n",'/anime/'));
    }

    public function test_disabled_website_does_not_contact_network(): void
    {
        config(['importer.websites.donghuaworld.authorized'=>false]);
        $this->actingAs($this->admin());
        $this->mock(FeedTransport::class)->shouldNotReceive('document');
        $this->get(route('admin.importer.website'))->assertOk()->assertSee('Website browsing is disabled');
        $this->post(route('admin.importer.website.series'),['provider'=>'donghuaworld','slug'=>'example-series'])->assertForbidden();
        $this->assertDatabaseCount('import_catalogs',0);
    }

    public function test_permitted_browse_stage_and_monitor_do_not_import_unverified_media(): void
    {
        $this->actingAs($this->admin());
        config(['importer.websites.donghuaworld.authorized'=>true]);
        $transport=$this->mock(FeedTransport::class);
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/robots.txt','text/plain')->andReturn("User-agent: *\nDisallow: /wp-admin/");
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/anime/?page=1&order=update&post_type=anime','text/html')
            ->andReturn('<html><a href="/anime/example-series"><h2>Example Series</h2></a></html>');
        $this->post(route('admin.importer.website.browse'),['provider'=>'donghuaworld','page'=>1])->assertOk()->assertSee('Example Series');
        $this->assertDatabaseHas('import_website_candidates',['provider'=>'donghuaworld','slug'=>'example-series']);
        Cache::forget('donghua-web-discovery-donghuaworld');
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/anime/example-series/','text/html')->andReturn($this->series());
        $response=$this->post(route('admin.importer.website.series'),['provider'=>'donghuaworld','slug'=>'example-series'])->assertOk()->assertSee('2 conservative number candidates');
        $token=$response->viewData('token');
        $this->post(route('admin.importer.website.stage'),['token'=>$token,'season'=>1,'type'=>'series','status'=>'ongoing','episodes'=>[1]])->assertSessionHasErrors('confirmed');
        $this->post(route('admin.importer.website.stage'),['token'=>$token,'season'=>1,'type'=>'series','status'=>'ongoing','confirmed'=>'1','episodes'=>[1]])->assertRedirect()->assertSessionHasNoErrors();
        $catalog=ImportCatalog::firstOrFail();
        $this->assertSame('web:example-series',$catalog->external_key);
        $this->assertSame([1],array_column($catalog->payload['seasons'][0]['episodes'],'number'));
        $this->assertDatabaseCount('animes',0);
        $this->post(route('admin.importer.queue',$catalog),['target'=>'new','digest'=>DraftImporter::digest($catalog),'numbering_confirmed'=>'1','all'=>'1'])->assertRedirect()->assertSessionHasNoErrors();
        $this->artisan('donghua:import-process')->assertSuccessful();
        $this->assertDatabaseCount('episodes',1);
        Cache::forget('donghua-web-discovery-donghuaworld');
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/anime/example-series/','text/html')->andReturn($this->series());
        $this->artisan('donghua:import-web-monitor')->assertSuccessful();
        $this->assertDatabaseHas('import_alerts',['catalog_id'=>$catalog->id,'source_episode'=>2,'kind'=>'website_candidate']);
        $this->assertDatabaseCount('episodes',1);
        $this->assertDatabaseCount('episode_sources',0);
        $this->assertSame('observed',$catalog->fresh()->web_scan_status);
    }

    public function test_robots_denied_never_fetches_catalog_and_reserved_keys_are_rejected(): void
    {
        $this->actingAs($this->admin());
        config(['importer.websites.donghuaworld.authorized'=>true]);
        $this->mock(FeedTransport::class)->shouldReceive('document')->once()->with('https://donghuaworld.com/robots.txt','text/plain')->andReturn("User-agent: *\nDisallow: /");
        $this->post(route('admin.importer.website.series'),['provider'=>'donghuaworld','slug'=>'example-series'])->assertSessionHasErrors('website');
        $snapshot=['animes'=>[['key'=>'web:example-series','title'=>'Example Series','type'=>'series','status'=>'ongoing','seasons'=>[['number'=>1,'episodes'=>[]]]]]];
        $this->post(route('admin.importer.stage'),['provider'=>'donghuaworld','authorized'=>'1','snapshot'=>json_encode($snapshot)])->assertSessionHasErrors('snapshot');
        $this->assertDatabaseCount('import_catalogs',0);
    }

    public function test_root_series_path_candidates(): void
    {
        $parser=new WebsiteCatalogParser();
        $titles=$parser->titles('<html><a href="/example-series/"><h2>Example Series</h2></a><a href="/example-series-episode-1/"><h2>Episode 1</h2></a><a href="/release-date/"><h2>Release date</h2></a></html>','animexin.dev');
        $this->assertSame(['example-series'],array_column($titles,'slug'));
        $rows=$parser->episodes($this->series(),'animexin.dev','example-series');
        $this->assertSame([1,2],array_column($rows['episodes'],'number'));
    }

    public function test_catalog_discovery_job_deduplicates_and_stops_repeated_pages(): void
    {
        $this->actingAs($this->admin());
        config(['importer.websites.donghuaworld.authorized'=>true]);
        $transport=$this->mock(FeedTransport::class);
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/robots.txt','text/plain')->andReturn("User-agent: *\nDisallow: /wp-admin/");
        $html='<html><a href="/anime/example-series"><h2>Example Series</h2></a></html>';
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/anime/?page=1&order=update&post_type=anime','text/html')->andReturn($html);
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/anime/?page=2&order=update&post_type=anime','text/html')->andReturn($html);
        $this->post(route('admin.importer.website.catalog.start'),['provider'=>'donghuaworld','pages'=>5])->assertRedirect();
        $this->artisan('donghua:import-web-catalog')->assertSuccessful();
        $this->assertDatabaseCount('import_website_candidates',1);
        $this->assertDatabaseHas('import_website_crawls',['provider'=>'donghuaworld','status'=>'pending','pages_scanned'=>1]);
        Cache::forget('donghua-web-discovery-donghuaworld');
        $this->artisan('donghua:import-web-catalog')->assertSuccessful();
        $this->assertDatabaseHas('import_website_crawls',['provider'=>'donghuaworld','status'=>'repeated','pages_scanned'=>1]);
        $this->assertDatabaseCount('import_website_candidates',1);
        $this->assertDatabaseCount('animes',0);
        $this->assertDatabaseCount('import_catalogs',0);
        $this->get(route('admin.importer.website.catalog',['provider'=>'donghuaworld']))->assertOk()->assertSee('Example Series');
    }

    public function test_permissioned_media_discovery_stages_only_explicit_supported_embeds(): void
    {
        $this->actingAs($this->admin());
        config(['importer.websites.donghuaworld.authorized'=>true,'importer.websites.donghuaworld.media_authorized'=>false]);
        $transport=$this->mock(FeedTransport::class);
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/robots.txt','text/plain')->andReturn("User-agent: *\nDisallow: /wp-admin/");
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/anime/example-series/','text/html')->andReturn($this->series());
        $response=$this->post(route('admin.importer.website.series'),['provider'=>'donghuaworld','slug'=>'example-series'])->assertOk();
        $this->post(route('admin.importer.website.stage'),[
            'token'=>$response->viewData('token'),'season'=>1,'type'=>'series','status'=>'ongoing','confirmed'=>'1','episodes'=>[1],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $catalog=ImportCatalog::firstOrFail();
        $this->assertSame('/example-series-episode-1-english-subtitles',$catalog->payload['seasons'][0]['episodes'][0]['external_path']);
        $this->post(route('admin.importer.website.media.start',$catalog),['confirmed'=>'1'])->assertSessionHasErrors('media');
        $this->assertDatabaseCount('import_website_media_scans',0);
        config(['importer.websites.donghuaworld.media_authorized'=>true]);
        $html='<html><h1>Example Series Episode 1</h1><main><iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe><div id="video-sources"><a href="https://www.dailymotion.com/video/xfixture">Official backup</a><a href="https://video.example/player">Unsupported</a></div><iframe src="https://www.youtube-nocookie.com/embed/abcdefghijk"></iframe><div hidden><iframe src="https://rumble.com/embed/vhidden/"></iframe></div><script>const hidden="https://rumble.com/embed/vscript/";</script><a href="https://rumble.com/embed/vunrelated/">Unrelated link</a></main></html>';
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/example-series-episode-1-english-subtitles','text/html')->andReturn($html);
        $this->post(route('admin.importer.website.media.start',$catalog),['confirmed'=>'1'])->assertRedirect()->assertSessionHasNoErrors();
        Cache::forget('donghua-web-discovery-donghuaworld');
        $this->artisan('donghua:import-web-media')->assertSuccessful();
        $this->assertDatabaseHas('import_website_media_scans',['catalog_id'=>$catalog->id,'status'=>'completed','processed'=>1,'found'=>1,'added'=>2]);
        $this->assertDatabaseCount('episode_sources',0);
        $catalog->refresh();
        $sources=$catalog->payload['seasons'][0]['episodes'][0]['sources'];
        $this->assertSame(['https://www.youtube-nocookie.com/embed/abcdefghijk','https://www.dailymotion.com/embed/video/xfixture'],array_column($sources,'url'));
        $this->assertSame(['other','other'],array_column($sources,'language'));
        $this->get(route('admin.importer.website.media',$catalog))->assertOk()->assertSee('New candidate links');
        config(['importer.websites.donghuaworld.media_authorized'=>false]);
        $data=['target'=>'new','digest'=>DraftImporter::digest($catalog),'numbering_confirmed'=>'1','all'=>'1','authorize_sources'=>'1'];
        $this->post(route('admin.importer.queue',$catalog),$data)->assertSessionHasErrors('authorize_sources');
        $this->assertDatabaseCount('animes',0);
        config(['importer.websites.donghuaworld.media_authorized'=>true]);
        $this->post(route('admin.importer.queue',$catalog),$data)->assertRedirect()->assertSessionHasNoErrors();
        $this->artisan('donghua:import-process')->assertSuccessful();
        $this->assertDatabaseCount('episodes',1);
        $this->assertDatabaseCount('episode_sources',2);
        $this->assertSame(0,\App\Models\Episode::published()->count());
    }

    public function test_integrated_review_scans_only_selected_authorized_episodes(): void
    {
        $this->actingAs($this->admin());
        config(['importer.websites.donghuaworld.authorized'=>true,'importer.websites.donghuaworld.media_authorized'=>true]);
        $transport=$this->mock(FeedTransport::class);
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/robots.txt','text/plain')->andReturn("User-agent: *\nDisallow: /wp-admin/");
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/anime/example-series/','text/html')->andReturn($this->series());
        $response=$this->post(route('admin.importer.website.series'),['provider'=>'donghuaworld','slug'=>'example-series'])->assertOk()->assertSee('Find video sources & review',false);
        $data=['token'=>$response->viewData('token'),'season'=>1,'type'=>'series','status'=>'ongoing','confirmed'=>'1','episodes'=>[2],'action'=>'media'];
        $this->post(route('admin.importer.website.stage'),$data)->assertSessionHasErrors('media');
        $this->assertDatabaseCount('import_catalogs',0);
        $this->post(route('admin.importer.website.stage'),$data+['media_confirmed'=>'1'])->assertRedirect()->assertSessionHasNoErrors();
        $catalog=ImportCatalog::firstOrFail();
        $this->assertDatabaseHas('import_website_media_scans',['catalog_id'=>$catalog->id,'status'=>'pending','total'=>1]);
        $this->get(route('admin.importer.review',$catalog))->assertOk()->assertSee('Video servers')->assertSee('0 video sources')->assertDontSee('Queue draft import');
        $this->getJson(route('admin.importer.website.media.status',$catalog))->assertOk()->assertJsonPath('status','pending')->assertJsonPath('total',1);
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/example-series-episode-2-english-subtitles','text/html')->andReturn('<h1>Example Series Episode 2</h1><iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe><iframe src="https://rumble.com/embed/vfixture/"></iframe>');
        Cache::forget('donghua-web-discovery-donghuaworld');
        $this->artisan('donghua:import-web-media')->assertSuccessful();
        $this->getJson(route('admin.importer.website.media.status',$catalog))->assertOk()->assertJsonPath('status','completed')->assertJsonPath('counts.1:2',2);
        $this->get(route('admin.importer.review',$catalog))->assertOk()->assertSee('2 video sources')->assertSee('Queue draft import');
        $this->assertDatabaseCount('episode_sources',0);
    }

    public function test_media_parser_rejects_wrong_episode_identity(): void
    {
        $this->expectException(\RuntimeException::class);
        (new \App\Services\Importer\MediaCandidateParser())->parse('<html><h1>Example Series Episode 2</h1><iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe></html>',1);
    }

    public function test_robots_refusal_reports_exact_resource_and_explicit_challenge(): void
    {
        $this->actingAs($this->admin());
        config(['importer.websites.donghuaworld.authorized'=>true]);
        $transport=$this->mock(FeedTransport::class);
        $transport->shouldReceive('document')->once()->with('https://donghuaworld.com/robots.txt','text/plain')->andThrow(new \App\Services\Importer\WebsiteHttpException(403,null,true));
        $this->post(route('admin.importer.website.series'),['provider'=>'donghuaworld','slug'=>'example-series'])->assertRedirect();
        $info=app(\App\Services\Importer\InteractiveDiscovery::class)->cooldownInfo('donghuaworld');
        $this->assertSame('donghuaworld.com/robots.txt',$info['resource']);
        $this->assertTrue($info['challenge']);
        $this->assertStringContainsString('HTTP 403',$info['message']);
        $this->assertGreaterThanOrEqual(3599,$info['remaining']);
    }

    public function test_extended_backoff_finishes_pending_request_and_preserves_cached_results(): void
    {
        $this->actingAs($this->admin());
        config(['importer.websites.animexin.authorized'=>true]);
        $transport=$this->mock(FeedTransport::class);
        $transport->shouldReceive('document')->once()->with('https://animexin.dev/robots.txt','text/plain')->andReturn("User-agent: *\nDisallow: /wp-admin/");
        $transport->shouldReceive('document')->once()->with('https://animexin.dev/example-series/','text/html')->andReturn($this->series());
        $params=['provider'=>'animexin','slug'=>'example-series'];
        $this->post(route('admin.importer.website.series'),$params)->assertOk();
        $this->travel(301)->seconds();
        $other=['provider'=>'animexin','slug'=>'another-series'];
        $transport->shouldReceive('document')->once()->with('https://animexin.dev/another-series/','text/html')->andThrow(new \App\Services\Importer\WebsiteHttpException(403));
        $this->post(route('admin.importer.website.series'),$other)->assertRedirect();
        $this->post(route('admin.importer.website.series'),$other)->assertRedirect()->assertSessionHasErrors('website');
        $this->post(route('admin.importer.website.series'),$params)->assertOk()->assertSee('Cached fallback')->assertSee('HTTP 403')->assertSee('2 conservative number candidates');
        $interactive=app(\App\Services\Importer\InteractiveDiscovery::class);
        $this->assertFalse($interactive->cooldownInfo('donghuaworld')['blocked']);
        $job=$interactive->request(auth()->id(),'animexin','series','another-series');
        $this->getJson(route('admin.importer.website.request-status',['provider'=>'animexin','request'=>$job->request_key]))->assertOk()->assertJsonPath('status','failed')->assertJsonPath('reason.status',403)->assertJsonPath('reason.resource','animexin.dev/another-series/')->assertJsonPath('reason.challenge',false);
        $this->assertDatabaseHas('import_website_requests',['id'=>$job->id,'status'=>'failed']);
    }

    public function test_direct_chineseanimetv_series_replaces_catalog_request(): void
    {
        $admin=$this->admin();$this->actingAs($admin);
        config(['importer.websites.chineseanimetv.authorized'=>true]);
        $interactive=app(\App\Services\Importer\InteractiveDiscovery::class);
        $job=$interactive->request($admin->id,'chineseanimetv','browse','1');
        app(\App\Services\Importer\WebsiteCatalogCrawler::class)->start('chineseanimetv',1,$admin->id);
        $transport=$this->mock(FeedTransport::class);
        $transport->shouldReceive('document')->once()->with('https://chineseanimetv.com/robots.txt','text/plain')->andReturn("User-agent: *\nDisallow: /admin/");
        $transport->shouldReceive('document')->once()->with('https://chineseanimetv.com/anime/renegade-immortal','text/html')->andReturn('<h1>Renegade Immortal</h1><a href="/watch/renegade-immortal-episode-171">Episode 171</a>');
        $this->post(route('admin.importer.website.series'),['slug'=>'https://chineseanimetv.com/anime/renegade-immortal'])->assertOk()->assertSee('Episode 171')->assertDontSee('Catalog candidates');
        $this->assertDatabaseHas('import_website_requests',['id'=>$job->id,'status'=>'cancelled']);
        $this->assertDatabaseHas('import_website_crawls',['provider'=>'chineseanimetv','status'=>'cancelled']);
    }

    public function test_cooldown_queues_inspection_preserves_catalog_and_reuses_cached_results(): void
    {
        $this->actingAs($this->admin());
        config(['importer.websites.animexin.authorized'=>true]);
        $transport=$this->mock(FeedTransport::class);
        $transport->shouldReceive('document')->once()->with('https://animexin.dev/robots.txt','text/plain')->andReturn("User-agent: *\nDisallow: /wp-admin/");
        $transport->shouldReceive('document')->once()->with('https://animexin.dev/anime/?page=1&order=update','text/html')
            ->andReturn('<html><a href="/anime/example-series/"><h2>Example Series</h2></a></html>');
        $this->post(route('admin.importer.website.browse'),['provider'=>'animexin','page'=>1])->assertOk()->assertSee('Example Series');
        $this->post(route('admin.importer.website.browse'),['provider'=>'animexin','page'=>1])->assertOk()->assertSee('Example Series');
        $request=['provider'=>'animexin','slug'=>'example-series'];
        $redirect=$this->post(route('admin.importer.website.series'),$request)->assertRedirect();
        $this->post(route('admin.importer.website.series'),$request)->assertRedirect($redirect->headers->get('Location'));
        $this->assertDatabaseCount('import_website_requests',1);
        $this->assertDatabaseHas('import_website_requests',['provider'=>'animexin','status'=>'pending','target'=>'example-series']);
        $this->get($redirect->headers->get('Location'))->assertOk()->assertSee('Request queued')->assertDontSee('Catalog candidates');
        $job=\Illuminate\Support\Facades\DB::table('import_website_requests')->first();
        $status=route('admin.importer.website.request-status',['provider'=>'animexin','request'=>$job->request_key]);
        $this->getJson($status)->assertOk()->assertJsonPath('status','pending');
        $this->artisan('donghua:import-web-request')->assertSuccessful();
        $this->assertDatabaseHas('import_website_requests',['id'=>$job->id,'status'=>'pending']);
        $transport->shouldReceive('document')->once()->with('https://animexin.dev/example-series/','text/html')->andReturn($this->series());
        $this->travel(61)->seconds();
        $this->artisan('donghua:import-web-request')->assertSuccessful();
        $this->getJson($status)->assertOk()->assertJsonPath('status','completed');
        $this->get($redirect->headers->get('Location'))->assertOk()->assertSee('Request completed')->assertSee('2 conservative number candidates')->assertDontSee('Catalog candidates');
        $this->post(route('admin.importer.website.series'),$request)->assertOk()->assertSee('2 conservative number candidates');
        $this->assertDatabaseCount('import_catalogs',0);
    }

    public function test_queued_discovery_is_private_cancelable_and_respects_permission_revocation(): void
    {
        $admin=$this->admin();$this->actingAs($admin);
        config(['importer.websites.animexin.authorized'=>true]);
        $this->mock(FeedTransport::class)->shouldNotReceive('document');
        Cache::put('donghua-web-discovery-animexin',now()->timestamp+60,60);
        $request=['provider'=>'animexin','slug'=>'example-series'];
        $this->post(route('admin.importer.website.series'),$request)->assertRedirect();
        $job=\Illuminate\Support\Facades\DB::table('import_website_requests')->first();
        $params=['provider'=>'animexin','request'=>$job->request_key];
        $this->actingAs($this->admin())->getJson(route('admin.importer.website.request-status',$params))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.importer.website.request-cancel'),$params)->assertRedirect();
        $this->assertDatabaseHas('import_website_requests',['id'=>$job->id,'status'=>'cancelled']);
        $this->post(route('admin.importer.website.series'),$request)->assertRedirect();
        config(['importer.websites.animexin.authorized'=>false]);
        $this->artisan('donghua:import-web-request')->assertSuccessful();
        $this->assertDatabaseHas('import_website_requests',['id'=>$job->id,'status'=>'failed']);
        $this->assertDatabaseCount('import_catalogs',0);
    }
}
