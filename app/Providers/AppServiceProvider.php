<?php

namespace App\Providers;

use Illuminate\Http\Request;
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
        $applyRequestScheme = static function (Request $request): void {
            $forwardedProto = strtolower(trim(explode(',', (string) $request->header('X-Forwarded-Proto'), 2)[0]));

            URL::forceScheme($forwardedProto === 'https' || str_contains(strtolower($request->getHost()), 'ngrok')
                ? 'https'
                : null);
        };

        $applyRequestScheme($this->app->make('request'));
        $this->app->rebinding('request', static function ($app, Request $request) use ($applyRequestScheme): void {
            $applyRequestScheme($request);
        });
    }
}
