<?php

namespace App\Theming;

use App\Models\ContentEntry;
use App\Support\SiteSettings;
use Illuminate\Support\Arr;
use Illuminate\View\Factory;
use InvalidArgumentException;

class ThemeManager
{
    /** @var array<string, array{paths: array<int, string>, parent: ?string}> */
    private array $themes = [];

    public function __construct(private readonly Factory $views) {}

    /**
     * @param  string|array<int, string>  $paths
     */
    public function register(string $name, string|array $paths, ?string $parent = null): void
    {
        $this->themes[$name] = [
            'paths' => array_values(Arr::wrap($paths)),
            'parent' => $parent,
        ];
    }

    public function registerConfiguredThemes(array $config): void
    {
        foreach ($config['available'] ?? [] as $name => $theme) {
            $this->register(
                (string) $name,
                $theme['paths'] ?? [],
                $theme['parent'] ?? null,
            );
        }
    }

    public function boot(?string $active = null): void
    {
        $default = (string) config('folio.themes.active', 'app');
        $active ??= app(SiteSettings::class)->activeTheme($default);

        if (! isset($this->themes[$active]) && $active !== $default) {
            $active = $default;
        }

        $paths = $this->pathsFor($active);

        if ($paths === []) {
            throw new InvalidArgumentException("Theme {$active} does not define any view paths");
        }

        $this->views->replaceNamespace('theme', $paths);
    }

    public function contentView(ContentEntry $entry): string
    {
        $typedView = "theme::content.{$entry->type->key}";

        return $this->views->exists($typedView) ? $typedView : 'theme::content.default';
    }

    public function blockView(string $type): ?string
    {
        $view = "theme::blocks.{$type}";

        return $this->views->exists($view) ? $view : null;
    }

    /**
     * @return array<int, string>
     */
    public function pathsFor(string $name): array
    {
        if (! isset($this->themes[$name])) {
            throw new InvalidArgumentException("Theme {$name} is not registered");
        }

        $paths = [];
        $seen = [];

        while ($name !== '') {
            if (isset($seen[$name])) {
                throw new InvalidArgumentException("Theme {$name} has a circular parent reference");
            }

            $seen[$name] = true;
            $theme = $this->themes[$name] ?? throw new InvalidArgumentException("Theme {$name} is not registered");

            array_push($paths, ...$theme['paths']);

            $name = $theme['parent'] ?? '';
        }

        return $paths;
    }

    /**
     * @return array<string, string>
     */
    public function options(): array
    {
        $themes = config('folio.themes.available', []);

        return collect($themes)
            ->mapWithKeys(fn (array $theme, string $name): array => [
                $name => (string) ($theme['label'] ?? str($name)->replace('-', ' ')->title()),
            ])
            ->all();
    }
}
