<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\EditorialController;
use App\Http\Controllers\Api\V1\{AccountController,LibraryController,NotificationController,AdsController};
use App\Http\Middleware\MemberToken;

Route::prefix('v1')->middleware('throttle:60,1')->group(function () {
    Route::get('/status', fn () => response()->json([
        'data' => [
            'name' => 'Donghua4All',
            'api_version' => 'v1',
            'status' => 'ok',
        ],
    ]))->name('api.v1.status');
    Route::get('/articles',[EditorialController::class,'index']);
    Route::get('/articles/{id}',[EditorialController::class,'show'])->whereNumber('id');
    Route::prefix('auth')->middleware('throttle:member-auth')->group(function(){
        Route::post('/register',[AccountController::class,'register']);
        Route::post('/login',[AccountController::class,'login']);
        Route::post('/forgot-password',[AccountController::class,'forgot']);
    });
    Route::get('/ads',[AdsController::class,'index']);
    Route::middleware(MemberToken::class)->group(function(){
        Route::controller(NotificationController::class)->group(function(){
            Route::get('/notifications','index');
            Route::post('/notifications/read-all','readAll');
            Route::patch('/notifications/{id}/read','read')->whereNumber('id');
            Route::get('/notification-preferences','preferences');
            Route::put('/notification-preferences','updatePreferences');
            Route::put('/devices','device')->middleware('throttle:member-sensitive');
            Route::delete('/devices','removeDevice');
        });
        Route::get('/me',[AccountController::class,'me']);
        Route::post('/auth/resend-verification',[AccountController::class,'resend'])->middleware('throttle:member-sensitive');
        Route::patch('/me',[AccountController::class,'update']);
        Route::post('/auth/logout',[AccountController::class,'logout']);
        Route::put('/auth/password',[AccountController::class,'password'])->middleware('throttle:member-sensitive');
        Route::controller(LibraryController::class)->group(function(){
            Route::get('/bookmarks','bookmarks');
            Route::put('/bookmarks/{id}','addBookmark')->whereNumber('id');
            Route::delete('/bookmarks/{id}','removeBookmark')->whereNumber('id');
            Route::get('/follows','follows');
            Route::put('/animes/{id}/follow','addFollow')->whereNumber('id');
            Route::delete('/animes/{id}/follow','removeFollow')->whereNumber('id');
            Route::get('/watch-history','history');
            Route::put('/watch-history/{id}','progress')->whereNumber('id');
            Route::delete('/watch-history/{id}','removeHistory')->whereNumber('id');
            Route::put('/animes/{id}/rating','rating')->whereNumber('id');
            Route::delete('/animes/{id}/rating','removeRating')->whereNumber('id');
            Route::get('/animes/{id}/my-state','state')->whereNumber('id');
        });
    });
    Route::controller(CatalogController::class)->group(function () {
        Route::get('/animes','animes');
        Route::get('/animes/{id}','anime')->whereNumber('id');
        Route::get('/animes/{id}/seasons','seasons')->whereNumber('id');
        Route::get('/seasons/{id}','season')->whereNumber('id');
        Route::get('/seasons/{id}/episodes','episodes')->whereNumber('id');
        Route::get('/episodes/{id}','episode')->whereNumber('id');
        Route::get('/episodes/{id}/sources','sources')->whereNumber('id');
        Route::get('/home','home');
        Route::get('/featured','featured');
        Route::get('/latest','latest');
        Route::get('/schedule','schedule');
        Route::get('/genres','genres');
        Route::get('/search','animes');
    });
});
