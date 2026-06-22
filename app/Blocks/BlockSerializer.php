<?php

namespace App\Blocks;

class BlockSerializer implements SerializesBlock
{
    public function many(array $blocks): array
    {
        return array_map(fn (array $block): array => $this->toArray($block), $blocks);
    }

    public function toArray(array $block): array
    {
        return [
            'id' => (string) ($block['id'] ?? ''),
            'type' => (string) ($block['type'] ?? 'raw_html'),
            'attrs' => $block['attrs'] ?? [],
            'content' => is_array($block['content'] ?? null)
                ? $this->many($block['content'])
                : ($block['content'] ?? null),
        ];
    }
}
