<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContentTypeResource\Pages;
use App\Models\ContentType;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContentTypeResource extends Resource
{
    protected static ?string $model = ContentType::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make('Registry')->schema([
                TextInput::make('key')->required()->maxLength(255),
                TextInput::make('label')->required()->maxLength(255),
                TextInput::make('label_plural')->required()->maxLength(255),
                Toggle::make('is_routable')->default(true),
                TextInput::make('route_pattern')->placeholder('/blog/{slug}'),
                Toggle::make('is_hierarchical'),
                TagsInput::make('supports'),
            ])->columns(2),
            Section::make('Fields')->schema([
                Repeater::make('field_schema')
                    ->schema([
                        TextInput::make('key')->required(),
                        TextInput::make('label')->required(),
                        TextInput::make('type')->required(),
                        TextInput::make('store')->required(),
                        Toggle::make('required'),
                        Toggle::make('filterable'),
                        TagsInput::make('rules'),
                        KeyValue::make('config'),
                    ])
                    ->default([]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->searchable()->sortable(),
                TextColumn::make('label')->searchable()->sortable(),
                TextColumn::make('route_pattern'),
                IconColumn::make('is_routable')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContentTypes::route('/'),
            'create' => Pages\CreateContentType::route('/create'),
            'edit' => Pages\EditContentType::route('/{record}/edit'),
        ];
    }
}
