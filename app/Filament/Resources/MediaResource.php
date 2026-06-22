<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MediaResource\Pages;
use App\Models\Media;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make('Asset')->schema([
                TextInput::make('disk')->required()->default('s3'),
                TextInput::make('path')->required(),
                TextInput::make('mime')->required(),
                TextInput::make('size')->numeric()->required(),
                TextInput::make('width')->numeric(),
                TextInput::make('height')->numeric(),
                TextInput::make('alt'),
                KeyValue::make('focal')->label('Focal point'),
                KeyValue::make('variants')->label('Variants'),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('alt')->searchable(),
                TextColumn::make('mime')->sortable(),
                TextColumn::make('disk')->sortable(),
                TextColumn::make('path')->searchable(),
                TextColumn::make('size')->numeric()->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMedia::route('/'),
            'create' => Pages\CreateMedia::route('/create'),
            'edit' => Pages\EditMedia::route('/{record}/edit'),
        ];
    }
}
