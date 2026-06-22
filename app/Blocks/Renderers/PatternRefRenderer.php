<?php

namespace App\Blocks\Renderers;

use App\Blocks\BlockRenderer;
use App\Blocks\RendersBlock;
use App\Models\Block;

class PatternRefRenderer implements RendersBlock
{
    public function __construct(private BlockRenderer $renderer)
    {
    }

    public function render(array $block): string
    {
        $key = $block['attrs']['key'] ?? null;
        $pattern = $key ? Block::query()->where('key', $key)->first() : null;

        return $pattern ? (string) $this->renderer->renderMany($pattern->body_blocks ?? []) : '';
    }
}
