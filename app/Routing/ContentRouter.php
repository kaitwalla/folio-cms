<?php

namespace App\Routing;

use App\Models\ContentEntry;
use App\Models\ContentType;
use Illuminate\Support\Str;

class ContentRouter
{
    public function resolve(string $path): ?ContentEntry
    {
        $path = '/'.trim($path, '/');
        $path = $path === '/' ? '/' : rtrim($path, '/');

        foreach (ContentType::query()->where('is_routable', true)->get() as $type) {
            $slug = $this->extractSlug($type->route_pattern ?: '/{slug}', $path);

            if ($slug === null) {
                continue;
            }

            $entry = ContentEntry::query()
                ->with(['type', 'fieldValues'])
                ->where('content_type_id', $type->id)
                ->where('slug', $slug)
                ->published()
                ->first();

            if ($entry) {
                return $entry;
            }
        }

        return null;
    }

    private function extractSlug(string $pattern, string $path): ?string
    {
        $pattern = '/'.trim($pattern, '/');
        $pattern = $pattern === '/' ? '/{slug}' : $pattern;

        $regex = preg_quote($pattern, '#');
        $regex = str_replace('\{slug\}', '(?P<slug>[^/]+)', $regex);
        $regex = str_replace('\{parent\}', '(?P<parent>[^/]+)', $regex);

        if (! preg_match('#^'.$regex.'$#', $path, $matches)) {
            return null;
        }

        return isset($matches['slug']) ? Str::slug($matches['slug']) : null;
    }
}
