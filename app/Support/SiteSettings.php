<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SiteSettings
{
    public const ACTIVE_THEME = 'active_theme';

    public function activeTheme(string $fallback): string
    {
        return (string) ($this->get(self::ACTIVE_THEME, $fallback) ?: $fallback);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return $default;
            }

            return SiteSetting::query()->find($key)?->value['value'] ?? $default;
        } catch (Throwable) {
            return $default;
        }
    }

    public function set(string $key, mixed $value): void
    {
        SiteSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => ['value' => $value]],
        );
    }
}
