<?php

namespace App\Observers;

use App\Models\ContentEntry;
use BadMethodCallException;
use Illuminate\Support\Facades\Cache;

class ContentEntryObserver
{
    public function saved(ContentEntry $entry): void
    {
        $this->flush($entry);
    }

    public function deleted(ContentEntry $entry): void
    {
        $this->flush($entry);
    }

    public function restored(ContentEntry $entry): void
    {
        $this->flush($entry);
    }

    private function flush(ContentEntry $entry): void
    {
        $entry->loadMissing('type');

        try {
            Cache::tags([
                'content',
                "entry:{$entry->uuid}",
                "locale:{$entry->locale}",
                "type:{$entry->type?->key}",
            ])->flush();
        } catch (BadMethodCallException) {
            Cache::flush();
        }
    }
}
