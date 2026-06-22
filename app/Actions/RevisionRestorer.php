<?php

namespace App\Actions;

use App\Models\ContentEntry;
use App\Models\Revision;
use Illuminate\Support\Str;

class RevisionRestorer
{
    public function restoreToDraft(Revision $revision): ContentEntry
    {
        $revision->loadMissing('entry.type');

        $entrySnapshot = $revision->snapshot['entry'] ?? [];
        $fieldSnapshot = $revision->snapshot['fields'] ?? [];

        $draft = ContentEntry::query()->create([
            'content_type_id' => $revision->entry->content_type_id,
            'parent_id' => $revision->entry->parent_id,
            'translation_group' => $revision->entry->translation_group,
            'locale' => $revision->entry->locale,
            'title' => ($entrySnapshot['title'] ?? $revision->entry->title).' (restored)',
            'slug' => $this->restoredSlug($entrySnapshot['slug'] ?? $revision->entry->slug, $revision),
            'status' => 'draft',
            'body_blocks' => $entrySnapshot['body_blocks'] ?? [],
            'seo' => $entrySnapshot['seo'] ?? null,
            'published_at' => null,
        ]);

        app(FieldWriter::class)->save($draft, $this->extractFieldInput($fieldSnapshot));

        return $draft;
    }

    private function restoredSlug(string $slug, Revision $revision): string
    {
        return Str::limit(Str::slug($slug).'-restored-'.$revision->id, 255, '');
    }

    private function extractFieldInput(array $fields): array
    {
        $input = [];

        foreach ($fields as $key => $snapshot) {
            if (! is_array($snapshot)) {
                $input[$key] = $snapshot;
                continue;
            }

            foreach (['value_string', 'value_int', 'value_decimal', 'value_date', 'value_json'] as $column) {
                if (array_key_exists($column, $snapshot) && $snapshot[$column] !== null) {
                    $input[$key] = $snapshot[$column];
                    break;
                }
            }
        }

        return $input;
    }
}
