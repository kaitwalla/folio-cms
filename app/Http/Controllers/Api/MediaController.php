<?php

namespace App\Http\Controllers\Api;

use App\Actions\Media\MediaIngestor;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function store(Request $request, MediaIngestor $ingestor): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:51200'],
            'disk' => ['nullable', 'string'],
            'directory' => ['nullable', 'string'],
        ]);

        $media = $ingestor->ingest(
            $data['file'],
            $data['disk'] ?? config('filesystems.default'),
            $data['directory'] ?? 'media',
        );

        return response()->json([
            'data' => [
                'type' => 'media',
                'id' => $media->uuid,
                'attributes' => $media->only([
                    'disk',
                    'path',
                    'mime',
                    'size',
                    'width',
                    'height',
                    'alt',
                    'focal',
                    'variants',
                ]),
            ],
        ], 201);
    }
}
