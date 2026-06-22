<?php

namespace App\Models;

use App\Blocks\BlockRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

class ContentEntry extends Model
{
    use HasUuids;
    use Searchable;
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'content_type_id',
        'slug',
        'title',
        'status',
        'author_id',
        'parent_id',
        'body_blocks',
        'seo',
        'published_at',
        'locale',
        'translation_group',
    ];

    protected $casts = [
        'body_blocks' => 'array',
        'seo' => 'array',
        'published_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ContentType::class, 'content_type_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function fieldValues(): HasMany
    {
        return $this->hasMany(FieldValue::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Revision::class);
    }

    public function terms(): MorphToMany
    {
        return $this->morphToMany(Term::class, 'termable');
    }

    public function media(): MorphToMany
    {
        return $this->morphToMany(Media::class, 'mediable')
            ->withPivot(['role', 'position'])
            ->orderBy('position');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->where('published_at', '<=', now());
    }

    public function field(string $key): mixed
    {
        $this->loadMissing(['type', 'fieldValues']);

        $definition = $this->type->fieldDef($key);
        $fieldValue = $this->fieldValues->firstWhere('field_key', $key);

        return $fieldValue?->{$definition['store']};
    }

    public function toSearchableArray(): array
    {
        $this->loadMissing(['type', 'fieldValues']);

        return array_merge([
            'id' => $this->id,
            'uuid' => $this->uuid,
            'title' => $this->title,
            'slug' => $this->slug,
            'type' => $this->type->key,
            'status' => $this->status,
            'body' => app(BlockRenderer::class)->toPlainText($this->body_blocks ?? []),
        ], $this->searchableFields());
    }

    private function searchableFields(): array
    {
        $values = $this->fieldValues->keyBy('field_key');
        $fields = [];

        foreach ($this->type->filterableFields() as $definition) {
            $key = $definition['key'];
            $fields[$key] = $values->get($key)?->{$definition['store']};
        }

        return $fields;
    }
}
