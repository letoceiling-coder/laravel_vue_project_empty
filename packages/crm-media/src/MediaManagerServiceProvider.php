<?php

namespace LetoceilingCoder\MediaManager;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class MediaManagerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->registerConfig();
        $this->registerRoutes();
        $this->registerMigrations();
        $this->registerTranslations();
        $this->registerViews();
        $this->registerPublishing();
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/Config/media.php', 'media');
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            __DIR__ . '/Config/media.php' => config_path('media.php'),
        ], 'media-manager-config');
    }

    protected function registerRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::middleware(config('media.route_middleware', ['api']))
            ->prefix(config('media.route_prefix', 'api/v1'))
            ->group(__DIR__ . '/Routes/api.php');
    }

    protected function registerMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/Database/migrations');
    }

    protected function registerTranslations(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'media-manager');

        $this->publishes([
            __DIR__ . '/../resources/lang' => lang_path('vendor/media-manager'),
        ], 'media-manager-lang');
    }

    protected function registerViews(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'media-manager');

        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/media-manager'),
        ], 'media-manager-views');
    }

    protected function registerPublishing(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../public' => public_path('vendor/media-manager'),
        ], 'media-manager-assets');

        $this->publishes([
            __DIR__ . '/../resources/js' => resource_path('vendor/media-manager/js'),
        ], 'media-manager-js');

        $this->publishes([
            __DIR__ . '/Database/seeders' => database_path('seeders/vendor/media-manager'),
        ], 'media-manager-seeders');
    }
}
