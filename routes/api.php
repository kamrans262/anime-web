<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:60,1')->group(function () {
    Route::get('/status', fn () => response()->json([
        'data' => [
            'name' => 'Donghua4All',
            'api_version' => 'v1',
            'status' => 'ok',
        ],
    ]))->name('api.v1.status');
});
