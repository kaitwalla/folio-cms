<?php

namespace App\Console\Commands;

use App\Models\ContentEntry;
use Illuminate\Console\Command;

class PublishScheduledEntries extends Command
{
    protected $signature = 'folio:publish-scheduled';

    protected $description = 'Publish scheduled content entries whose publish time has arrived.';

    public function handle(): int
    {
        $count = ContentEntry::query()
            ->where('status', 'scheduled')
            ->where('published_at', '<=', now())
            ->update(['status' => 'published']);

        $this->components->info("Published {$count} scheduled entries.");

        return self::SUCCESS;
    }
}
