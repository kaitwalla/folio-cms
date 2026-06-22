<?php

namespace App\Jobs;

use App\Models\Media;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\Laravel\Facades\Image;

class GenerateMediaVariants implements ShouldQueue
{
    use Queueable;

    private const VARIANTS = [
        'thumb' => 320,
        'md' => 960,
        'lg' => 1600,
    ];

    public function __construct(public Media $media)
    {
    }

    public function handle(): void
    {
        $disk = Storage::disk($this->media->disk);
        $original = Image::decodeBinary($disk->get($this->media->path));
        $variants = [];

        foreach (self::VARIANTS as $key => $width) {
            if ($original->width() < $width) {
                continue;
            }

            $variant = clone $original;
            $variant->scale(width: $width);

            $path = $this->variantPath($key);
            $disk->put($path, (string) $variant->encode(new WebpEncoder(quality: 82, strip: true)));

            $variants[] = [
                'key' => $key,
                'path' => $path,
                'width' => $variant->width(),
                'height' => $variant->height(),
                'mime' => 'image/webp',
            ];
        }

        $this->media->forceFill(['variants' => $variants])->save();
    }

    private function variantPath(string $key): string
    {
        $directory = trim(dirname($this->media->path), '.');
        $name = pathinfo($this->media->path, PATHINFO_FILENAME);
        $prefix = $directory === '' ? 'variants' : $directory.'/variants';

        return "{$prefix}/{$name}-{$key}.webp";
    }
}
