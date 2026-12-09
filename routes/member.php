<?php
use App\Http\Controllers\MemberController;
use App\Http\Controllers\AccountMailController;
use App\Http\Controllers\MemberNotificationController;
use App\Http\Middleware\RequireMember;
use Illuminate\Support\Facades\Route;

Route::controller(MemberController::class)->name('member.')->group(function(){
    Route::get('/login','loginForm')->name('login');
    Route::get('/register','registerForm')->name('register');
    Route::post('/login','login')->middleware('throttle:member-auth')->name('login.store');
    Route::post('/register','register')->middleware('throttle:member-auth')->name('register.store');
    Route::middleware([RequireMember::class,'auth.session'])->group(function(){
        Route::post('/logout','logout')->name('logout');
        Route::get('/account','account')->name('account');
        Route::get('/account/notifications',[MemberNotificationController::class,'index'])->name('notifications');
        Route::post('/account/notifications/read-all',[MemberNotificationController::class,'readAll'])->name('notifications.all');
        Route::post('/account/notifications/{id}/read',[MemberNotificationController::class,'read'])->whereNumber('id')->name('notifications.read');
        Route::put('/account/notification-preferences',[MemberNotificationController::class,'preferences'])->name('notifications.preferences');
        Route::patch('/account','update')->name('update');
        Route::put('/account/password','password')->middleware('throttle:member-sensitive')->name('password');
        Route::get('/account/{kind}','library')->whereIn('kind',['bookmarks','follows','history'])->name('library');
        Route::post('/account/bookmarks/import','importBookmarks')->middleware('throttle:member-sensitive')->name('bookmarks.import');
        Route::post('/account/bookmarks/{id}','bookmark')->whereNumber('id')->name('bookmark');
        Route::post('/account/follows/{id}','follow')->whereNumber('id')->name('follow');
        Route::post('/account/history/{id}','progress')->whereNumber('id')->name('history');
        Route::delete('/account/history/{id}','removeHistory')->whereNumber('id')->name('history.remove');
        Route::post('/account/ratings/{id}','rating')->whereNumber('id')->name('rating');
        Route::delete('/account/ratings/{id}','removeRating')->whereNumber('id')->name('rating.remove');
    });
});

Route::controller(AccountMailController::class)->group(function(){
    Route::get('/forgot-password','forgot')->name('password.request');
    Route::post('/forgot-password','send')->middleware('throttle:member-auth')->name('password.email');
    Route::get('/reset-password/{token}','resetForm')->name('password.reset');
    Route::post('/reset-password','reset')->middleware('throttle:member-auth')->name('password.update');
    Route::get('/verify-email/{id}/{hash}','verify')->whereNumber('id')->middleware(['signed:relative','throttle:member-auth'])->name('verification.verify');
    Route::post('/account/resend-verification','resend')->middleware([RequireMember::class,'throttle:member-sensitive'])->name('verification.send');
});
