<?php

namespace App\Filament\Resources\ContentEntryResource\Pages;

use App\Actions\FieldWriter;
use App\Filament\Resources\ContentEntryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateContentEntry extends CreateRecord
{
    protected static string $resource = ContentEntryResource::class;

    private array $fields = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->fields = $data['fields'] ?? [];
        unset($data['fields']);

        return $data;
    }

    protected function afterCreate(): void
    {
        app(FieldWriter::class)->save($this->record, $this->fields);
    }
}
