<?php

namespace App\Providers;

use App\Blocks\BlockRenderer;
use App\Blocks\BlockSerializer;
use App\Fields\FieldTypeRegistry;
use App\Folio\Folio;
use App\Models\ContentEntry;
use App\Observers\ContentEntryObserver;
use App\Support\SiteSettings;
use App\Theming\ThemeManager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('folio.php'), 'folio');

        $this->app->singleton(FieldTypeRegistry::class);
        $this->app->singleton(ThemeManager::class);
        $this->app->singleton(BlockRenderer::class);
        $this->app->singleton(BlockSerializer::class);
        $this->app->singleton(SiteSettings::class);
        $this->app->singleton(Folio::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ContentEntry::observe(ContentEntryObserver::class);

        $themes = app(ThemeManager::class);
        $themes->registerConfiguredThemes(config('folio.themes', []));

        $folio = app(Folio::class);

        foreach (config('folio.plugins', []) as $plugin) {
            $folio->plugin($plugin);
        }

        $themes->boot();
    }
}
