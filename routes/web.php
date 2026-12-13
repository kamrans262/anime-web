<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{PublicSiteController,SitemapController};

// Serve catalog images when the hosting document root cannot follow the storage symlink.
Route::get('/storage/catalog/{filename}',\App\Http\Controllers\CatalogImageController::class)->where('filename','[a-zA-Z0-9-]{1,180}\.(?:jpg|jpeg|png|webp)')->name('public.catalog-image');
Route::get('/catalog-images/{filename}',\App\Http\Controllers\CatalogImageController::class)->where('filename','[a-zA-Z0-9-]{1,180}\.(?:jpg|jpeg|png|webp)')->name('public.catalog-image.direct');
Route::controller(PublicSiteController::class)->group(function(){
    Route::get('/','home')->name('public.home');
    Route::get('/donghua','catalog')->name('public.catalog');
    Route::get('/ongoing','catalog')->name('public.ongoing');
    Route::get('/completed','catalog')->name('public.completed');
    Route::get('/movies','catalog')->name('public.movies');
    Route::get('/genre/{genre}','catalog')->name('public.genre');
    Route::get('/anime/{slug}','anime')->name('public.anime');
    Route::get('/anime/{slug}/season-{season}','season')->where('season','[1-9][0-9]*')->name('public.season');
    Route::get('/watch/{slug}-episode-{episode}','watch')->where('slug','[a-z0-9][a-z0-9-]*')->where('episode','[1-9][0-9]*')->name('public.episode');
    Route::get('/watch/{slug}/season-{season}-episode-{episode}','episode')->where('season','[1-9][0-9]*')->where('episode','[1-9][0-9]*')->name('public.episode.season');
    Route::get('/anime/{slug}/season-{season}/episode-{episode}','legacyEpisode')->where('season','[1-9][0-9]*')->where('episode','[1-9][0-9]*')->name('public.episode.legacy');
    Route::get('/anime/{slug}/{kind}','articles')->whereIn('kind',array_keys(\App\Models\Article::KINDS))->name('public.article-kind');
    Route::get('/anime/{slug}/{kind}/{article}','article')->whereIn('kind',array_keys(\App\Models\Article::KINDS))->name('public.article');
    Route::get('/schedule','schedule')->name('public.schedule');
    Route::get('/articles','articles')->name('public.articles');
    Route::get('/random','random')->name('site.random');
    Route::get('/bookmarks','bookmarks')->name('site.bookmarks');
});
Route::get('/robots.txt',\App\Http\Controllers\RobotsController::class)->name('robots');
Route::get('/sitemap.xml',[SitemapController::class,'index'])->name('sitemap.index');
Route::get('/sitemaps/{type}-{page}.xml',[SitemapController::class,'show'])->whereIn('type',['pages','anime','seasons','episodes','articles','genres'])->whereNumber('page')->name('sitemap.show');
require __DIR__.'/admin.php';

require __DIR__.'/member.php';
