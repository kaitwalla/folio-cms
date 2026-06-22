<?php

namespace App\Blocks\Renderers;

use App\Blocks\RendersBlock;

class EmbedRenderer implements RendersBlock
{
    public function render(array $block): string
    {
        $url = (string) ($block['attrs']['url'] ?? '');

        return '<div class="block-embed"><a href="'.e($url).'">'.e($url).'</a></div>';
    }
}
