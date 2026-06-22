<?php

namespace App\Console\Commands;

use App\Import\WordPressImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ImportWordPress extends Command
{
    protected $signature = 'folio:import-wp
        {--source=db : Import source: db or wxr}
        {--file= : WXR file path or mapping JSON path when --map is omitted}
        {--map= : Mapping JSON path}
        {--dry-run : Build planned writes without mutating Folio}
        {--since= : Only read WP rows changed since this date}';

    protected $description = 'Read from a WordPress source and import into Folio CMS.';

    public function handle(WordPressImporter $importer): int
    {
        if ($this->option('source') !== 'db') {
            $this->error('WXR parsing is scaffolded, but only --source=db is executable in this build.');
            return self::FAILURE;
        }

        $map = $this->loadMap();
        $since = $this->option('since') ?: null;

        $this->components->info('WordPress profile');
        $this->line(json_encode($importer->profile($since), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        $this->components->info('Dry run report');
        $this->line(json_encode($importer->dryRun($map, $since), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        $this->components->warn('Executing local Folio writes. WordPress connection remains read-only.');
        $this->line(json_encode($importer->execute($map, $since), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        $this->components->info('Validation report');
        $this->line(json_encode($importer->validate(), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }

    private function loadMap(): array
    {
        $path = $this->option('map') ?: $this->option('file');

        if (! $path || ! File::exists($path)) {
            return ['post_types' => [], 'meta' => [], 'taxonomies' => [], 'users' => ['strategy' => 'match_by_email']];
        }

        return json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
    }
}
