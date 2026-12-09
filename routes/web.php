<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('demo.home');

require __DIR__.'/admin.php';
