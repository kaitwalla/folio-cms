<?php

namespace App\Actions\Media;

use App\Jobs\GenerateMediaVariants;
use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

class MediaIngestor
{
    public function ingest(UploadedFile $file, string $disk, string $directory = 'media'): Media
    {
        $path = $file->store($directory, $disk);
        $image = str_starts_with((string) $file->getMimeType(), 'image/')
            ? Image::decodeBinary(Storage::disk($disk)->get($path))
            : null;

        $media = Media::query()->create([
            'disk' => $disk,
            'path' => $path,
            'mime' => (string) $file->getMimeType(),
            'size' => $file->getSize() ?: Storage::disk($disk)->size($path),
            'width' => $image?->width(),
            'height' => $image?->height(),
            'alt' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'focal' => ['x' => 0.5, 'y' => 0.5],
            'variants' => [],
            'uploaded_by' => Auth::id(),
        ]);

        if ($image) {
            GenerateMediaVariants::dispatch($media);
        }

        return $media;
    }
}
