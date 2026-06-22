<?php

namespace App\Blocks\Renderers;

use App\Blocks\RendersBlock;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;

class ImageRenderer implements RendersBlock
{
    public function render(array $block): string
    {
        $uuid = $block['attrs']['media_uuid'] ?? $block['attrs']['uuid'] ?? null;
        $caption = (string) ($block['attrs']['caption'] ?? '');
        $media = $uuid ? Media::query()->where('uuid', $uuid)->first() : null;

        if (! $media) {
            return '';
        }

        $src = Storage::disk($media->disk)->url($media->path);
        $alt = e($media->alt ?? '');
        $image = '<img src="'.e($src).'" alt="'.$alt.'">';

        if ($caption === '') {
            return $image;
        }

        return '<figure>'.$image.'<figcaption>'.e($caption).'</figcaption></figure>';
    }
}
