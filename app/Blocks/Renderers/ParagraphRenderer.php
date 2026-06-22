<?php

namespace App\Blocks\Renderers;

use App\Blocks\RendersBlock;

class ParagraphRenderer implements RendersBlock
{
    public function render(array $block): string
    {
        return '<p>'.e((string) ($block['content'] ?? '')).'</p>';
    }
}
