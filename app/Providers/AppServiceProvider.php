<?php

namespace App\Providers;

use App\Mail\SmtpBzTransport;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        Mail::extend('smtpbz', fn (array $config): SmtpBzTransport => new SmtpBzTransport((string) $config['key']));

        Password::defaults(fn (): Password => Password::min(8)->letters()->numbers());

        RateLimiter::for('site', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip()));
        RateLimiter::for('registration', fn (Request $request): Limit => Limit::perMinute(12)->by($request->ip()));

        Gate::define('access admin dashboard', fn ($user): bool => $user->canManageClub());
        Gate::define('manage club', fn ($user) => $user->canManageClub());
        Gate::define('manage roles', fn ($user) => $user->hasRole('superadmin'));
        Gate::define('view coaching roster', fn ($user) => $user->hasRole('trainer'));

        Gate::before(fn ($user) => $user->hasRole('superadmin') ? true : null);
    }
}
