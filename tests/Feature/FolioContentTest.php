<?php

namespace Tests\Feature;

use App\Actions\FieldWriter;
use App\Actions\Media\MediaIngestor;
use App\Actions\RevisionRestorer;
use App\Blocks\BlockRenderer;
use App\Import\WpContentTransformer;
use App\Models\ContentEntry;
use App\Models\ContentType;
use App\Models\Media;
use App\Models\Revision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FolioContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_field_writer_stores_values_in_typed_columns(): void
    {
        $type = ContentType::query()->create([
            'key' => 'product',
            'label' => 'Product',
            'label_plural' => 'Products',
            'field_schema' => [[
                'key' => 'price',
                'label' => 'Price',
                'type' => 'decimal',
                'store' => 'value_decimal',
                'filterable' => true,
            ]],
            'supports' => [],
        ]);

        $entry = ContentEntry::query()->create([
            'content_type_id' => $type->id,
            'slug' => 'demo',
            'title' => 'Demo',
            'status' => 'draft',
        ]);

        app(FieldWriter::class)->save($entry, ['price' => '42.50']);

        $value = $entry->fieldValues()->firstOrFail();

        $this->assertSame('price', $value->field_key);
        $this->assertSame('42.5000', $value->value_decimal);
        $this->assertNull($value->value_string);
    }

    public function test_unknown_wordpress_markup_round_trips_as_raw_html(): void
    {
        $blocks = app(WpContentTransformer::class)->toBlocks('<div data-legacy="1">Legacy</div>');
        $html = app(BlockRenderer::class)->renderMany($blocks);

        $this->assertSame('raw_html', $blocks[0]['type']);
        $this->assertStringContainsString('data-legacy="1"', (string) $html);
    }

    public function test_signed_preview_renders_draft_content(): void
    {
        $type = ContentType::query()->create([
            'key' => 'page',
            'label' => 'Page',
            'label_plural' => 'Pages',
            'route_pattern' => '/{slug}',
            'field_schema' => [],
            'supports' => ['revisions'],
        ]);

        $entry = ContentEntry::query()->create([
            'content_type_id' => $type->id,
            'slug' => 'draft-page',
            'title' => 'Draft Page',
            'status' => 'draft',
            'body_blocks' => [[
                'id' => 'b1',
                'type' => 'paragraph',
                'attrs' => [],
                'content' => 'Preview body',
            ]],
        ]);

        $this->get("/preview/{$entry->uuid}")->assertForbidden();

        $url = URL::temporarySignedRoute('content.preview', now()->addMinutes(5), [
            'entry' => $entry->uuid,
        ]);

        $this->get($url)
            ->assertOk()
            ->assertSee('Draft Page')
            ->assertSee('Preview body');
    }

    public function test_wordpress_connection_write_host_is_deliberately_dead(): void
    {
        $writeConfig = config('database.connections.wordpress.write');

        $this->assertSame('127.0.0.1', $writeConfig['host']);
        $this->assertSame(1, $writeConfig['port']);
    }

    public function test_revision_restore_creates_new_draft_without_overwriting_current_entry(): void
    {
        $type = ContentType::query()->create([
            'key' => 'product',
            'label' => 'Product',
            'label_plural' => 'Products',
            'field_schema' => [[
                'key' => 'price',
                'label' => 'Price',
                'type' => 'decimal',
                'store' => 'value_decimal',
            ]],
            'supports' => ['revisions'],
        ]);

        $entry = ContentEntry::query()->create([
            'content_type_id' => $type->id,
            'slug' => 'current-product',
            'title' => 'Current Product',
            'status' => 'published',
            'published_at' => now(),
            'body_blocks' => [['id' => 'b1', 'type' => 'paragraph', 'attrs' => [], 'content' => 'Current']],
        ]);
        app(FieldWriter::class)->save($entry, ['price' => '99.00']);

        $revision = Revision::query()->create([
            'content_entry_id' => $entry->id,
            'snapshot' => [
                'entry' => [
                    'title' => 'Old Product',
                    'slug' => 'old-product',
                    'status' => 'published',
                    'body_blocks' => [['id' => 'b1', 'type' => 'paragraph', 'attrs' => [], 'content' => 'Old']],
                    'seo' => ['title' => 'Old SEO'],
                ],
                'fields' => [
                    'price' => ['field_key' => 'price', 'value_decimal' => '42.5000'],
                ],
            ],
        ]);

        $draft = app(RevisionRestorer::class)->restoreToDraft($revision);

        $entry->refresh();

        $this->assertSame('Current Product', $entry->title);
        $this->assertSame('published', $entry->status);
        $this->assertSame('Old Product (restored)', $draft->title);
        $this->assertSame('draft', $draft->status);
        $this->assertSame('42.5000', $draft->fieldValues()->firstOrFail()->value_decimal);
        $this->assertStringStartsWith('old-product-restored-', $draft->slug);
    }

    public function test_api_filters_use_registered_filterable_fields_with_operators(): void
    {
        $type = ContentType::query()->create([
            'key' => 'product',
            'label' => 'Product',
            'label_plural' => 'Products',
            'field_schema' => [[
                'key' => 'price',
                'label' => 'Price',
                'type' => 'decimal',
                'store' => 'value_decimal',
                'filterable' => true,
            ]],
            'supports' => [],
        ]);

        $cheap = ContentEntry::query()->create([
            'content_type_id' => $type->id,
            'slug' => 'cheap',
            'title' => 'Cheap',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $expensive = ContentEntry::query()->create([
            'content_type_id' => $type->id,
            'slug' => 'expensive',
            'title' => 'Expensive',
            'status' => 'published',
            'published_at' => now(),
        ]);

        app(FieldWriter::class)->save($cheap, ['price' => '10.00']);
        app(FieldWriter::class)->save($expensive, ['price' => '100.00']);

        $this->getJson('/api/product?filter[price][gt]=50')
            ->assertOk()
            ->assertJsonPath('data.data.0.attributes.title', 'Expensive')
            ->assertJsonCount(1, 'data.data');

        $this->getJson('/api/product?filter[unknown]=value')
            ->assertUnprocessable();
    }

    public function test_media_ingestor_records_image_metadata_and_variants(): void
    {
        Storage::fake('public');

        $media = app(MediaIngestor::class)->ingest(
            UploadedFile::fake()->image('hero.jpg', 2000, 1000),
            'public',
        );

        $media->refresh();

        $this->assertSame('image/jpeg', $media->mime);
        $this->assertSame(2000, $media->width);
        $this->assertSame(1000, $media->height);
        $this->assertNotEmpty($media->variants);

        foreach ($media->variants as $variant) {
            Storage::disk('public')->assertExists($variant['path']);
        }
    }

    public function test_media_upload_endpoint_requires_sanctum_authentication(): void
    {
        Storage::fake('public');

        $this->postJson('/api/media', [
            'file' => UploadedFile::fake()->image('hero.jpg', 1200, 800),
            'disk' => 'public',
        ])->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/media', [
            'file' => UploadedFile::fake()->image('hero.jpg', 1200, 800),
            'disk' => 'public',
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'media');

        $this->assertSame(1, Media::query()->count());
    }
}
