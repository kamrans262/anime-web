<?php

namespace Tests\Feature;

use App\Models\{Anime,Season,Episode,User,Genre};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private function editor(): User
    {
        $user=User::factory()->create();
        $user->forceFill(['role'=>'editor'])->save();
        return $user;
    }

    private function catalog(): array
    {
        $anime=Anime::create(['title'=>'Example Donghua','slug'=>'example-donghua','description'=>'Original example synopsis','poster_url'=>'https://example.com/poster.webp','is_published'=>true]);
        $season=$anime->seasons()->create(['number'=>1,'title'=>'Example Season','description'=>'Season synopsis','banner_url'=>'https://example.com/banner.webp','is_published'=>true,'is_featured'=>true,'featured_order'=>2]);
        $episode=$season->episodes()->create(['number'=>1,'is_published'=>true,'published_at'=>now()->subMinute()]);
        $episode->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/x123abc','rights_confirmed'=>true,'language'=>'en']);
        return [$anime,$season,$episode];
    }

    public function test_public_player_exposes_all_distinct_authorized_servers(): void
    {
        [$anime,$season,$episode]=$this->catalog();
        for($i=1;$i<=7;$i++) $episode->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/xtest'.$i,'rights_confirmed'=>true,'language'=>'en','position'=>$i]);
        $episode->sources()->create(['provider'=>'dailymotion','source_url'=>'https://geo.dailymotion.com/player/test.html?video=xtest1','rights_confirmed'=>true,'position'=>8]);
        $episode->sources()->create(['provider'=>'rumble','source_url'=>'https://rumble.com/embed/vhidden/','rights_confirmed'=>false,'position'=>9]);
        $this->getJson('/api/v1/episodes/'.$episode->id.'/sources')->assertOk()->assertJsonCount(8,'data');
        $this->get('/watch/'.$anime->slug.'-episode-1')->assertOk()->assertSee('Server 8')->assertSee('Try next server')->assertDontSee('Server 9');
        $first=$episode->sources()->firstOrFail();
        $this->actingAs($this->editor());
        $rows=$episode->sources()->where('rights_confirmed',true)->get()->take(8)->map(fn($source)=>['url'=>$source->source_url,'rights'=>1,'language'=>'en'])->all();
        $this->put(route('admin.episode.update',[$anime,$season,$episode]),['number'=>1,'is_published'=>1,'sources'=>$rows])->assertSessionHasNoErrors();
        $this->assertSame($first->id,$episode->sources()->firstOrFail()->id);
        $this->assertCount(8,$episode->sources);
    }

    public function test_anime_poster_has_descriptive_local_filename_and_editable_alt(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAs($this->editor());
        $this->get('/admin/anime/create')->assertOk()->assertSee('Select a poster')->assertSee('Poster alt text (SEO)');
        $file=\Illuminate\Http\UploadedFile::fake()->image('downloaded.png',400,600);
        $data=['title'=>'Example Donghua','description'=>'Original description.','type'=>'series','status'=>'ongoing','release_year'=>2025,'is_published'=>1,'catalog_details'=>['poster_alt'=>'Example Donghua illustrated character poster']];
        $this->post('/admin/anime',$data+['poster_url_file'=>$file])->assertSessionHasNoErrors()->assertRedirect();
        $anime=Anime::firstOrFail();
        $this->assertMatchesRegularExpression('~^/storage/catalog/example-donghua-2025-poster-[a-z0-9]{16}\.png$~',$anime->poster_url);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists(substr($anime->poster_url,9));
        $this->put(route('admin.anime.update',$anime),$data+['poster_url'=>$anime->poster_url])->assertSessionHasNoErrors();
        $this->get('/anime/'.$anime->slug)->assertOk()->assertSee('alt="Example Donghua illustrated character poster"',false)->assertSee('property="og:image:alt" content="Example Donghua illustrated character poster"',false)->assertSee('name="twitter:image:alt"',false);
    }

    public function test_real_webp_bytes_are_accepted_and_non_images_are_rejected(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAs($this->editor());
        $data=['title'=>'WebP Series','type'=>'series','status'=>'ongoing'];
        // A valid 1x1 WebP fixture; deliberately use a generic filename and MIME.
        $bytes=base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEADsD+JaQAA3AAAAAA');
        $file=\Illuminate\Http\UploadedFile::fake()->createWithContent('poster.bin',$bytes);
        $this->post('/admin/anime',$data+['poster_url_file'=>$file])->assertSessionHasNoErrors()->assertRedirect();
        $anime=Anime::firstOrFail();
        $this->assertStringEndsWith('.webp',$anime->poster_url);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists(substr($anime->poster_url,9));
        $bad=\Illuminate\Http\UploadedFile::fake()->createWithContent('bad.webp','<html>Not an image</html>');
        $this->post('/admin/anime',$data+['poster_url_file'=>$bad])->assertSessionHasErrors('poster_url_file');
        $this->assertDatabaseCount('animes',1);
    }

    public function test_bulk_episode_publication_preserves_sources_and_skips_unready_episodes(): void
    {
        [$anime,$season,$existing]=$this->catalog();
        $draft=$season->episodes()->create(['number'=>2,'title'=>'Keep title']);
        $source=$draft->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/xbulk2','rights_confirmed'=>true]);
        $missing=$season->episodes()->create(['number'=>3]);
        $scheduled=$season->episodes()->create(['number'=>4,'published_at'=>now()->addDay()]);
        $scheduled->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/xbulk4','rights_confirmed'=>true]);
        $date=$scheduled->published_at->toISOString();
        $this->actingAs($this->editor());
        $this->get(route('admin.episodes.index'))->assertOk()->assertSee('Select all on this page')->assertSee('Publish selected');
        $this->get(route('admin.season.show',[$anime,$season]))->assertOk()->assertSee('Publish selected');
        $this->post(route('admin.episodes.bulk'),['action'=>'publish','episodes'=>[$draft->id,$missing->id,$existing->id,$scheduled->id]])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertTrue($draft->fresh()->is_published);
        $this->assertNotNull($draft->fresh()->published_at);
        $this->assertSame('Keep title',$draft->fresh()->title);
        $this->assertSame($source->id,$draft->sources()->firstOrFail()->id);
        $this->assertFalse($missing->fresh()->is_published);
        $this->assertSame($date,$scheduled->fresh()->published_at->toISOString());
        $this->assertTrue($scheduled->fresh()->is_published);
        $this->post(route('admin.episodes.bulk'),['action'=>'unpublish','episodes'=>[$draft->id],'season_id'=>$season->id])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertFalse($draft->fresh()->is_published);
        $this->assertTrue($existing->fresh()->is_published);
        $this->actingAs(User::factory()->create())->post(route('admin.episodes.bulk'),['action'=>'publish','episodes'=>[$draft->id]])->assertForbidden();
    }

    public function test_bulk_publish_makes_imported_draft_season_visible_and_lists_episodes(): void
    {
        [$anime,$season,$episode]=$this->catalog();
        $season->update(['is_published'=>false,'description'=>null]);
        $episode->update(['is_published'=>false,'published_at'=>null]);
        $this->actingAs($this->editor());
        $this->post(route('admin.episodes.bulk'),['action'=>'publish','episodes'=>[$episode->id]])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertTrue($season->fresh()->is_published);
        $this->assertSame($anime->description,$season->fresh()->description);
        $this->assertTrue($episode->fresh()->is_published);
        $this->get('/anime/'.$anime->slug)->assertOk()->assertSee('Episode 1')->assertSee('/watch/'.$anime->slug.'-episode-1',false);
        $this->get('/watch/'.$anime->slug.'-episode-1')->assertOk();
    }

    public function test_publish_all_episodes_of_selected_anime_across_pages_and_seasons(): void
    {
        [$anime,$season,$existing]=$this->catalog();
        $second=$anime->seasons()->create(['number'=>2,'title'=>'Second','is_published'=>false]);
        for($i=2;$i<=106;$i++){
            $draft=($i<=55?$season:$second)->episodes()->create(['number'=>$i]);
            $draft->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/xall'.$i,'rights_confirmed'=>true]);
        }
        $missing=$second->episodes()->create(['number'=>107]);
        $scheduled=$second->episodes()->create(['number'=>108,'published_at'=>now()->addDay()]);
        $scheduled->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/xschedule','rights_confirmed'=>true]);
        $date=$scheduled->published_at->toISOString();
        $other=Anime::create(['title'=>'Other title','slug'=>'other-title','description'=>'Other synopsis','is_published'=>true]);
        $otherSeason=$other->seasons()->create(['number'=>1,'title'=>'Other season','is_published'=>true]);
        $otherEpisode=$otherSeason->episodes()->create(['number'=>1]);
        $otherEpisode->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/xother','rights_confirmed'=>true]);
        $this->actingAs($this->editor());
        $this->get(route('admin.episodes.index',['anime_id'=>$anime->id]))->assertOk()->assertSee('Publish all episodes (108)')->assertSee('Filter by anime')->assertDontSee('Other title · Season');
        $this->post(route('admin.episodes.bulk'),['action'=>'publish','scope'=>'anime','anime_id'=>$anime->id])->assertSessionHasNoErrors()->assertRedirect(route('admin.episodes.index',['page'=>1,'anime_id'=>$anime->id]));
        $this->assertSame(107,Episode::whereHas('season',fn($q)=>$q->where('anime_id',$anime->id))->where('is_published',true)->count());
        $this->assertFalse($missing->fresh()->is_published);
        $this->assertTrue($second->fresh()->is_published);
        $this->assertSame($date,$scheduled->fresh()->published_at->toISOString());
        $this->assertFalse($otherEpisode->fresh()->is_published);
        $this->post(route('admin.episodes.bulk'),['action'=>'publish','anime_id'=>$anime->id,'episodes'=>[$otherEpisode->id]])->assertSessionHasErrors('episodes');
        $this->post(route('admin.episodes.bulk'),['action'=>'publish','scope'=>'anime'])->assertSessionHasErrors('anime_id');
        $this->actingAs(User::factory()->create())->post(route('admin.episodes.bulk'),['action'=>'publish','scope'=>'anime','anime_id'=>$anime->id])->assertForbidden();
    }

    public function test_local_poster_can_be_served_without_a_storage_symlink(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $bytes=base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEADsD+JaQAA3AAAAAA');
        \Illuminate\Support\Facades\Storage::disk('public')->put('catalog/example-poster.webp',$bytes);
        $this->get('/storage/catalog/example-poster.webp')->assertOk()->assertHeader('Content-Type','image/webp');
        $this->get('/catalog-images/example-poster.webp')->assertOk()->assertHeader('Content-Type','image/webp');
        $this->assertSame('/catalog-images/example-poster.webp',\App\Services\Catalog\Media::renderUrl('/storage/catalog/example-poster.webp'));
        $this->get('/storage/catalog/missing.webp')->assertNotFound();
        $this->get('/catalog-images/private.php')->assertNotFound();
        $this->assertSame(['Martial Arts','Sci-Fi','Romance'],\App\Services\Catalog\GenreNames::clean(['Martial Arts7.87','Martial Arts','Sci-Fi8.08','Romance8.00']));
    }

    public function test_admin_catalog_workflow(): void
    {
        $this->actingAs($this->editor());
        $this->get('/admin/anime/create')->assertOk();
        $this->post('/admin/anime',[
            'title'=>'Original Series','description'=>'An original description.',
            'type'=>'series','status'=>'ongoing','poster_url'=>'https://example.com/poster.webp',
            'genres'=>'Action, Fantasy','studio'=>'Test Studio','is_published'=>1,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $anime=Anime::where('slug','original-series')->firstOrFail();
        $this->assertCount(2,$anime->genres);
        $this->assertSame('Test Studio',$anime->studio->name);
        $this->get(route('admin.anime.show',$anime))->assertOk();
        $this->get(route('admin.season.create',$anime))->assertOk();
        $this->post(route('admin.season.store',$anime),[
            'number'=>1,'title'=>'First Season','description'=>'Season-specific synopsis.',
            'status'=>'ongoing','banner_url'=>'https://example.com/banner.webp','is_published'=>1,'is_featured'=>1,
            'release_day'=>1,'release_time'=>'10:00','release_timezone'=>'Asia/Shanghai',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $season=$anime->seasons()->firstOrFail();
        $this->get(route('admin.episode.create',[$anime,$season]))->assertOk();
        $this->post(route('admin.episode.store',[$anime,$season]),[
            'number'=>1,'is_published'=>1,'sources'=>[['url'=>'https://www.dailymotion.com/video/xabc123','language'=>'en','rights'=>1]],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $episode=$season->episodes()->firstOrFail();
        $this->get(route('admin.episode.edit',[$anime,$season,$episode]))->assertOk();
        $this->getJson('/api/v1/featured')->assertOk()->assertJsonPath('data.0.id',$season->id)->assertJsonPath('data.0.latest_episode',1);
        $this->getJson('/api/v1/genres')->assertOk()->assertJsonCount(2,'data');
        $this->getJson('/api/v1/schedule')->assertOk()->assertJsonPath('data.0.release_schedule.timezone','Asia/Shanghai');
    }

    public function test_public_api_hides_drafts_future_episodes_and_unapproved_sources(): void
    {
        [$anime,$season,$episode]=$this->catalog();
        $future=$season->episodes()->create(['number'=>2,'is_published'=>true,'published_at'=>now()->addDay()]);
        $future->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/x2','rights_confirmed'=>true]);
        $draft=$season->episodes()->create(['number'=>3,'is_published'=>false]);
        $unapproved=$season->episodes()->create(['number'=>4,'is_published'=>true,'published_at'=>now()->subMinute()]);
        $unapproved->sources()->create(['provider'=>'dailymotion','source_url'=>'https://www.dailymotion.com/embed/video/x4','rights_confirmed'=>false]);
        $this->getJson('/api/v1/latest')->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.id',$episode->id);
        foreach([$future,$draft,$unapproved] as $hidden) $this->getJson('/api/v1/episodes/'.$hidden->id)->assertNotFound();
        $this->getJson('/api/v1/featured')->assertOk()->assertJsonPath('data.0.latest_episode',1);
        $this->getJson('/api/v1/episodes/'.$episode->id)->assertOk()->assertJsonMissingPath('data.source_url')->assertJsonMissingPath('data.sources');
        $this->getJson('/api/v1/episodes/'.$episode->id.'/sources')->assertOk()->assertJsonPath('data.0.embed_url','https://www.dailymotion.com/embed/video/x123abc')->assertJsonMissingPath('data.0.source_url');
        $this->assertStringNotContainsString('dailymotion.com',DB::table('episode_sources')->where('episode_id',$episode->id)->value('source_url'));
        $anime->update(['is_published'=>false]);
        $this->getJson('/api/v1/featured')->assertOk()->assertJsonCount(0,'data');
        $this->getJson('/api/v1/episodes/'.$episode->id.'/sources')->assertNotFound();
    }

    public function test_admin_rejects_unapproved_or_unrecognized_media_and_wrong_parent(): void
    {
        [$anime,$season,$episode]=$this->catalog();
        $this->actingAs($this->editor());
        $this->post(route('admin.episode.store',[$anime,$season]),[
            'number'=>2,'is_published'=>1,'sources'=>[['url'=>'https://evil.example/video','rights'=>1]],
        ])->assertSessionHasErrors('sources.0.url');
        $this->post(route('admin.episode.store',[$anime,$season]),[
            'number'=>2,'is_published'=>1,'sources'=>[['url'=>'https://www.dailymotion.com/video/xabc','rights'=>0]],
        ])->assertSessionHasErrors('sources.0.rights');
        $other=Anime::create(['title'=>'Other','slug'=>'other']);
        $this->get(route('admin.season.show',[$other,$season]))->assertNotFound();
        $this->put(route('admin.episode.update',[$anime,$season,$episode]),[
            'number'=>99,'is_published'=>0,
        ])->assertSessionHasErrors('number');
        $this->assertSame(1,(int)$episode->fresh()->number);
    }

    public function test_catalog_admin_rejects_members(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/anime')->assertForbidden();
        $this->post('/admin/anime',['title'=>'Unauthorized'])->assertForbidden();
    }

    public function test_featured_order_and_stable_slugs(): void
    {
        [$anime,$season]=$this->catalog();
        $second=$anime->seasons()->create(['number'=>2,'title'=>'Second Season','description'=>'Second season','banner_url'=>'https://example.com/b.webp','is_published'=>true,'is_featured'=>true,'featured_order'=>1]);
        $this->getJson('/api/v1/featured')->assertOk()->assertJsonPath('data.0.id',$second->id)->assertJsonPath('data.1.id',$season->id);
        $this->actingAs($this->editor())->put(route('admin.anime.update',$anime),[
            'title'=>'Changed Title','description'=>'An updated original synopsis.','poster_url'=>'https://example.com/poster.webp','type'=>'series','status'=>'ongoing','is_published'=>1,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('example-donghua',$anime->fresh()->slug);
        $this->getJson('/api/v1/animes/'.$anime->id)->assertOk()->assertJsonPath('data.slug','example-donghua');
    }
}
