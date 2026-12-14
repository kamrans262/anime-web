<?php
namespace Tests\Feature;

use App\Models\{Anime,Genre};
use App\Services\Catalog\GenreNames;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GenreCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_genres_and_generated_descriptions_are_repaired(): void
    {
        $a=Anime::create(['title'=>'Example','slug'=>'example','description'=>'Example. First reported release: 2026. Genres: Action, Martial Arts7.87, Martial Arts, Martial Arts8.50, Sci-Fi8.08, Sci-Fi. Animation studio: Motion Magic.','is_published'=>true]);
        $s=$a->seasons()->create(['number'=>1,'title'=>'Example','description'=>$a->description]);
        $b=Anime::create(['title'=>'Other','slug'=>'other','description'=>'Original editorial prose.']);
        foreach(['Action','Martial Arts7.87','Martial Arts','Martial Arts8.50','Sci-Fi8.08','Sci-Fi'] as $name){
            $g=Genre::create(['name'=>$name,'slug'=>\Illuminate\Support\Str::slug($name)]);
            $a->genres()->attach($g);
            if($name==='Martial Arts8.50')$b->genres()->attach($g);
        }
        $this->artisan('donghua:clean-genres')->assertSuccessful();
        $this->assertCount(6,$a->genres);
        $this->artisan('donghua:clean-genres --apply')->assertSuccessful();
        $this->assertSame(['Action','Martial Arts','Sci-Fi'],$a->fresh()->genres()->orderBy('name')->pluck('name')->all());
        $this->assertSame(['Martial Arts'],$b->fresh()->genres()->pluck('name')->all());
        $this->assertDatabaseCount('genres',3);
        $this->assertStringContainsString('Genres: Action, Martial Arts, Sci-Fi.',$a->fresh()->description);
        $this->assertSame($a->fresh()->description,$s->fresh()->description);
        $this->assertSame('Original editorial prose.',$b->fresh()->description);
        $this->artisan('donghua:clean-genres --apply')->assertSuccessful();
        $this->assertDatabaseCount('genres',3);
    }

    public function test_ratings_in_genre_links_are_not_new_genres(): void
    {
        $html='<h1>Example</h1><div class="genres"><a>Martial Arts<span>7.87</span></a><a>Martial Arts</a><a>Sci-Fi8.08</a><a>Romance8.00</a><a>3D</a></div><p>Release year: 2026</p>';
        $fields=(new \App\Services\Importer\AnimeDetailsParser())->parse($html,'chineseanimetv.com')['fields'];
        $this->assertSame('Martial Arts, Sci-Fi, Romance, 3D',$fields['genres']);
        $this->assertStringNotContainsString('7.87',$fields['description']);
        $this->assertSame(['Martial Arts','Sci-Fi','Romance'],GenreNames::clean(['Martial Arts7.87','Martial Arts8.43','Sci-Fi8.08','Romance8.00']));
    }
}
