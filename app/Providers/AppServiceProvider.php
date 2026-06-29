<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->configureRateLimiting();
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(config('rate_limiting.api.per_minute'))
                ->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        RateLimiter::for('otp-send', function (Request $request): Limit {
            return Limit::perMinute(config('rate_limiting.otp_send.per_minute'))
                ->by($request->input('phone') ?: $request->ip());
        });

        RateLimiter::for('otp-verify', function (Request $request): Limit {
            return Limit::perMinute(config('rate_limiting.otp_verify.per_minute'))
                ->by($request->input('phone') ?: $request->ip());
        });

        RateLimiter::for('auth-login', function (Request $request): Limit {
            return Limit::perMinute(config('rate_limiting.auth_login.per_minute'))
                ->by($request->input('email') ?: $request->ip());
        });

        RateLimiter::for('auth-refresh', function (Request $request): Limit {
            return Limit::perMinute(config('rate_limiting.auth_refresh.per_minute'))
                ->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });
    }
}
