<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination::bootstrap-4');
        Paginator::defaultSimpleView('pagination::simple-bootstrap-4');

        // Pemicu sinkronisasi dibatasi agar tidak membanjiri Open Library (sumber HTTP 429)
        RateLimiter::for('sync', function (Request $request) {
            return $request->isMethod('POST')
                ? Limit::perMinute(5)->by($request->ip())
                : Limit::none();
        });
    }
}
