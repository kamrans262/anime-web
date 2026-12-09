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
