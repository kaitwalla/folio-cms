<?php

namespace App\Fields;

use InvalidArgumentException;

class FieldTypeRegistry
{
    /** @var array<string, array{store: string, cast: string}> */
    private array $definitions = [
        'text' => ['store' => 'value_string', 'cast' => 'string'],
        'slug' => ['store' => 'value_string', 'cast' => 'string'],
        'email' => ['store' => 'value_string', 'cast' => 'string'],
        'url' => ['store' => 'value_string', 'cast' => 'string'],
        'select' => ['store' => 'value_string', 'cast' => 'string'],
        'integer' => ['store' => 'value_int', 'cast' => 'int'],
        'boolean' => ['store' => 'value_int', 'cast' => 'bool'],
        'relation_id' => ['store' => 'value_int', 'cast' => 'int'],
        'decimal' => ['store' => 'value_decimal', 'cast' => 'float'],
        'date' => ['store' => 'value_date', 'cast' => 'datetime'],
        'datetime' => ['store' => 'value_date', 'cast' => 'datetime'],
        'richtext' => ['store' => 'value_json', 'cast' => 'array'],
        'repeater' => ['store' => 'value_json', 'cast' => 'array'],
        'media_ref' => ['store' => 'value_json', 'cast' => 'array'],
        'json' => ['store' => 'value_json', 'cast' => 'array'],
    ];

    /**
     * @param  array{store?: string, cast?: string}  $definition
     */
    public function register(string $type, array $definition): void
    {
        if (($definition['store'] ?? '') === '' || ($definition['cast'] ?? '') === '') {
            throw new InvalidArgumentException("Field type {$type} must define store and cast values");
        }

        $this->definitions[$type] = [
            'store' => $definition['store'],
            'cast' => $definition['cast'],
        ];
    }

    public function store(string $type): string
    {
        return $this->definition($type)['store'];
    }

    public function cast(string $type): string
    {
        return $this->definition($type)['cast'];
    }

    /**
     * @return array{store: string, cast: string}
     */
    public function definition(string $type): array
    {
        return $this->definitions[$type] ?? throw new InvalidArgumentException("Unknown field type {$type}");
    }

    /**
     * @return array<string, array{store: string, cast: string}>
     */
    public function all(): array
    {
        return $this->definitions;
    }
}
