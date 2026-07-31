<?php

namespace Vendor\Honoraire;

use Illuminate\Support\ServiceProvider;

class HonoraireServiceProvider extends ServiceProvider
{
    public function boot()
    {
        // Load routes
        $this->loadRoutesFrom(__DIR__.'/routes/web.php');

        // Load views
        $this->loadViewsFrom(__DIR__.'/Views', 'honoraire');

        // Publish assets if needed
        $this->publishes([
            __DIR__.'/../resources/assets' => public_path('vendor/honoraire'),
        ], 'honoraire-assets');
    }

    public function register()
    {
        // Register package services
    }
}
