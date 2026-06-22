<?php

namespace App\Blocks\Renderers;

use App\Blocks\RendersBlock;

class RawHtmlRenderer implements RendersBlock
{
    public function render(array $block): string
    {
        return (string) ($block['content'] ?? $block['attrs']['html'] ?? '');
    }
}
