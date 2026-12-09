<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Mail links are generated using the configured site URL, not the incoming Host header.
        \Illuminate\Auth\Notifications\VerifyEmail::createUrlUsing(function($user){
            $expires=now()->addMinutes((int)config('auth.verification.expire',60));
            $relative=\Illuminate\Support\Facades\URL::temporarySignedRoute('verification.verify',$expires,['id'=>$user->getKey(),'hash'=>sha1($user->getEmailForVerification())],absolute:false);
            return rtrim((string)config('app.url'),'/').$relative;
        });
        \Illuminate\Auth\Notifications\ResetPassword::createUrlUsing(function($user,$token){
            return \App\Services\Catalog\PublicUrls::route('password.reset',['token'=>$token,'email'=>$user->getEmailForPasswordReset()]);
        });
        \Illuminate\Support\Facades\RateLimiter::for('member-auth', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(6)->by('member-auth:'.$request->ip());
        });
        \Illuminate\Support\Facades\RateLimiter::for('member-sensitive', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(6)->by('member-sensitive:'.($request->user()?->id ?? $request->ip()));
        });
        \Illuminate\Support\Facades\Gate::define('manage-content', fn (\App\Models\User $user) => $user->canAccessAdmin());
        \Illuminate\Support\Facades\Gate::define('manage-users', fn (\App\Models\User $user) => $user->isAdmin());
    }
}
