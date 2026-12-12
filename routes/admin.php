<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\EditorialController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\{NotificationController,MonetizationController};
use App\Http\Middleware\RequireAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::middleware(RequireAdmin::class)->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::middleware('can:manage-users')->group(function(){
            Route::prefix('importer')->name('importer.')->controller(\App\Http\Controllers\Admin\ImporterController::class)->group(function(){
                Route::get('/','index')->name('index');
                Route::get('/website/media/{catalog}',[\App\Http\Controllers\Admin\WebsiteMediaController::class,'index'])->name('website.media');
                Route::get('/website/media/{catalog}/status',[\App\Http\Controllers\Admin\WebsiteMediaController::class,'status'])->middleware('throttle:30,1,importer-media-status-')->name('website.media.status');
                Route::post('/website/media/{catalog}/start',[\App\Http\Controllers\Admin\WebsiteMediaController::class,'start'])->middleware('throttle:3,1,importer-media-start-')->name('website.media.start');
                Route::post('/website/media/{catalog}/cancel',[\App\Http\Controllers\Admin\WebsiteMediaController::class,'cancel'])->middleware('throttle:3,1,importer-media-cancel-')->name('website.media.cancel');
                Route::get('/website/catalog',[\App\Http\Controllers\Admin\WebsiteCatalogController::class,'index'])->name('website.catalog');
                Route::post('/website/catalog/start',[\App\Http\Controllers\Admin\WebsiteCatalogController::class,'start'])->middleware('throttle:3,1,importer-catalog-start-')->name('website.catalog.start');
                Route::post('/website/catalog/cancel',[\App\Http\Controllers\Admin\WebsiteCatalogController::class,'cancel'])->middleware('throttle:3,1,importer-catalog-cancel-')->name('website.catalog.cancel');
                Route::get('/website',[\App\Http\Controllers\Admin\WebsiteDiscoveryController::class,'index'])->name('website');
                Route::get('/website/request-status',[\App\Http\Controllers\Admin\WebsiteDiscoveryController::class,'status'])->middleware('throttle:30,1,importer-website-status-')->name('website.request-status');
                Route::post('/website/request-cancel',[\App\Http\Controllers\Admin\WebsiteDiscoveryController::class,'cancel'])->middleware('throttle:5,1,importer-website-cancel-')->name('website.request-cancel');
                Route::post('/website/browse',[\App\Http\Controllers\Admin\WebsiteDiscoveryController::class,'browse'])->middleware('throttle:5,1,importer-website-browse-')->name('website.browse');
                Route::post('/website/series',[\App\Http\Controllers\Admin\WebsiteDiscoveryController::class,'series'])->middleware('throttle:5,1,importer-website-series-')->name('website.series');
                Route::post('/website/stage',[\App\Http\Controllers\Admin\WebsiteDiscoveryController::class,'stage'])->middleware('throttle:5,1,importer-website-stage-')->name('website.stage');
                Route::get('/push',[\App\Http\Controllers\Admin\AdminImportPushController::class,'index'])->name('push');
                Route::get('/push-worker.js',[\App\Http\Controllers\Admin\AdminImportPushController::class,'worker'])->name('push.worker');
                Route::post('/push/register',[\App\Http\Controllers\Admin\AdminImportPushController::class,'register'])->middleware('throttle:5,1,importer-push-register-')->name('push.register');
                Route::post('/push/revoke',[\App\Http\Controllers\Admin\AdminImportPushController::class,'revoke'])->middleware('throttle:10,1,importer-push-revoke-')->name('push.revoke');
                Route::get('/alerts',[\App\Http\Controllers\Admin\ImportAlertController::class,'index'])->name('alerts');
                Route::post('/alerts/read',[\App\Http\Controllers\Admin\ImportAlertController::class,'read'])->middleware('throttle:10,1,importer-alerts-read-')->name('alerts.read');
                Route::get('/health',[\App\Http\Controllers\Admin\SourceHealthController::class,'index'])->name('health');
                Route::post('/health/{source}',[\App\Http\Controllers\Admin\SourceHealthController::class,'check'])->middleware('throttle:4,1,importer-health-check-')->name('health.check');
                Route::post('/scan-all','scanAll')->middleware('throttle:2,1,importer-scan-all-')->name('scan-all');
                Route::get('/bulk',[\App\Http\Controllers\Admin\BulkImportController::class,'review'])->name('bulk');
                Route::post('/bulk',[\App\Http\Controllers\Admin\BulkImportController::class,'queue'])->middleware('throttle:3,1,importer-bulk-queue-')->name('bulk.queue');
                Route::post('/scan','scan')->middleware('throttle:2,1,importer-scan-')->name('scan');
                Route::post('/snapshot','stage')->middleware('throttle:4,1,importer-stage-')->name('stage');
                Route::get('/catalog/{catalog}','review')->name('review');
                Route::post('/catalog/{catalog}','queue')->middleware('throttle:6,1,importer-queue-')->name('queue');
                Route::get('/batches/{batch}','batch')->name('batch');
                Route::post('/batches/{batch}/status','status')->middleware('throttle:10,1,importer-status-')->name('status');
            });
            Route::get('/users',[MemberController::class,'index'])->name('users.index');
            Route::get('/notifications',[NotificationController::class,'index'])->name('notifications.index');
            Route::post('/notifications',[NotificationController::class,'store'])->middleware('throttle:6,1')->name('notifications.store');
            Route::get('/monetization',[MonetizationController::class,'index'])->name('monetization.index');
            Route::put('/monetization/ads/{placement}',[MonetizationController::class,'update'])->name('monetization.ads');
            Route::patch('/users/{user}/status',[MemberController::class,'status'])->name('users.status');
        });
        Route::middleware('can:manage-content')->controller(EditorialController::class)->group(function(){
            Route::get('/content','index')->name('content.index');
            Route::get('/content/create','form')->name('content.create');
            Route::post('/content','save')->name('content.store');
            Route::get('/content/{article}/edit','form')->name('content.edit');
            Route::put('/content/{article}','save')->name('content.update');
        });
        Route::middleware('can:manage-content')->controller(CatalogController::class)->group(function () {
            Route::get('/anime','index')->name('anime.index');
            Route::get('/episodes','allEpisodes')->name('episodes.index');
            Route::post('/episodes/bulk','bulkEpisodes')->name('episodes.bulk');
            Route::get('/anime/create','animeForm')->name('anime.create');
            Route::post('/anime/autofill',[\App\Http\Controllers\Admin\AnimeAutofillController::class,'details'])->middleware('throttle:20,1,anime-autofill-')->name('anime.autofill');
            Route::post('/anime/autofill/poster',[\App\Http\Controllers\Admin\AnimeAutofillController::class,'poster'])->middleware('throttle:20,1,anime-autofill-poster-')->name('anime.autofill.poster');
            Route::post('/anime','saveAnime')->name('anime.store');
            Route::get('/anime/{anime}','show')->name('anime.show');
            Route::get('/anime/{anime}/edit','animeForm')->name('anime.edit');
            Route::put('/anime/{anime}','saveAnime')->name('anime.update');
            Route::get('/anime/{anime}/seasons/create','seasonForm')->name('season.create');
            Route::post('/anime/{anime}/seasons','saveSeason')->name('season.store');
            Route::get('/anime/{anime}/seasons/{season}','showSeason')->name('season.show');
            Route::get('/anime/{anime}/seasons/{season}/edit','seasonForm')->name('season.edit');
            Route::put('/anime/{anime}/seasons/{season}','saveSeason')->name('season.update');
            Route::get('/anime/{anime}/seasons/{season}/episodes/create','episodeForm')->name('episode.create');
            Route::post('/anime/{anime}/seasons/{season}/episodes','saveEpisode')->name('episode.store');
            Route::get('/anime/{anime}/seasons/{season}/episodes/{episode}/edit','episodeForm')->name('episode.edit');
            Route::put('/anime/{anime}/seasons/{season}/episodes/{episode}','saveEpisode')->name('episode.update');
        });
    });
});
