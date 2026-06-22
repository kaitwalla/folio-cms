<?php

namespace App\Providers;

use App\Blocks\BlockRenderer;
use App\Blocks\BlockSerializer;
use App\Models\ContentEntry;
use App\Observers\ContentEntryObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(BlockRenderer::class);
        $this->app->singleton(BlockSerializer::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ContentEntry::observe(ContentEntryObserver::class);

        View::addNamespace('theme', resource_path('views'));
    }
}
