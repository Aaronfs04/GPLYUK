<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Vite::prefetch(concurrency: 3);

       // Login rate limiting 5/min per IP + email
        RateLimiter::for('login', function (Request $request) {
            $key = Str::transliterate(Str::lower($request->string('email')).'|'.$request->ip());

            return Limit::perMinute(5)->by($key);
        });

        // Email verification resend: 60s cooldown + max 3 per hour per user (GPL-53)
        RateLimiter::for('verification-resend', function (Request $request) {
            $id = (string) ($request->user()?->id ?? $request->ip());

            return [
                Limit::perMinute(1)->by('verify-cooldown|'.$id),
                Limit::perHour(3)->by('verify-hourly|'.$id),
            ];
        });
    }
}
