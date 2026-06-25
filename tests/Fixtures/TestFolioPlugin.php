<?php

namespace Tests\Fixtures;

use App\Folio\Folio;
use App\Folio\FolioPlugin;

class TestFolioPlugin implements FolioPlugin
{
    public function register(Folio $folio): void
    {
        $folio
            ->block('plugin_card', TestPluginCardRenderer::class)
            ->fieldType('rating', [
                'store' => 'value_decimal',
                'cast' => 'float',
            ]);
    }
}
