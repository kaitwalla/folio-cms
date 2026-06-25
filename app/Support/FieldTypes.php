<?php

namespace App\Support;

use App\Fields\FieldTypeRegistry;

final class FieldTypes
{
    public static function store(string $type): string
    {
        return app(FieldTypeRegistry::class)->store($type);
    }

    public static function cast(string $type): string
    {
        return app(FieldTypeRegistry::class)->cast($type);
    }

    public static function definition(string $type): array
    {
        return app(FieldTypeRegistry::class)->definition($type);
    }
}
