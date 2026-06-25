<?php

namespace Tests\Feature;

use App\Blocks\BlockRenderer;
use App\Folio\Folio;
use App\Models\ContentEntry;
use App\Models\ContentType;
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
}
