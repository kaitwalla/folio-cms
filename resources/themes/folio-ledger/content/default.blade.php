@php
    use App\Models\ContentEntry;
    use App\Models\Navigation;
    use Illuminate\Support\Facades\Schema;
    use Illuminate\Support\Str;

    $siteName = config('app.name', 'Folio');
    $description = $entry->seo['description'] ?? null;
    $title = $entry->seo['title'] ?? $entry->title;
    $published = $entry->published_at?->format('F j, Y');
    $primaryItems = collect();

    try {
        if (Schema::hasTable('navigations') && Schema::hasTable('nav_items')) {
            $primaryItems = Navigation::query()
                ->where('key', 'primary')
                ->with(['items' => fn ($query) => $query->whereNull('parent_id')->orderBy('_lft')->orderBy('id')])
                ->first()
                ?->items ?? collect();
        }
    } catch (Throwable) {
        $primaryItems = collect();
    }

    $itemUrl = function ($item): string {
        if ($item->url) {
            return $item->url;
        }

        if ($item->linkable instanceof ContentEntry) {
            $pattern = $item->linkable->type?->route_pattern ?: '/{slug}';

            return Str::of($pattern)->replace('{slug}', $item->linkable->slug)->replace('{parent}', $item->linkable->parent?->slug ?? '')->toString();
        }

        return '#';
    };
