<?php

namespace App\Http\Controllers\Api;

use App\Blocks\BlockSerializer;
use App\Http\Controllers\Controller;
use App\Models\ContentEntry;
use App\Models\ContentType;
use App\Support\FieldFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentEntryController extends Controller
{
    public function __construct(private FieldFilter $filters)
    {
    }

    public function index(Request $request, string $type, BlockSerializer $blocks): JsonResponse
    {
        $contentType = ContentType::query()
            ->where('key', $type)
            ->where('is_routable', true)
            ->firstOrFail();

        $entries = ContentEntry::query()
            ->with(['type', 'fieldValues'])
            ->where('content_type_id', $contentType->id)
            ->published();

        $this->filters->apply($entries, $contentType->filterableFields(), $request);

        return response()->json([
            'data' => $entries->paginate((int) $request->integer('per_page', 15))
                ->through(fn (ContentEntry $entry): array => $this->serialize($entry, $blocks)),
        ]);
    }

    public function show(string $type, string $uuid, BlockSerializer $blocks): JsonResponse
    {
        $contentType = ContentType::query()
            ->where('key', $type)
            ->where('is_routable', true)
            ->firstOrFail();

        $entry = ContentEntry::query()
            ->with(['type', 'fieldValues'])
            ->where('content_type_id', $contentType->id)
            ->where('uuid', $uuid)
            ->published()
            ->firstOrFail();

        return response()->json(['data' => $this->serialize($entry, $blocks)]);
    }

    private function serialize(ContentEntry $entry, BlockSerializer $blocks): array
    {
        return [
            'type' => 'content_entries',
            'id' => $entry->uuid,
            'attributes' => [
                'title' => $entry->title,
                'slug' => $entry->slug,
                'content_type' => $entry->type->key,
                'status' => $entry->status,
                'locale' => $entry->locale,
                'published_at' => $entry->published_at?->toISOString(),
                'seo' => $entry->seo,
                'body_blocks' => $blocks->many($entry->body_blocks ?? []),
                'fields' => $entry->fieldValues->mapWithKeys(fn ($field) => [
                    $field->field_key => $field->value_string
                        ?? $field->value_int
                        ?? $field->value_decimal
                        ?? $field->value_date
                        ?? $field->value_json,
                ]),
            ],
        ];
    }
}
