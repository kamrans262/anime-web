<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\EditorialController;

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
    Route::controller(CatalogController::class)->group(function () {
        Route::get('/animes','animes');
        Route::get('/animes/{id}','anime')->whereNumber('id');
        Route::get('/animes/{id}/seasons','seasons')->whereNumber('id');
        Route::get('/seasons/{id}','season')->whereNumber('id');
        Route::get('/seasons/{id}/episodes','episodes')->whereNumber('id');
        Route::get('/episodes/{id}','episode')->whereNumber('id');
        Route::get('/episodes/{id}/sources','sources')->whereNumber('id');
        Route::get('/featured','featured');
        Route::get('/latest','latest');
        Route::get('/schedule','schedule');
        Route::get('/genres','genres');
        Route::get('/search','animes');
    });
});