@endphp

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif
    <style>
        :root {
            color-scheme: light;
            --folio-background: #f9f9f7;
            --folio-canvas: #ffffff;
            --folio-ink: #111111;
            --folio-muted: #63635e;
            --folio-line: #d9d9d4;
            --folio-accent: #3858e9;
            --folio-accent-soft: #d5dfff;
            --folio-contrast: #111111;
            --folio-serif: "Cardo", "Iowan Old Style", "Palatino Linotype", Palatino, Georgia, serif;
            --folio-sans: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            --folio-mono: "SFMono-Regular", Consolas, "Liberation Mono", monospace;
            --folio-content: min(100% - 2rem, 720px);
            --folio-wide: min(100% - 2rem, 1120px);
        }

        * {
            box-sizing: border-box;
        }

        html {
            background: var(--folio-background);
            color: var(--folio-ink);
            font-family: var(--folio-sans);
            font-size: 16px;
            line-height: 1.6;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background:
                linear-gradient(90deg, rgba(17, 17, 17, 0.035) 1px, transparent 1px) center top / 72px 72px,
                var(--folio-background);
        }

        a {
            color: currentColor;
            text-decoration-color: var(--folio-accent);
            text-decoration-thickness: 0.09em;
            text-underline-offset: 0.18em;
        }

        a:hover,
        a:focus {
            color: var(--folio-accent);
        }

        img,
        svg,
        video,
        iframe {
            display: block;
            max-width: 100%;
        }

        iframe {
            width: 100%;
        }

        .site-shell {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .site-header,
        .site-footer {
            width: var(--folio-wide);
            margin-inline: auto;
            padding: clamp(1.25rem, 3vw, 2.75rem) 0;
        }

        .site-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.25rem;
            border-bottom: 1px solid var(--folio-line);
        }

        .site-name {
            font-family: var(--folio-serif);
            font-size: clamp(1.45rem, 3vw, 2rem);
            font-weight: 700;
            letter-spacing: 0;
            text-decoration: none;
        }

        .primary-nav ul {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-end;
            gap: 0.75rem 1.35rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .primary-nav li {
            margin: 0;
        }

        .primary-nav a {
            font-size: 0.95rem;
            text-decoration: none;
        }

        .primary-nav a:hover,
        .primary-nav a:focus {
            text-decoration: underline;
        }

        main {
            flex: 1;
        }

        .entry-header {
            width: var(--folio-wide);
            margin: 0 auto;
            padding: clamp(3rem, 9vw, 7.5rem) 0 clamp(2.25rem, 6vw, 5rem);
        }

        .entry-kicker {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
            align-items: center;
            margin: 0 0 1.4rem;
            color: var(--folio-muted);
            font-size: 0.85rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .entry-title {
            max-width: 920px;
            margin: 0;
            font-family: var(--folio-serif);
            font-size: clamp(3rem, 11vw, 8rem);
            font-weight: 400;
            letter-spacing: 0;
            line-height: 0.96;
        }

        .entry-description {
            max-width: 720px;
            margin: 1.5rem 0 0;
            color: var(--folio-muted);
            font-size: clamp(1.1rem, 2vw, 1.35rem);
        }

        .entry-content {
            width: var(--folio-content);
            margin: 0 auto;
            padding-bottom: clamp(3rem, 8vw, 7rem);
            font-size: clamp(1.05rem, 1.6vw, 1.18rem);
        }

        .entry-content > * {
            margin-block: 0 1.45rem;
        }

        .entry-content > :first-child {
            margin-top: 0;
        }

        .entry-content h1,
        .entry-content h2,
        .entry-content h3,
        .entry-content h4,
        .entry-content h5,
        .entry-content h6 {
            margin-top: clamp(2.3rem, 5vw, 4.2rem);
            margin-bottom: 1rem;
            font-family: var(--folio-serif);
            font-weight: 400;
            letter-spacing: 0;
            line-height: 1.08;
        }

        .entry-content h1 { font-size: clamp(2.4rem, 6vw, 4.8rem); }
        .entry-content h2 { font-size: clamp(2rem, 4.8vw, 3.6rem); }
        .entry-content h3 { font-size: clamp(1.65rem, 3.6vw, 2.55rem); }
        .entry-content h4 { font-size: clamp(1.35rem, 2.8vw, 1.9rem); }
        .entry-content h5,
        .entry-content h6 {
            font-family: var(--folio-sans);
            font-size: 0.85rem;
            font-weight: 700;
            letter-spacing: 0.09em;
            text-transform: uppercase;
        }

        .entry-content p {
            margin-top: 0;
        }

        .entry-content ul,
        .entry-content ol {
            padding-left: 1.35rem;
        }

        .entry-content li + li {
            margin-top: 0.4rem;
        }

        .entry-content blockquote {
            width: min(100vw - 2rem, 880px);
            margin: clamp(2.5rem, 6vw, 4.5rem) 50% clamp(2.5rem, 6vw, 4.5rem);
            transform: translateX(-50%);
            padding: clamp(1.5rem, 4vw, 2.5rem);
            border-left: 0.45rem solid var(--folio-ink);
            background: var(--folio-canvas);
            box-shadow: 0 1px 0 var(--folio-line);
            font-family: var(--folio-serif);
            font-size: clamp(1.45rem, 3vw, 2.15rem);
            line-height: 1.2;
        }

        .entry-content blockquote p:last-child {
            margin-bottom: 0;
        }

        .entry-content blockquote footer,
        .entry-content cite {
            display: block;
            margin-top: 1rem;
            color: var(--folio-muted);
            font-family: var(--folio-sans);
            font-size: 0.9rem;
            font-style: normal;
        }

        .entry-content figure,
        .entry-content img {
            margin-inline: auto;
        }

        .entry-content figure {
            width: min(100vw - 2rem, 960px);
            margin: clamp(2rem, 5vw, 4rem) 50%;
            transform: translateX(-50%);
        }

        .entry-content figcaption {
            margin-top: 0.75rem;
            color: var(--folio-muted);
            font-size: 0.9rem;
            text-align: center;
        }

        .entry-content pre,
        .entry-content code,
        .entry-content kbd {
            font-family: var(--folio-mono);
            font-size: 0.9em;
        }

        .entry-content code,
        .entry-content kbd {
            padding: 0.1rem 0.3rem;
            background: var(--folio-accent-soft);
        }

        .entry-content pre {
            overflow-x: auto;
            padding: 1.25rem;
            border: 1px solid var(--folio-line);
            background: var(--folio-canvas);
        }

        .entry-content pre code {
            padding: 0;
            background: transparent;
        }

        .entry-content table {
            width: 100%;
            border-collapse: collapse;
            margin: 2rem 0;
            font-size: 0.95rem;
        }

        .entry-content th,
        .entry-content td {
            padding: 0.7rem;
            border: 1px solid var(--folio-line);
            text-align: left;
            vertical-align: top;
        }

        .entry-content th {
            background: var(--folio-canvas);
            font-weight: 700;
        }

        .site-footer {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            border-top: 1px solid var(--folio-line);
            color: var(--folio-muted);
            font-size: 0.9rem;
        }

        @media (max-width: 720px) {
            .site-header,
            .site-footer {
                display: block;
            }

            .primary-nav {
                margin-top: 1rem;
            }

            .primary-nav ul {
                justify-content: flex-start;
            }

            .entry-title {
                font-size: clamp(2.8rem, 17vw, 4.5rem);
            }
        }
    </style>
</head>
<body>
    <div class="site-shell">
        <header class="site-header">
            <a class="site-name" href="{{ url('/') }}">{{ $siteName }}</a>

            @if ($primaryItems->isNotEmpty())
                <nav class="primary-nav" aria-label="Primary navigation">
                    <ul>
                        @foreach ($primaryItems as $item)
                            <li><a href="{{ $itemUrl($item) }}">{{ $item->label }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </header>

        <main>
            <article>
                <header class="entry-header">
                    <p class="entry-kicker">
                        <span>{{ $entry->type?->label ?? 'Entry' }}</span>
                        @if ($published)
                            <span aria-hidden="true">/</span>
                            <time datetime="{{ $entry->published_at?->toDateString() }}">{{ $published }}</time>
                        @endif
                    </p>
                    <h1 class="entry-title">{{ $entry->title }}</h1>
                    @if ($description)
                        <p class="entry-description">{{ $description }}</p>
                    @endif
                </header>

                <div class="entry-content">
                    {!! $html !!}
                </div>
            </article>
        </main>

        <footer class="site-footer">
            <span>{{ $siteName }}</span>
            <span>Powered by Folio</span>
        </footer>
    </div>
</body>
</html>
