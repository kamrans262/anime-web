<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('studios', function (Blueprint $t) {
            $t->id(); $t->string('name')->unique(); $t->string('slug')->unique(); $t->timestamps();
        });
        Schema::create('genres', function (Blueprint $t) {
            $t->id(); $t->string('name')->unique(); $t->string('slug')->unique(); $t->timestamps();
        });
        Schema::create('animes', function (Blueprint $t) {
            $t->id(); $t->foreignId('studio_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title'); $t->string('slug')->unique(); $t->string('original_title')->nullable();
            $t->text('aliases')->nullable(); $t->text('description')->nullable(); $t->string('poster_url', 2048)->nullable();
            $t->string('type', 20)->default('series'); $t->string('status', 20)->default('ongoing'); $t->unsignedSmallInteger('release_year')->nullable();
            $t->boolean('is_published')->default(false)->index(); $t->string('seo_title', 160)->nullable(); $t->string('seo_description', 320)->nullable(); $t->timestamps();
        });
        Schema::create('anime_genre', function (Blueprint $t) {
            $t->foreignId('anime_id')->constrained('animes')->cascadeOnDelete(); $t->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $t->primary(['anime_id','genre_id']);
        });
        Schema::create('seasons', function (Blueprint $t) {
            $t->id(); $t->foreignId('anime_id')->constrained('animes')->restrictOnDelete();
            $t->unsignedSmallInteger('number'); $t->string('title'); $t->text('description')->nullable();
            $t->string('poster_url',2048)->nullable(); $t->string('banner_url',2048)->nullable(); $t->string('status',20)->default('ongoing');
            $t->boolean('is_published')->default(false)->index(); $t->boolean('is_featured')->default(false); $t->unsignedInteger('featured_order')->default(0);
            $t->unsignedTinyInteger('release_day')->nullable(); $t->string('release_time',5)->nullable(); $t->string('release_timezone',64)->nullable();
            $t->string('seo_title',160)->nullable(); $t->string('seo_description',320)->nullable(); $t->timestamps();
            $t->unique(['anime_id','number']); $t->index(['is_featured','is_published','featured_order']);
        });
        Schema::create('episodes', function (Blueprint $t) {
            $t->id(); $t->foreignId('season_id')->constrained()->restrictOnDelete();
            $t->unsignedInteger('number'); $t->string('title')->nullable(); $t->text('description')->nullable();
            $t->string('thumbnail_url',2048)->nullable(); $t->boolean('is_published')->default(false); $t->timestamp('published_at')->nullable();
            $t->string('seo_title',160)->nullable(); $t->string('seo_description',320)->nullable(); $t->timestamps();
            $t->unique(['season_id','number']); $t->index(['is_published','published_at']);
        });
        Schema::create('episode_sources', function (Blueprint $t) {
            $t->id(); $t->foreignId('episode_id')->constrained()->cascadeOnDelete();
            $t->string('provider',32); $t->text('source_url'); $t->string('language',16)->default('en');
            $t->string('quality',16)->nullable(); $t->boolean('rights_confirmed')->default(false);
            $t->unsignedSmallInteger('position')->default(0); $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['episode_sources','episodes','seasons','anime_genre','animes','genres','studios'] as $table) Schema::dropIfExists($table);
    }
};
