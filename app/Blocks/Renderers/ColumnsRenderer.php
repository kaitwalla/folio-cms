<?php

namespace App\Blocks\Renderers;

use App\Blocks\BlockRenderer;
use App\Blocks\RendersBlock;

class ColumnsRenderer implements RendersBlock
{
    public function __construct(private BlockRenderer $renderer)
    {
    }

    public function render(array $block): string
    {
        $columns = collect($block['content'] ?? [])
            ->map(fn (array $column): string => '<div class="block-column">'.$this->renderer->renderMany($column['content'] ?? []).'</div>')
            ->implode('');

        return '<div class="block-columns">'.$columns.'</div>';
    }
}
