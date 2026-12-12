<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\Importer\FeedTransport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AnimeAutofillTest extends TestCase
{
    use RefreshDatabase;
    public function test_autofill_returns_facts_and_downloads_poster_only_after_confirmation(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');\Illuminate\Support\Facades\Storage::fake('public');
        $user=User::factory()->create();$user->forceFill(['role'=>'editor'])->save();
        $this->actingAs($user);
        $this->get(route('admin.anime.create'))->assertOk()->assertSee('Fetch Details')->assertSee('Anime series URLs (one per line, up to four)');
        $transport=$this->mock(FeedTransport::class);
        $transport->shouldReceive('document')->once()->with('https://chineseanimetv.com/robots.txt','text/plain')->andReturn("User-agent: *\nDisallow: /admin/");
        $transport->shouldReceive('document')->once()->with('https://chineseanimetv.com/anime/example','text/html')->andReturn('<meta property="og:image" content="https://chineseanimetv.com/images/poster.png"><h1>Example Series</h1><p>Release year: 2025</p><p>Genres: Action, Fantasy</p><p>Status: Ongoing</p><p>Original plot text not licensed.</p>');
        $r=$this->postJson(route('admin.anime.autofill'),['url'=>'https://chineseanimetv.com/anime/example'])->assertOk()->assertJsonPath('fields.title','Example Series')->assertJsonPath('fields.release_year',2025)->assertJsonPath('fields.genres','Action, Fantasy')->assertDontSee('Original plot text');
        $token=$r->json('poster_token');$this->assertNotNull($token);
        $this->postJson(route('admin.anime.autofill.poster'),['token'=>$token])->assertUnprocessable();
        Cache::forget('donghua-web-discovery-chineseanimetv');
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jP1sAAAAASUVORK5CYII=');
        $transport->shouldReceive('image')->once()->with('https://chineseanimetv.com/images/poster.png')->andReturn($png);
        $this->postJson(route('admin.anime.autofill.poster'),['token'=>$token,'image_authorized'=>true])->assertOk()->assertHeader('Content-Type','image/png');
        $this->assertDatabaseCount('animes',0);
        $data=['title'=>'Example Series','type'=>'series','status'=>'ongoing','description'=>'Original factual description.','is_published'=>1,'poster_token'=>$token,'poster_reuse_confirmed'=>1];
        $other=User::factory()->create();$other->forceFill(['role'=>'editor'])->save();
        $this->actingAs($other)->post(route('admin.anime.store'),$data)->assertSessionHasErrors('poster_token');
        $this->actingAs($user)->post(route('admin.anime.store'),$data)->assertSessionHasNoErrors()->assertRedirect();
        $anime=\App\Models\Anime::firstOrFail();
        $this->assertTrue($anime->is_published);
        $this->assertSame($png,\Illuminate\Support\Facades\Storage::disk('public')->get(substr($anime->poster_url,9)));
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing('prepared-posters/'.$user->id.'-'.$token.'.bin');
    }
    public function test_explicit_source_fetch_does_not_substitute_saved_matches(): void
    {
        $user=User::factory()->create();$user->forceFill(['role'=>'editor'])->save();
        $this->actingAs($user);
        \Illuminate\Support\Facades\DB::table('import_website_candidates')->insert(['provider'=>'donghuaworld','slug'=>'example','title'=>'Example Series','seen_at'=>now()]);
        $transport=$this->mock(FeedTransport::class);
        $transport->shouldReceive('document')->once()->with('https://chineseanimetv.com/robots.txt','text/plain')->andReturn("User-agent: *\nDisallow: /admin/");
        $transport->shouldReceive('document')->once()->with('https://chineseanimetv.com/anime/example','text/html')->andReturn('<h1>Example Series</h1><p>Studio: Example Studio</p>');
        $this->postJson(route('admin.anime.autofill'),['url'=>'https://chineseanimetv.com/anime/example','explicit'=>true])->assertOk()->assertJsonPath('fields.studio','Example Studio')->assertJsonCount(0,'matches');
    }

    public function test_grouped_wordpress_metadata_genres_and_scope_are_extracted(): void
    {
        $parser=new \App\Services\Importer\AnimeDetailsParser();
        $html='<h1>Example Season 2 [Alternate]</h1><div class="alter">Example 2, 大主宰 第二季</div><div class="spe"><span><b>Status:</b> Ongoing</span> <span><b>Studio:</b> <a>Motion Magic</a></span> <span><b>Released:</b> Jan 9, 2026</span> <span><b>Duration:</b> 22 min. per ep.</span> <span><b>Country:</b> China</span> <span><b>Type:</b> ONA</span> <span><b>Episodes:</b> 52</span> <span><b>Producers:</b> iQIYI</span> <span><b>Released on:</b> June 12, 2026</span></div><div class="genxed"><a>Action</a><a>Adventure</a><a>Fantasy</a><a>Romance</a></div><h2>Synopsis Example</h2><p>A novel adaptation following Mu Chen, involving cultivation and martial arts.</p><meta property="og:image" content="https://i2.wp.com/donghua4k.net/wp-content/uploads/example.jpg?resize=247%2C350">';
        $result=$parser->parse($html,'donghua4k.net');$f=$result['fields'];
        $this->assertSame('season',$f['scope']);$this->assertSame(2,$f['season_number']);
        $this->assertSame('2026-01-09',$f['release_date']);$this->assertSame(2026,$f['release_year']);
        $this->assertSame('Motion Magic',$f['studio']);$this->assertSame('iQIYI',$f['network']);
        $this->assertSame(22,$f['duration_minutes']);$this->assertSame(52,$f['episode_count']);
        $this->assertSame('Action, Adventure, Fantasy, Romance',$f['genres']);
        $this->assertSame('大主宰 第二季',$f['original_title']);
        $this->assertSame('Mu Chen',$f['protagonist']);
        $this->assertStringContainsString('cultivation',$f['description']);
        $this->assertStringStartsWith('https://i2.wp.com/donghua4k.net/',$result['poster_path']);
    }

    public function test_definition_list_and_upload_date_are_not_mistaken_for_release_date(): void
    {
        $parser=new \App\Services\Importer\AnimeDetailsParser();
        $html='<main><h1>Example 3D</h1><p>大主宰</p><dl><dt>Status</dt><dd>Ongoing</dd><dt>Country</dt><dd>China</dd><dt>Episodes</dt><dd>48</dd><dt>Added on</dt><dd>Jun 13, 2026</dd></dl><div class="genres"><a>Action</a><a>Fantasy</a></div></main>';
        $f=$parser->parse($html,'chineseanimetv.com')['fields'];
        $this->assertSame('series',$f['scope']);$this->assertArrayNotHasKey('release_year',$f);
        $this->assertSame('China',$f['country']);$this->assertSame(48,$f['episode_count']);
        $this->assertSame('大主宰',$f['original_title']);$this->assertSame('Action, Fantasy',$f['genres']);
    }

    public function test_extra_metadata_persists_with_anime(): void
    {
        $user=User::factory()->create();$user->forceFill(['role'=>'editor'])->save();
        $this->actingAs($user);
        $this->post(route('admin.anime.store'),['title'=>'Example','type'=>'series','status'=>'ongoing','catalog_details'=>['scope'=>'season','season_number'=>2,'release_date'=>'2026-01-09','episode_count'=>52,'network'=>'iQIYI']])->assertRedirect()->assertSessionHasNoErrors();
        $anime=\App\Models\Anime::firstOrFail();
        $this->assertSame('2026-01-09',$anime->catalog_details['release_date']);
        $this->get(route('admin.anime.show',$anime))->assertOk()->assertSee('iQIYI');
    }

    public function test_unlisted_url_is_not_fetched(): void
    {
        $user=User::factory()->create();$user->forceFill(['role'=>'editor'])->save();
        $this->actingAs($user);
        $this->mock(FeedTransport::class)->shouldNotReceive('document');
        $this->postJson(route('admin.anime.autofill'),['url'=>'https://example.com/anime/example'])->assertUnprocessable();
    }
}
