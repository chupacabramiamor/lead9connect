<?php

namespace Chupacabramiamor\Lead9Connect;

use Illuminate\Support\ServiceProvider;

class Lead9ConnectServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(Client::class, function ($app): Client {
            return new Client(
                $app['config']->get('lead9connect.endpoint'),
                $app['config']->get('lead9connect.apikey'),
                $app['log'],
                $app['cache.store'],
            );
        });
    }

    /**
     * Bootstrap any package services.
     *
     * @example php artisan vendor:publish --tag=config
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/lead9connect.php' => config_path('lead9connect.php'),
        ], 'config');
    }
}
