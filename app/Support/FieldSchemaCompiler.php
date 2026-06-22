<?php

namespace App\Support;

use App\Models\ContentType;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class FieldSchemaCompiler
{
    public static function toFilament(?ContentType $type): array
    {
        if (! $type) {
            return [];
        }

        return collect($type->field_schema ?? [])
            ->map(fn (array $field) => self::component($field))
            ->all();
    }

    private static function component(array $field)
    {
        $name = 'fields.'.$field['key'];
        $label = $field['label'] ?? str($field['key'])->headline()->toString();
        $required = (bool) ($field['required'] ?? false);

        $component = match ($field['type']) {
            'email' => TextInput::make($name)->email(),
            'url' => TextInput::make($name)->url(),
            'slug' => TextInput::make($name),
            'select' => Select::make($name)->options($field['config']['options'] ?? []),
            'integer', 'decimal', 'relation_id' => TextInput::make($name)->numeric(),
            'boolean' => Toggle::make($name),
            'date', 'datetime' => DateTimePicker::make($name),
            'richtext' => RichEditor::make($name),
            'repeater' => Repeater::make($name)->schema([KeyValue::make('item')]),
            'json', 'media_ref' => KeyValue::make($name),
            default => TextInput::make($name),
        };

        return $component
            ->label($label)
            ->required($required)
            ->rules($field['rules'] ?? []);
    }
}
