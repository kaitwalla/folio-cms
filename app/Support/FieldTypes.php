<?php

namespace App\Support;

use InvalidArgumentException;

final class FieldTypes
{
    public const MAP = [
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

    public static function store(string $type): string
    {
        return self::definition($type)['store'];
    }

    public static function cast(string $type): string
    {
        return self::definition($type)['cast'];
    }

    public static function definition(string $type): array
    {
        return self::MAP[$type] ?? throw new InvalidArgumentException("Unknown field type {$type}");
    }
}
