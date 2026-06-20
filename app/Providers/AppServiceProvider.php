<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        $forwardedHost = request()->header('X-Forwarded-Host');
        $host = request()->getHost();
        $checkHost = $forwardedHost ?: $host;

        $isNgrokHost = str_ends_with($checkHost, '.ngrok-free.dev')
            || str_ends_with($checkHost, '.ngrok.dev')
            || str_ends_with($checkHost, '.ngrok.app');

        if ($isNgrokHost) {
            // Force the URL generator to use the ngrok domain so navigation links work remotely
            \Illuminate\Support\Facades\URL::forceRootUrl('https://' . $checkHost);
            \Illuminate\Support\Facades\URL::forceScheme('https');

            // Tell Vite to ignore the local dev server (hot file) when accessed via ngrok,
            // falling back to compiled assets in public/build, while keeping hot reload for localhost.
            \Illuminate\Support\Facades\Vite::useHotFile(base_path('public/ngrok_disabled_hot'));
        } elseif ((bool) config('app.force_https')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
