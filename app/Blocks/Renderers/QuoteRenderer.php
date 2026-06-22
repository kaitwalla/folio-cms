<?php

namespace App\Blocks\Renderers;

use App\Blocks\RendersBlock;

class QuoteRenderer implements RendersBlock
{
    public function render(array $block): string
    {
        $citation = (string) ($block['attrs']['citation'] ?? '');
        $footer = $citation === '' ? '' : '<footer>'.e($citation).'</footer>';

        return '<blockquote><p>'.e((string) ($block['content'] ?? '')).'</p>'.$footer.'</blockquote>';
    }
}
