<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale', 'id'));

        if (
            $this->app->environment('production')
            && (str_starts_with((string) config('app.url'), 'https://') || request()->header('X-Forwarded-Proto') === 'https')
        ) {
            URL::forceScheme('https');
        }
    }
}
