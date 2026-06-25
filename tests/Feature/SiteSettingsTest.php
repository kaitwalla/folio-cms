<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteSettings as SiteSettingsPage;
use App\Models\ContentEntry;
use App\Models\ContentType;
use App\Models\User;
use App\Support\SiteSettings;
use App\Theming\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_persisted_active_theme_overrides_configured_default(): void
    {
        app(SiteSettings::class)->set(SiteSettings::ACTIVE_THEME, 'folio-quarto');
        app(ThemeManager::class)->boot();

        $type = ContentType::query()->create([
            'key' => 'page',
            'label' => 'Page',
            'label_plural' => 'Pages',
            'is_routable' => true,
            'route_pattern' => '/{slug}',
            'field_schema' => [],
            'supports' => [],
        ]);

        ContentEntry::query()->create([
            'content_type_id' => $type->id,
            'slug' => 'selected-theme',
            'title' => 'Selected Theme',
            'status' => 'published',
            'published_at' => now(),
            'body_blocks' => [
                [
                    'type' => 'paragraph',
                    'content' => 'Theme settings body',
                ],
            ],
        ]);

        $this->get('/selected-theme')
            ->assertOk()
            ->assertSee('class="folio-site"', false)
            ->assertSee('--folio-bg: #f7f8f7', false)
            ->assertSee('Theme settings body');
    }

    public function test_site_settings_admin_page_persists_active_theme(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(SiteSettingsPage::class)
            ->fillForm([
                'active_theme' => 'folio-manuscript',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(
            'folio-manuscript',
            app(SiteSettings::class)->activeTheme('folio-ledger'),
        );
    }

    public function test_removed_persisted_theme_falls_back_to_configured_default(): void
    {
        app(SiteSettings::class)->set(SiteSettings::ACTIVE_THEME, 'missing-theme');
        app(ThemeManager::class)->boot();

        $type = ContentType::query()->create([
            'key' => 'page',
            'label' => 'Page',
            'label_plural' => 'Pages',
            'is_routable' => true,
            'route_pattern' => '/{slug}',
            'field_schema' => [],
            'supports' => [],
        ]);

        ContentEntry::query()->create([
            'content_type_id' => $type->id,
            'slug' => 'fallback-theme',
            'title' => 'Fallback Theme',
            'status' => 'published',
            'published_at' => now(),
            'body_blocks' => [
                [
                    'type' => 'paragraph',
                    'content' => 'Fallback theme body',
                ],
            ],
        ]);

        $this->get('/fallback-theme')
            ->assertOk()
            ->assertSee('class="site-shell"', false)
            ->assertSee('--folio-accent: #3858e9', false)
            ->assertSee('Fallback theme body');
    }
}
