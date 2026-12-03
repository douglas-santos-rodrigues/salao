<?php

namespace App\Providers;

use App\Auth\ApiTokens;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Auth::viaRequest('barbearia-token', fn (Request $request): ?User =>
            $this->app->make(ApiTokens::class)->authenticate($request->bearerToken()));

        RateLimiter::for('login', fn (Request $request): Limit =>
            Limit::perMinute(12)->by($request->ip()));
        RateLimiter::for('account-links', fn (Request $request): Limit =>
            Limit::perMinute(8)->by($request->ip()));
    }
}
