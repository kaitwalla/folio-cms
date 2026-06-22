<?php

namespace App\Models;

use App\Exceptions\UnknownFieldException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentType extends Model
{
    protected $fillable = [
        'key',
        'label',
        'label_plural',
        'is_routable',
        'route_pattern',
        'supports',
        'field_schema',
        'is_hierarchical',
    ];

    protected $casts = [
        'is_routable' => 'boolean',
        'supports' => 'array',
        'field_schema' => 'array',
        'is_hierarchical' => 'boolean',
    ];

    public function entries(): HasMany
    {
        return $this->hasMany(ContentEntry::class);
    }

    public function fieldDef(string $key): array
    {
        foreach ($this->field_schema ?? [] as $field) {
            if (($field['key'] ?? null) === $key) {
                return $field;
            }
        }

        throw new UnknownFieldException("{$this->key}.{$key}");
    }

    public function supports(string $capability): bool
    {
        return in_array($capability, $this->supports ?? [], true);
    }

    public function filterableFields(): array
    {
        return array_values(array_filter(
            $this->field_schema ?? [],
            fn (array $field): bool => (bool) ($field['filterable'] ?? false),
        ));
    }
}
