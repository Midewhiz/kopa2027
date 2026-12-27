<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(12)->letters()->numbers());
        Gate::define('manage-members', fn ($user) => $user->managesMembers());
        RateLimiter::for('login', fn (Request $r) => [Limit::perMinute(5)->by(mb_strtolower(trim((string) $r->input('email'))).'|'.$r->ip()), Limit::perMinute(30)->by($r->ip())]);
        RateLimiter::for('registration', fn (Request $r) => Limit::perHour(10)->by($r->ip()));
        RateLimiter::for('email', fn (Request $r) => Limit::perMinute(3)->by($r->user()?->id ?? $r->ip()));
        RateLimiter::for('password-reset', fn (Request $r) => Limit::perHour(10)->by($r->ip()));
        RateLimiter::for('listing-write', fn (Request $r) => Limit::perMinute(15)->by($r->user()?->id ?? $r->ip()));
    }
}
