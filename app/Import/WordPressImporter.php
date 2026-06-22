<?php

namespace App\Import;

use App\Actions\FieldWriter;
use App\Models\ContentEntry;
use App\Models\ContentType;
use App\Models\ImportMap;
use App\Models\Redirect;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WordPressImporter
{
    public function __construct(
        private FieldWriter $fields,
        private WpContentTransformer $transformer,
    ) {
    }

    public function profile(?string $since = null): array
    {
        return [
            'post_types' => $this->wpTable('posts')
                ->when($since, fn ($query) => $query->where('post_modified_gmt', '>=', $since))
                ->select('post_type', DB::raw('count(*) as total'))
                ->groupBy('post_type')
                ->orderBy('post_type')
                ->get(),
            'meta_keys' => $this->wpTable('postmeta')
                ->select('meta_key', DB::raw('count(*) as total'))
                ->groupBy('meta_key')
                ->orderByDesc('total')
                ->limit(500)
                ->get(),
            'taxonomies' => $this->wpTable('term_taxonomy')
                ->select('taxonomy', DB::raw('count(*) as total'))
                ->groupBy('taxonomy')
                ->orderBy('taxonomy')
                ->get(),
        ];
    }

    public function dryRun(array $map, ?string $since = null): array
    {
        $posts = $this->sourcePosts($since)->get();

        return [
            'posts_seen' => $posts->count(),
            'planned_entries' => $posts->filter(fn ($row): bool => isset($map['post_types'][$row->post_type]))->count(),
            'unmapped_post_types' => $posts->pluck('post_type')->unique()->reject(fn (string $type): bool => isset($map['post_types'][$type]))->values(),
            'planned_redirects' => $posts->filter(fn ($row): bool => $this->expectedRedirect($row, $map) !== null)->count(),
        ];
    }

    public function execute(array $map, ?string $since = null): array
    {
        $counts = ['entries' => 0, 'redirects' => 0, 'skipped' => 0];

        $this->sourcePosts($since)->orderBy('ID')->chunkById(500, function (Collection $rows) use ($map, &$counts): void {
            DB::transaction(function () use ($rows, $map, &$counts): void {
                foreach ($rows as $row) {
                    $mapping = $map['post_types'][$row->post_type] ?? null;

                    if (! $mapping) {
                        $counts['skipped']++;
                        continue;
                    }

                    $type = ContentType::query()->firstOrCreate(
                        ['key' => $mapping['content_type']],
                        [
                            'label' => Str::headline($mapping['content_type']),
                            'label_plural' => Str::headline(Str::plural($mapping['content_type'])),
                            'route_pattern' => '/'.$mapping['content_type'].'/{slug}',
                            'supports' => ['revisions', 'taxonomy', 'seo'],
                            'field_schema' => [],
                        ],
                    );

                    $entry = $this->upsertEntry($row, $type);
                    $this->writeMappedMeta($entry, (int) $row->ID, $map);
                    $this->mapSource((int) $row->ID, $entry);
                    $counts['entries']++;

                    if ($redirect = $this->expectedRedirect($row, $map)) {
                        Redirect::query()->updateOrCreate(
                            ['from' => $redirect['from']],
                            ['to' => $redirect['to'], 'status' => 301, 'source' => 'wp-import'],
                        );
                        $counts['redirects']++;
                    }
                }
            });
        }, 'ID');

        return $counts;
    }

    public function validate(): array
    {
        return [
            'mapped_entries' => ImportMap::query()
                ->where('source', 'wp')
                ->where('target_type', ContentEntry::class)
                ->count(),
            'wp_redirects' => Redirect::query()->where('source', 'wp-import')->count(),
        ];
    }

    private function sourcePosts(?string $since = null)
    {
        return $this->wpTable('posts')
            ->whereIn('post_status', ['publish', 'draft', 'pending', 'private'])
            ->whereNotIn('post_type', ['revision', 'nav_menu_item', 'attachment'])
            ->when($since, fn ($query) => $query->where('post_modified_gmt', '>=', $since));
    }

    private function wpTable(string $table)
    {
        return DB::connection('wordpress')->table($table);
    }

    private function upsertEntry(object $row, ContentType $type): ContentEntry
    {
        $status = match ($row->post_status) {
            'publish' => 'published',
            'future' => 'scheduled',
            default => 'draft',
        };

        $mapped = ImportMap::query()
            ->where('source', 'wp')
            ->where('source_id', $row->ID)
            ->where('target_type', ContentEntry::class)
            ->first();

        $entry = $mapped?->target instanceof ContentEntry ? $mapped->target : new ContentEntry();
        $entry->fill([
            'content_type_id' => $type->id,
            'slug' => $row->post_name ?: Str::slug($row->post_title),
            'title' => $row->post_title ?: '(untitled)',
            'status' => $status,
            'body_blocks' => $this->transformer->toBlocks($row->post_content),
            'published_at' => $row->post_date_gmt ?: null,
            'locale' => 'en',
        ]);
        $entry->save();

        return $entry;
    }

    private function writeMappedMeta(ContentEntry $entry, int $wpId, array $map): void
    {
        $metaMap = $map['meta'] ?? [];

        if ($metaMap === []) {
            return;
        }

        $seo = $entry->seo ?? [];
        $input = $this->wpTable('postmeta')
            ->where('post_id', $wpId)
            ->get()
            ->mapWithKeys(function ($row) use ($metaMap, &$seo): array {
                $target = $metaMap[$row->meta_key] ?? null;

                if (isset($target['seo'])) {
                    $seo[$target['seo']] = $row->meta_value;

                    return [];
                }

                return isset($target['field']) ? [$target['field'] => $row->meta_value] : [];
            })
            ->all();

        $this->fields->save($entry, $input);

        if ($seo !== ($entry->seo ?? [])) {
            $entry->forceFill(['seo' => $seo])->save();
        }
    }

    private function mapSource(int $sourceId, Model $target): void
    {
        DB::table('import_map')->upsert(
            [[
                'source' => 'wp',
                'source_id' => $sourceId,
                'target_type' => $target::class,
                'target_id' => $target->getKey(),
            ]],
            ['source', 'source_id', 'target_type'],
            ['target_id'],
        );
    }

    private function expectedRedirect(object $row, array $map): ?array
    {
        $mapping = $map['post_types'][$row->post_type] ?? null;

        if (! $mapping || ! isset($row->guid)) {
            return null;
        }

        $oldPath = parse_url((string) $row->guid, PHP_URL_PATH);
        $newPath = '/'.$mapping['content_type'].'/'.($row->post_name ?: Str::slug($row->post_title));

        if (! $oldPath || $oldPath === $newPath) {
            return null;
        }

        return ['from' => $oldPath, 'to' => $newPath];
    }
}
