<?php

namespace Tests\Fixtures;

use App\Blocks\RendersBlock;

class TestPluginCardRenderer implements RendersBlock
{
    public function render(array $block): string
    {
        return '<section class="plugin-card">'.e((string) ($block['content'] ?? '')).'</section>';
    }
}
