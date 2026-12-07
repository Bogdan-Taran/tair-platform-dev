<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('manage-contracts', fn (User $user): bool => $user->isAdmin());

        RateLimiter::for('contract-email', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('contract-confirm', fn (Request $request) => Limit::perMinute(25)->by($request->ip()));
    }
}
