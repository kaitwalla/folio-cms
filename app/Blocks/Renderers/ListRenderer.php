<?php

namespace App\Blocks\Renderers;

use App\Blocks\RendersBlock;

class ListRenderer implements RendersBlock
{
    public function render(array $block): string
    {
        $tag = ($block['attrs']['ordered'] ?? false) ? 'ol' : 'ul';
        $items = collect($block['content'] ?? [])
            ->map(fn (string $item): string => '<li>'.e($item).'</li>')
            ->implode('');

        return "<{$tag}>{$items}</{$tag}>";
    }
}
