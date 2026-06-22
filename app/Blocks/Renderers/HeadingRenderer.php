<?php

namespace App\Blocks\Renderers;

use App\Blocks\RendersBlock;

class HeadingRenderer implements RendersBlock
{
    public function render(array $block): string
    {
        $level = max(1, min(6, (int) ($block['attrs']['level'] ?? 2)));

        return "<h{$level}>".e((string) ($block['content'] ?? ''))."</h{$level}>";
    }
}
