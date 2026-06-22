<?php

namespace App\Blocks\Renderers;

use App\Blocks\RendersBlock;

class GalleryRenderer implements RendersBlock
{
    public function __construct(private ImageRenderer $images)
    {
    }

    public function render(array $block): string
    {
        $items = collect($block['attrs']['items'] ?? [])
            ->map(fn (array $item): string => $this->images->render(['type' => 'image', 'attrs' => $item]))
            ->filter()
            ->implode('');

        return '<div class="block-gallery">'.$items.'</div>';
    }
}
