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

    public function test_unlisted_url_is_not_fetched(): void
    {
        $user=User::factory()->create();$user->forceFill(['role'=>'editor'])->save();
        $this->actingAs($user);
        $this->mock(FeedTransport::class)->shouldNotReceive('document');
        $this->postJson(route('admin.anime.autofill'),['url'=>'https://example.com/anime/example'])->assertUnprocessable();
    }
}
