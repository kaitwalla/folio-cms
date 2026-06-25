<?php

namespace App\Folio;

use App\Blocks\BlockRenderer;
use App\Blocks\RendersBlock;
use App\Fields\FieldTypeRegistry;
use App\Theming\ThemeManager;
use InvalidArgumentException;

class Folio
{
    /** @var array<class-string<FolioPlugin>, FolioPlugin> */
    private array $plugins = [];

    public function __construct(
        private readonly BlockRenderer $blocks,
        private readonly FieldTypeRegistry $fields,
        private readonly ThemeManager $themes,
    ) {}

    /**
     * @param  class-string<FolioPlugin>|FolioPlugin  $plugin
     */
    public function plugin(string|FolioPlugin $plugin): static
    {
        $instance = is_string($plugin) ? app($plugin) : $plugin;

        if (! $instance instanceof FolioPlugin) {
            $type = is_object($instance) ? $instance::class : (string) $instance;

            throw new InvalidArgumentException("{$type} must implement ".FolioPlugin::class);
        }

        $this->plugins[$instance::class] = $instance;
        $instance->register($this);

        return $this;
    }

    /**
     * @param  class-string<RendersBlock>  $renderer
     */
    public function block(string $type, string $renderer): static
    {
        $this->blocks->register($type, $renderer);

        return $this;
    }

    /**
     * @param  array{store: string, cast: string}  $definition
     */
    public function fieldType(string $type, array $definition): static
    {
        $this->fields->register($type, $definition);

        return $this;
    }

    /**
     * @param  string|array<int, string>  $paths
     */
    public function theme(string $name, string|array $paths, ?string $parent = null): static
    {
        $this->themes->register($name, $paths, $parent);

        return $this;
    }

    /**
     * @return array<class-string<FolioPlugin>, FolioPlugin>
     */
    public function plugins(): array
    {
        return $this->plugins;
    }
}
