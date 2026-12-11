<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('public-api', function (Request $request): Limit {
            return Limit::perMinute(30)->by($request->ip());
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $identifier = Str::transliterate(Str::lower($request->string('email')->toString()));

            return Limit::perMinute(5)->by($identifier.'|'.$request->ip());
        });

        // Cegah Vite hot reload mengarah ke localhost jika diakses dari domain server/staging/production
        if (! $this->app->runningInConsole()) {
            $host = request()->getHost();
            if (! in_array($host, ['localhost', '127.0.0.1']) && file_exists(public_path('hot'))) {
                @unlink(public_path('hot'));
            }
        }
    }
}
