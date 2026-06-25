<?php

namespace App\Blocks;

use App\Blocks\Renderers\CalloutRenderer;
use App\Blocks\Renderers\CodeRenderer;
use App\Blocks\Renderers\ColumnsRenderer;
use App\Blocks\Renderers\EmbedRenderer;
use App\Blocks\Renderers\GalleryRenderer;
use App\Blocks\Renderers\HeadingRenderer;
use App\Blocks\Renderers\ImageRenderer;
use App\Blocks\Renderers\ListRenderer;
use App\Blocks\Renderers\ParagraphRenderer;
use App\Blocks\Renderers\PatternRefRenderer;
use App\Blocks\Renderers\QuoteRenderer;
use App\Blocks\Renderers\RawHtmlRenderer;
use App\Theming\ThemeManager;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;

class BlockRenderer
{
    public function __construct(private readonly ThemeManager $themes) {}

    /** @var array<string, class-string<RendersBlock>> */
    private array $renderers = [
        'paragraph' => ParagraphRenderer::class,
        'heading' => HeadingRenderer::class,
        'image' => ImageRenderer::class,
        'gallery' => GalleryRenderer::class,
        'embed' => EmbedRenderer::class,
        'callout' => CalloutRenderer::class,
        'columns' => ColumnsRenderer::class,
        'code' => CodeRenderer::class,
        'quote' => QuoteRenderer::class,
        'list' => ListRenderer::class,
        'pattern_ref' => PatternRefRenderer::class,
        'raw_html' => RawHtmlRenderer::class,
    ];

    public function renderMany(array $blocks): HtmlString
    {
        return new HtmlString(collect($blocks)->map(fn (array $block): string => $this->render($block))->implode("\n"));
    }

    public function render(array $block): string
    {
        $type = (string) ($block['type'] ?? '');
        $view = $this->themes->blockView($type);

        if ($view !== null) {
            return view($view, ['block' => $block])->render();
        }

        $renderer = $this->renderers[$type] ?? null;

        if ($renderer === null) {
            return app(RawHtmlRenderer::class)->render([
                'type' => 'raw_html',
                'content' => Arr::get($block, 'content', ''),
            ]);
        }

        return app($renderer)->render($block);
    }

    public function toPlainText(array $blocks): string
    {
        $parts = [];

        foreach ($blocks as $block) {
            $parts[] = $this->plainTextForBlock($block);
        }

        return trim(preg_replace('/\s+/', ' ', implode(' ', array_filter($parts))) ?? '');
    }

    public function register(string $type, string $renderer): void
    {
        if (! is_subclass_of($renderer, RendersBlock::class)) {
            throw new InvalidArgumentException("{$renderer} must implement ".RendersBlock::class);
        }

        $this->renderers[$type] = $renderer;
    }

    private function plainTextForBlock(array $block): string
    {
        $content = $block['content'] ?? '';

        if (is_string($content)) {
            return strip_tags($content);
        }

        if (is_array($content)) {
            return $this->toPlainText($content);
        }

        return '';
    }
}
