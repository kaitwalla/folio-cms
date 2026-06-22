<?php

namespace App\Filament\Resources\ContentEntryResource\Pages;

use App\Actions\FieldWriter;
use App\Actions\RevisionRestorer;
use App\Filament\Resources\ContentEntryResource;
use App\Models\Revision;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

class EditContentEntry extends EditRecord
{
    protected static string $resource = ContentEntryResource::class;

    private array $fields = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->record->loadMissing(['type', 'fieldValues']);

        $data['fields'] = $this->record->fieldValues
            ->mapWithKeys(fn ($field): array => [
                $field->field_key => $field->value_string
                    ?? $field->value_int
                    ?? $field->value_decimal
                    ?? $field->value_date
                    ?? $field->value_json,
            ])
            ->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->fields = $data['fields'] ?? [];
        unset($data['fields']);

        $this->record->loadMissing(['type', 'fieldValues']);

        if ($this->record->type->supports('revisions')) {
            Revision::query()->create([
                'content_entry_id' => $this->record->id,
                'user_id' => Auth::id(),
                'snapshot' => [
                    'entry' => $this->record->only(['title', 'slug', 'status', 'body_blocks', 'seo']),
                    'fields' => $this->record->fieldValues->keyBy('field_key')->toArray(),
                ],
            ]);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        app(FieldWriter::class)->save($this->record, $this->fields);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('preview')
                ->url(fn (): string => URL::temporarySignedRoute(
                    'content.preview',
                    now()->addMinutes(30),
                    ['entry' => $this->record->uuid],
                ))
                ->openUrlInNewTab(),
            Actions\Action::make('restoreRevision')
                ->label('Restore revision')
                ->form([
                    Select::make('revision_id')
                        ->label('Revision')
                        ->options(fn (): array => $this->record->revisions()
                            ->latest()
                            ->limit(25)
                            ->get()
                            ->mapWithKeys(fn (Revision $revision): array => [
                                $revision->id => $revision->created_at->toDateTimeString(),
                            ])
                            ->all())
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $revision = Revision::query()
                        ->where('content_entry_id', $this->record->id)
                        ->findOrFail($data['revision_id']);

                    $draft = app(RevisionRestorer::class)->restoreToDraft($revision);

                    $this->redirect(ContentEntryResource::getUrl('edit', ['record' => $draft]));
                })
                ->visible(fn (): bool => $this->record->revisions()->exists()),
            Actions\DeleteAction::make(),
            Actions\RestoreAction::make(),
            Actions\ForceDeleteAction::make()->requiresConfirmation(),
        ];
    }
}
