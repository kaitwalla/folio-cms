<?php

namespace Tests\Feature;

use App\Blocks\BlockRenderer;
use App\Folio\Folio;
use App\Models\ContentEntry;
use App\Models\ContentType;
use App\Models\Navigation;
use App\Support\FieldTypes;
use App\Theming\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Fixtures\TestFolioPlugin;
use Tests\TestCase;

class FolioPluginThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_plugins_register_blocks_and_field_types_through_folio_registry(): void
    {
        app(Folio::class)->plugin(TestFolioPlugin::class);

        $html = app(BlockRenderer::class)->render([
            'type' => 'plugin_card',
            'content' => 'Plugin content',
        ]);

        $this->assertSame('value_decimal', FieldTypes::store('rating'));
        $this->assertSame('float', FieldTypes::cast('rating'));
        $this->assertSame('<section class="plugin-card">Plugin content</section>', $html);
    }

    public function test_active_child_theme_overrides_parent_and_falls_back_to_parent_block_views(): void
    {
        $base = storage_path('framework/testing/themes/'.Str::uuid());
        $parent = "{$base}/parent";
        $child = "{$base}/child";

        mkdir("{$parent}/content", 0777, true);
        mkdir("{$parent}/blocks", 0777, true);
        mkdir("{$child}/content", 0777, true);

        file_put_contents("{$parent}/content/default.blade.php", 'Parent {{ $entry->title }} {!! $html !!}');
        file_put_contents("{$parent}/blocks/paragraph.blade.php", '<p class="parent-block">{{ $block["content"] ?? "" }}</p>');
        file_put_contents("{$child}/content/default.blade.php", 'Child {{ $entry->title }} {!! $html !!}');

        $themes = app(ThemeManager::class);
        $themes->register('parent', $parent);
        $themes->register('child', $child, 'parent');
        $themes->boot('child');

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
            'slug' => 'theme-entry',
            'title' => 'Theme Entry',
            'status' => 'published',
            'published_at' => now(),
            'body_blocks' => [[
                'type' => 'paragraph',
                'content' => 'Themed paragraph',
            ]],
        ]);

        $this->get('/theme-entry')
            ->assertOk()
            ->assertSee('Child Theme Entry', false)
            ->assertSee('<p class="parent-block">Themed paragraph</p>', false)
            ->assertDontSee('Parent Theme Entry', false);
    }

    public function test_folio_manuscript_theme_renders_editorial_layout_with_primary_navigation(): void
    {
        $themes = app(ThemeManager::class);
        $themes->register('folio-manuscript', resource_path('themes/folio-manuscript'));
        $themes->boot('folio-manuscript');

        $type = ContentType::query()->create([
            'key' => 'page',
            'label' => 'Page',
            'label_plural' => 'Pages',
            'is_routable' => true,
            'route_pattern' => '/{slug}',
            'field_schema' => [],
            'supports' => [],
        ]);

        $navigation = Navigation::query()->create([
            'key' => 'primary',
            'label' => 'Primary',
        ]);

        $navigation->items()->create([
            'label' => 'Journal',
            'url' => '/journal',
        ]);

        ContentEntry::query()->create([
            'content_type_id' => $type->id,
            'slug' => 'manuscript-entry',
            'title' => 'A Confident Manuscript',
            'status' => 'published',
            'published_at' => now(),
            'seo' => [
                'title' => 'Editorial SEO Title',
                'description' => 'A concise editorial description.',
            ],
            'body_blocks' => [
                [
                    'type' => 'heading',
                    'attrs' => ['level' => 2],
                    'content' => 'Opening Argument',
                ],
                [
                    'type' => 'paragraph',
                    'content' => 'Themed paragraph',
                ],
                [
                    'type' => 'quote',
                    'attrs' => ['citation' => 'The Editor'],
                    'content' => 'High contrast quote',
                ],
                [
                    'type' => 'code',
                    'attrs' => ['language' => 'php'],
                    'content' => '<?php echo "folio";',
                ],
            ],
        ]);

        $this->get('/manuscript-entry')
            ->assertOk()
            ->assertSee('<title>Editorial SEO Title</title>', false)
            ->assertSee('class="site-shell"', false)
            ->assertSee('class="entry-title"', false)
            ->assertSee('A Confident Manuscript')
            ->assertSee('A concise editorial description.')
            ->assertSee('<a href="/journal">Journal</a>', false)
            ->assertSee('<h2>Opening Argument</h2>', false)
            ->assertSee('<p>Themed paragraph</p>', false)
            ->assertSee('<blockquote><p>High contrast quote</p><footer>The Editor</footer></blockquote>', false)
            ->assertSee('<pre><code class="language-php">&lt;?php echo &quot;folio&quot;;</code></pre>', false)
            ->assertSee('--fm-accent: #cd2653', false);
    }

    public function test_folio_ledger_theme_renders_as_the_default_editorial_theme(): void
    {
        $themes = app(ThemeManager::class);
        $themes->register('folio-ledger', resource_path('themes/folio-ledger'));
        $themes->boot('folio-ledger');

        $type = ContentType::query()->create([
            'key' => 'article',
            'label' => 'Article',
            'label_plural' => 'Articles',
            'is_routable' => true,
            'route_pattern' => '/{slug}',
            'field_schema' => [],
            'supports' => [],
        ]);

        $navigation = Navigation::query()->create([
            'key' => 'primary',
            'label' => 'Primary',
        ]);

        $navigation->items()->create([
            'label' => 'Studio',
            'url' => '/studio',
        ]);

        ContentEntry::query()->create([
            'content_type_id' => $type->id,
            'slug' => 'ledger-entry',
            'title' => 'Ledger Entry',
            'status' => 'published',
            'published_at' => now(),
            'seo' => [
                'title' => 'Ledger SEO Title',
                'description' => 'A flexible Folio default.',
            ],
            'body_blocks' => [
                [
                    'type' => 'heading',
                    'attrs' => ['level' => 2],
                    'content' => 'Flexible Heading',
                ],
                [
                    'type' => 'paragraph',
                    'content' => 'Default themed paragraph',
                ],
                [
                    'type' => 'quote',
                    'attrs' => ['citation' => 'Ledger'],
                    'content' => 'A versatile quote.',
                ],
            ],
        ]);

        $this->get('/ledger-entry')
            ->assertOk()
            ->assertSee('<title>Ledger SEO Title</title>', false)
            ->assertSee('class="site-shell"', false)
            ->assertSee('class="entry-title"', false)
            ->assertSee('Ledger Entry')
            ->assertSee('A flexible Folio default.')
            ->assertSee('<a href="/studio">Studio</a>', false)
            ->assertSee('<h2>Flexible Heading</h2>', false)
            ->assertSee('<p>Default themed paragraph</p>', false)
            ->assertSee('<blockquote><p>A versatile quote.</p><footer>Ledger</footer></blockquote>', false)
            ->assertSee('--folio-accent: #3858e9', false);
    }

    public function test_folio_quarto_theme_renders_default_content_and_primary_navigation(): void
    {
        $themes = app(ThemeManager::class);
        $themes->register('folio-quarto', resource_path('themes/folio-quarto'));
        $themes->boot('folio-quarto');

        $type = ContentType::query()->create([
            'key' => 'page',
            'label' => 'Page',
            'label_plural' => 'Pages',
            'is_routable' => true,
            'route_pattern' => '/{slug}',
            'field_schema' => [],
            'supports' => [],
        ]);

        $navigation = Navigation::query()->create([
            'key' => 'primary',
            'label' => 'Primary',
        ]);

        $navigation->items()->create([
            'label' => 'Archive',
            'url' => '/archive',
        ]);

        ContentEntry::query()->create([
            'content_type_id' => $type->id,
            'slug' => 'quarto-entry',
            'title' => 'Quarto Entry',
            'status' => 'published',
            'published_at' => now(),
            'seo' => [
                'title' => 'Quarto SEO Title',
                'description' => 'A calm editorial page.',
            ],
            'body_blocks' => [
                [
                    'type' => 'heading',
                    'attrs' => ['level' => 2],
                    'content' => 'Editorial Heading',
                ],
                [
                    'type' => 'paragraph',
                    'content' => 'Themed paragraph',
                ],
                [
                    'type' => 'quote',
                    'attrs' => ['citation' => 'Folio'],
                    'content' => 'A quiet pull quote.',
                ],
                [
                    'type' => 'code',
                    'attrs' => ['language' => 'php'],
                    'content' => 'echo "folio";',
                ],
            ],
        ]);

        $this->get('/quarto-entry')
            ->assertOk()
            ->assertSee('<title>Quarto SEO Title</title>', false)
            ->assertSee('class="folio-site"', false)
            ->assertSee('class="folio-title"', false)
            ->assertSee('Quarto Entry')
            ->assertSee('A calm editorial page.')
            ->assertSee('<a href="/archive">Archive</a>', false)
            ->assertSee('<h2>Editorial Heading</h2>', false)
            ->assertSee('<p>Themed paragraph</p>', false)
            ->assertSee('<blockquote><p>A quiet pull quote.</p><footer>Folio</footer></blockquote>', false)
            ->assertSee('<pre><code class="language-php">echo &quot;folio&quot;;</code></pre>', false)
            ->assertSee('--folio-bg: #f7f8f7', false);
    }
}
