<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BlockResource\Pages;
use App\Models\Block as ReusableBlock;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BlockResource extends Resource
{
    protected static ?string $model = ReusableBlock::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-plus';

    protected static ?string $navigationLabel = 'Reusable blocks';

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('key')->required()->maxLength(255),
            TextInput::make('label')->required()->maxLength(255),
            Builder::make('body_blocks')
                ->blocks([
                    Block::make('paragraph')->schema([TextInput::make('content')->required()]),
                    Block::make('heading')->schema([
                        TextInput::make('attrs.level')->numeric()->minValue(1)->maxValue(6)->default(2),
                        TextInput::make('content')->required(),
                    ]),
                    Block::make('raw_html')->schema([TextInput::make('content')->required()]),
                    Block::make('pattern_ref')->schema([TextInput::make('attrs.key')->required()]),
                    Block::make('data')->schema([KeyValue::make('attrs')]),
                ])
                ->default([]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->searchable()->sortable(),
                TextColumn::make('label')->searchable()->sortable(),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->requiresConfirmation(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBlocks::route('/'),
            'create' => Pages\CreateBlock::route('/create'),
            'edit' => Pages\EditBlock::route('/{record}/edit'),
        ];
    }
}
