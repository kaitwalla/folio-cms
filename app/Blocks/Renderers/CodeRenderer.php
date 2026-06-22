<?php

namespace App\Blocks\Renderers;

use App\Blocks\RendersBlock;

class CodeRenderer implements RendersBlock
{
    public function render(array $block): string
    {
        $language = preg_replace('/[^a-z0-9_+-]/i', '', (string) ($block['attrs']['language'] ?? ''));

        return '<pre><code class="language-'.$language.'">'.e((string) ($block['content'] ?? '')).'</code></pre>';
    }
}
