<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Middleware\RequireAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::middleware(RequireAdmin::class)->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
    });
});
