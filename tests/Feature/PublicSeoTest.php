<?php
namespace Tests\Feature;

use App\Models\{Anime,Article,Genre,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSeoTest extends TestCase
{
    use RefreshDatabase;

    private function catalog(): array
    {
        $anime=Anime::create(['title'=>'Example Donghua','slug'=>'example-donghua','description'=>'Original series synopsis.','poster_url'=>'https://example.com/poster.webp','is_published'=>true]);
        $genre=Genre::create(['name'=>'Cultivation','slug'=>'cultivation']);$anime->genres()->attach($genre);
        $season=$anime->seasons()->create(['number'=>1,'title'=>'Example First Season','description'=>'Original season synopsis.','banner_url'=>'https://example.com/banner.webp','is_published'=>true,'is_featured'=>true,'featured_order'=>1]);
        $episode=$season->episodes()->create(['number'=>7,'description'=>'Original episode recap.','thumbnail_url'=>'https://example.com/episode.webp','is_published'=>true,'published_at'=>now()->subDay()]);
        $episode->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/xabc123','rights_confirmed'=>true,'uploaded_on'=>'2025-01-01']);
        $draft=$season->episodes()->create(['number'=>8,'is_published'=>true,'published_at'=>now()->addDay()]);
        $draft->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/xabc124','rights_confirmed'=>true]);
        return [$anime,$season,$episode,$draft];
    }

    public function test_server_rendered_home_and_episode_pages(): void
    {
        config(['app.url'=>'https://example.test']);
        [$anime,$season,$episode]=$this->catalog();
        $this->get('/')->assertOk()->assertSee('Example First Season')->assertSee('Example Donghua')->assertSee('/watch/example-donghua-episode-7',false)->assertDontSee('#series/',false);
        $this->get('/anime/example-donghua')->assertOk()->assertSee('Original series synopsis.')->assertSee('TVSeries',false);
        $this->get('/anime/example-donghua/season-1')->assertOk()->assertSee('Episode 7')->assertDontSee('Episode 8');
        $this->get('/watch/example-donghua-episode-7')->assertOk()
            ->assertSee('Original episode recap.')->assertSee('https://www.dailymotion.com/embed/video/xabc123',false)
            ->assertSee('VideoObject',false)->assertSee('BreadcrumbList',false)
            ->assertSee('href="https://example.test/watch/example-donghua-episode-7"',false)
            ->assertHeader('X-Robots-Tag','noindex, follow');
        $this->get('/anime/example-donghua/season-1/episode-7')->assertRedirect('https://example.test/watch/example-donghua-episode-7')->assertStatus(301);
        $this->get('/watch/example-donghua-episode-8')->assertNotFound();
        $this->get('/anime/example-donghua/season-01')->assertNotFound();
        $this->get('/anime/not-found')->assertNotFound();
        $this->get('/genre/cultivation')->assertOk()->assertSee('Example Donghua');
        $this->getJson('/api/v1/episodes/'.$episode->id)->assertOk()->assertJsonPath('data.web_url','https://example.test/watch/example-donghua-episode-7');
        $anime->update(['is_published'=>false]);
        $this->get('/watch/example-donghua-episode-7')->assertNotFound();
    }

    public function test_home_cards_open_latest_published_watch_page_and_watch_layout_is_ordered(): void
    {
        [$anime,$season,$episode]=$this->catalog();
        $old=$season->episodes()->create(['number'=>1,'is_published'=>true,'published_at'=>now()->subDays(2)]);
        $old->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/xold123','rights_confirmed'=>true]);
        $this->get('/')->assertOk()->assertSee('home-watch-card',false)->assertSee('Watch latest episode')->assertSee('/watch/example-donghua-episode-7',false)->assertSee('grid-template-columns:repeat(5,minmax(0,1fr))',false);
        $this->get('/watch/example-donghua-episode-7')->assertOk()->assertSeeInOrder(['id="video-player"','id="watch-fullscreen"','id="watch-options"','id="watch-episodes"','data-episode-number="7"','data-episode-number="1"','watch-series-panel'],false)->assertDontSee('data-episode-number="8"',false)->assertSee('class="watch-layout"',false)->assertSee('Watch Options')->assertDontSee('class="rank rank-unranked"',false);
    }

    public function test_indexing_and_sitemaps_fail_closed(): void
    {
        $this->catalog();
        config(['app.url'=>'https://test.hostingersite.com','seo.public_host'=>'test.hostingersite.com','seo.indexing_enabled'=>true]);
        $this->get('https://test.hostingersite.com/')->assertOk()->assertHeader('X-Robots-Tag','noindex, follow');
        $this->get('https://test.hostingersite.com/sitemap.xml')->assertNotFound();

        config(['app.url'=>'https://example.test','seo.public_host'=>'example.test','seo.indexing_enabled'=>true]);
        $this->get('https://example.test/')->assertOk()->assertHeaderMissing('X-Robots-Tag')->assertSee('index, follow, max-image-preview:large');
        $this->get('https://example.test/donghua?q=Example')->assertOk()->assertHeader('X-Robots-Tag','noindex, follow');
        $this->get('https://example.test/donghua?page=1')->assertOk()->assertHeader('X-Robots-Tag','noindex, follow');
        $this->get('https://example.test/donghua?page=99')->assertNotFound();
        $this->get('https://example.test/donghua?page=bad')->assertNotFound();
        $this->get('https://example.test/bookmarks')->assertOk()->assertHeader('X-Robots-Tag','noindex, follow');
        $this->get('https://example.test/sitemap.xml')->assertOk()->assertSee('sitemapindex',false)->assertSee('https://example.test/sitemaps/episodes-1.xml',false);
        $this->get('https://example.test/sitemaps/episodes-1.xml')->assertOk()->assertSee('/watch/example-donghua-episode-7',false)->assertDontSee('/episode-8',false);
        config(['seo.indexing_enabled'=>false]);
        $this->get('https://example.test/')->assertHeader('X-Robots-Tag','noindex, follow');
    }

    public function test_original_editorial_content_is_linked_and_escaped(): void
    {
        [$anime]=$this->catalog();
        $editor=User::factory()->create();$editor->forceFill(['role'=>'editor'])->save();
        $this->actingAs($editor)->get('/admin/content/create?anime_id='.$anime->id)->assertOk();
        $this->post('/admin/content',[
            'anime_id'=>$anime->id,'kind'=>'characters','title'=>'Character Guide','summary'=>'An original character guide.',
            'body'=>"Original profile.\n\n<script>alert(1)</script>",'is_published'=>1,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $article=Article::firstOrFail();
        $path='/anime/example-donghua/characters/character-guide';
        $this->get('/anime/example-donghua')->assertOk()->assertSee($path,false);
        $this->get('/anime/example-donghua/characters')->assertOk()->assertSee('Character Guide');
        $this->get($path)->assertOk()->assertSee('Original profile.')->assertDontSee('<script>alert(1)</script>',false);
        $this->getJson('/api/v1/articles/'.$article->id)->assertOk()->assertJsonPath('data.title','Character Guide');
        $article->update(['is_published'=>false]);
        $this->get($path)->assertNotFound();
        $this->get('/anime/example-donghua/characters')->assertNotFound();
        $this->getJson('/api/v1/articles/'.$article->id)->assertNotFound();
    }

    public function test_episode_reuses_current_anime_and_season_metadata(): void
    {
        [$anime,$season,$episode]=$this->catalog();
        $anime->update(['original_title'=>'示例动画','aliases'=>'Example Alternative','release_year'=>2025,'catalog_details'=>['scope'=>'series','network'=>'Example Network','format'=>'3D','country'=>'China']]);
        $episode->update(['description'=>null]);
        $url='/watch/example-donghua-episode-7';
        $this->get($url)->assertOk()->assertSee('Original season synopsis.')->assertSee('Example Network')->assertSee('示例动画')->assertSee('Example Alternative')->assertSee('Cultivation')->assertSee('Published')->assertSee('https://example.com/poster.webp',false);
        $anime->update(['aliases'=>'Updated alternative','catalog_details'=>['scope'=>'series','network'=>'Updated Network']]);
        $season->update(['description'=>null]);
        $this->get($url)->assertOk()->assertSee('Original series synopsis.')->assertSee('Updated Network')->assertSee('Updated alternative')->assertDontSee('Example Network');
    }

    public function test_watch_series_card_reuses_metadata_without_duplicate_synopsis_or_aliases(): void
    {
        [$anime,$season,$episode]=$this->catalog();
        $anime->update(['original_title'=>'Native Title','aliases'=>'Native Title, Example Donghua, Another Name, Another Name']);
        $episode->update(['description'=>$season->description,'title'=>$anime->title]);
        $response=$this->get('/watch/example-donghua-episode-7')->assertOk()->assertSee('id="watch-series-name"',false)->assertSee('Another Name')->assertSee('1 available')->assertSee('Not rated yet')->assertSee('data-bookmark="example-donghua"',false)->assertDontSee('About Example Donghua');
        $html=$response->getContent();
        $this->assertSame(1,substr_count($html,'<p class="copy">Original season synopsis.</p>'));
        $this->assertSame(1,substr_count($html,'<p class="watch-aliases">Another Name</p>'));
    }

    public function test_video_schema_requires_verified_metadata(): void
    {
        [,$season,$episode]=$this->catalog();
        $episode->sources()->update(['uploaded_on'=>null]);
        $this->get('/watch/example-donghua-episode-7')->assertOk()->assertDontSee('VideoObject',false);
    }
}
