<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContentEntryResource\Pages;
use App\Models\ContentEntry;
use App\Models\ContentType;
use App\Support\FieldSchemaCompiler;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ContentEntryResource extends Resource
{
    protected static ?string $model = ContentEntry::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Section::make('Entry')->schema([
                Grid::make(2)->schema([
                    Select::make('content_type_id')
                        ->label('Content type')
                        ->relationship('type', 'label')
                        ->required()
                        ->live(),
                    Select::make('status')
                        ->options([
                            'draft' => 'Draft',
                            'scheduled' => 'Scheduled',
                            'published' => 'Published',
                            'archived' => 'Archived',
                        ])
                        ->required(),
                    TextInput::make('title')->required()->maxLength(255),
                    TextInput::make('slug')->required()->maxLength(255),
                    DateTimePicker::make('published_at'),
                    TextInput::make('locale')->required()->maxLength(12)->default('en'),
                ]),
                KeyValue::make('seo')->label('SEO'),
            ]),
            Section::make('Fields')
                ->schema(fn ($get): array => FieldSchemaCompiler::toFilament(
                    ContentType::query()->find($get('content_type_id')),
                )),
            Section::make('Body')->schema([
                Builder::make('body_blocks')
                    ->blocks(self::bodyBlocks())
                    ->collapsible()
                    ->default([]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('type.label')->label('Type')->sortable(),
                TextColumn::make('published_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('content_type_id')->relationship('type', 'label'),
                TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
                Tables\Actions\ForceDeleteAction::make()->requiresConfirmation(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make()->requiresConfirmation(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): EloquentBuilder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([
            SoftDeletingScope::class,
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContentEntries::route('/'),
            'create' => Pages\CreateContentEntry::route('/create'),
            'edit' => Pages\EditContentEntry::route('/{record}/edit'),
        ];
    }

    private static function bodyBlocks(): array
    {
        return [
            Block::make('paragraph')->schema([Textarea::make('content')->required()]),
            Block::make('heading')->schema([
                TextInput::make('attrs.level')->numeric()->minValue(1)->maxValue(6)->default(2),
                TextInput::make('content')->required(),
            ]),
            Block::make('image')->schema([
                TextInput::make('attrs.media_uuid')->label('Media UUID')->required(),
                TextInput::make('attrs.caption')->label('Caption'),
            ]),
            Block::make('gallery')->schema([KeyValue::make('attrs.items')->label('Items')]),
            Block::make('embed')->schema([TextInput::make('attrs.url')->url()->required()]),
            Block::make('callout')->schema([
                TextInput::make('attrs.tone')->default('note'),
                Textarea::make('content')->required(),
            ]),
            Block::make('columns')->schema([KeyValue::make('content')]),
            Block::make('code')->schema([
                TextInput::make('attrs.language'),
                Textarea::make('content')->required(),
            ]),
            Block::make('quote')->schema([
                Textarea::make('content')->required(),
                TextInput::make('attrs.citation'),
            ]),
            Block::make('list')->schema([KeyValue::make('content')]),
            Block::make('pattern_ref')->schema([TextInput::make('attrs.key')->required()]),
            Block::make('raw_html')->schema([RichEditor::make('content')]),
        ];
    }
}
