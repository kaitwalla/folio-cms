<?php

namespace App\Import;

use Illuminate\Support\Str;

class WpContentTransformer
{
    public function toBlocks(?string $content): array
    {
        $content = trim((string) $content);

        if ($content === '') {
            return [];
        }

        $blocks = $this->parseGutenberg($content);

        return $blocks === [] ? [[
            'id' => (string) Str::uuid(),
            'type' => 'raw_html',
            'attrs' => [],
            'content' => $content,
        ]] : $blocks;
    }

    private function parseGutenberg(string $content): array
    {
        preg_match_all('/<!--\s+wp:([a-z0-9\/-]+)(.*?)-->(.*?)<!--\s+\/wp:\1\s+-->/is', $content, $matches, PREG_SET_ORDER);

        return collect($matches)->map(function (array $match): array {
            $type = match ($match[1]) {
                'paragraph' => 'paragraph',
                'heading' => 'heading',
                'image' => 'image',
                'gallery' => 'gallery',
                'quote' => 'quote',
                'list' => 'list',
                'code' => 'code',
                default => 'raw_html',
            };

            return [
                'id' => (string) Str::uuid(),
                'type' => $type,
                'attrs' => $this->decodeAttrs($match[2]),
                'content' => trim($match[3]),
            ];
        })->all();
    }

    private function decodeAttrs(string $json): array
    {
        $json = trim($json);

        if ($json === '') {
            return [];
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }
}
