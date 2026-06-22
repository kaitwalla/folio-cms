<?php

namespace App\Blocks\Renderers;

use App\Blocks\RendersBlock;

class CalloutRenderer implements RendersBlock
{
    public function render(array $block): string
    {
        $tone = preg_replace('/[^a-z0-9_-]/i', '', (string) ($block['attrs']['tone'] ?? 'note'));

        return '<aside class="block-callout block-callout-'.$tone.'">'.e((string) ($block['content'] ?? '')).'</aside>';
    }
}
