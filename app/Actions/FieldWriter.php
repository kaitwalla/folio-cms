<?php

namespace App\Actions;

use App\Models\ContentEntry;
use App\Models\FieldValue;
use App\Support\FieldTypes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FieldWriter
{
    public function save(ContentEntry $entry, array $input): void
    {
        $entry->loadMissing('type');

        DB::transaction(function () use ($entry, $input): void {
            foreach ($entry->type->field_schema as $definition) {
                $key = $definition['key'];

                if (! array_key_exists($key, $input)) {
                    continue;
                }

                $store = FieldTypes::store($definition['type']);
                $payload = [
                    'value_string' => null,
                    'value_int' => null,
                    'value_decimal' => null,
                    'value_date' => null,
                    'value_json' => null,
                    $store => $this->coerce($definition['type'], $input[$key]),
                ];

                FieldValue::updateOrCreate(
                    ['content_entry_id' => $entry->id, 'field_key' => $key],
                    $payload,
                );
            }
        });
    }

    private function coerce(string $type, mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match (FieldTypes::cast($type)) {
            'string' => (string) $value,
            'int' => (int) $value,
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
            'float' => (float) $value,
            'datetime' => Carbon::parse($value),
            'array' => is_array($value) ? $value : ['value' => $value],
            default => $value,
        };
    }
}
