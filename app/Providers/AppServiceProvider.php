<?php

namespace App\Providers;

use App\Support\Presentation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Presentation::class);
    }

    public function boot(): void
    {
        View::composer('*', fn ($view) => $view->with('app', app(Presentation::class)));
        RateLimiter::for('login', fn (Request $r) => Limit::perMinutes(15, 5)->by(hash('sha256', mb_strtolower((string) $r->input('email')).'|'.$r->ip())));
        RateLimiter::for('contact', fn (Request $r) => Limit::perMinute(1)->by($r->ip()));
    }
}
