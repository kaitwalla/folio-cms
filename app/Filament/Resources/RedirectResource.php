<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RedirectResource\Pages;
use App\Models\Redirect;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-turn-down-right';

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('from')
                ->helperText('Path only, beginning with /.')
                ->required()
                ->startsWith('/')
                ->maxLength(255),
            TextInput::make('to')->required()->maxLength(255),
            Select::make('status')
                ->options([301 => '301', 302 => '302', 307 => '307', 308 => '308'])
                ->required()
                ->default(301),
            TextInput::make('source')->required()->default('manual')->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from')->searchable()->sortable(),
                TextColumn::make('to')->searchable(),
                TextColumn::make('status')->sortable(),
                TextColumn::make('source')->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()->requiresConfirmation(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRedirects::route('/'),
            'create' => Pages\CreateRedirect::route('/create'),
            'edit' => Pages\EditRedirect::route('/{record}/edit'),
        ];
    }
}
