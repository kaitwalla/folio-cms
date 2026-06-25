@php
    $siteTitle = config('app.name', 'Folio');
    $documentTitle = $entry->seo['title'] ?? $entry->title;
    $description = $entry->seo['description'] ?? null;
    $primaryNavItems = collect();

    try {
        if (
            \Illuminate\Support\Facades\Schema::hasTable('navigations')
            && \Illuminate\Support\Facades\Schema::hasTable('nav_items')
        ) {
            $primaryNavigation = \App\Models\Navigation::query()
                ->where('key', 'primary')
                ->first();

            if ($primaryNavigation !== null) {
                $primaryNavItems = $primaryNavigation->items()
                    ->with('linkable')
                    ->whereNull('parent_id')
                    ->orderBy('_lft')
                    ->get();
            }
        }
    } catch (\Throwable) {
        $primaryNavItems = collect();
    }
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $documentTitle }}</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
    @endif
    <style>
        :root {
            --folio-bg: #f7f8f7;
            --folio-surface: #ffffff;
            --folio-text: #1f1d1a;
            --folio-muted: #666d64;
            --folio-border: #d9dfd5;
            --folio-accent: #5f6f52;
            --folio-accent-dark: #35462d;
            --folio-code-bg: #e8ede5;
            --folio-wide: 1180px;
            --folio-content: 760px;
            --folio-gutter: clamp(1.25rem, 4vw, 3rem);
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html {
            background: var(--folio-bg);
            color: var(--folio-text);
            font-family: Georgia, Cambria, "Times New Roman", Times, serif;
            font-size: 18px;
            line-height: 1.7;
            text-rendering: optimizeLegibility;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background:
                linear-gradient(90deg, rgba(31, 29, 26, 0.035) 1px, transparent 1px) 0 0 / 48px 48px,
                var(--folio-bg);
        }

        a {
            color: var(--folio-accent-dark);
            text-decoration-thickness: 0.06em;
            text-underline-offset: 0.16em;
        }

        a:hover,
        a:focus {
            color: var(--folio-text);
        }

        img,
        iframe,
        video {
            display: block;
            max-width: 100%;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        .folio-site {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .folio-header,
        .folio-footer {
            width: min(var(--folio-wide), calc(100% - (var(--folio-gutter) * 2)));
            margin-inline: auto;
        }

        .folio-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            padding-block: clamp(1.25rem, 4vw, 2.75rem);
        }

        .folio-brand {
            color: var(--folio-text);
            font-size: clamp(1.25rem, 3vw, 1.7rem);
            font-weight: 400;
            line-height: 1.1;
            text-decoration: none;
        }

        .folio-nav ul {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 0.75rem 1.35rem;
            margin: 0;
            padding: 0;
            list-style: none;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 0.84rem;
            line-height: 1.35;
        }

        .folio-nav a {
            color: var(--folio-text);
            text-decoration: none;
        }

        .folio-nav a:hover,
        .folio-nav a:focus {
            text-decoration: underline;
            text-decoration-thickness: 0.08em;
            text-underline-offset: 0.22em;
        }

        .folio-main {
            flex: 1;
            padding-block: clamp(2rem, 5vw, 4.5rem) clamp(3rem, 7vw, 6rem);
        }

        .folio-article {
            width: min(var(--folio-content), calc(100% - (var(--folio-gutter) * 2)));
            margin-inline: auto;
        }

        .folio-kicker {
            margin: 0 0 1.25rem;
            color: var(--folio-muted);
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 0.77rem;
            font-weight: 600;
            letter-spacing: 0;
            line-height: 1.4;
            text-transform: uppercase;
        }

        .folio-title {
            margin: 0;
            font-size: clamp(3rem, 9vw, 7rem);
            font-weight: 400;
            letter-spacing: 0;
            line-height: 0.96;
        }

        .folio-entry-meta {
            max-width: 38rem;
            margin-top: clamp(1.25rem, 3vw, 2rem);
            color: var(--folio-muted);
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 0.92rem;
            line-height: 1.55;
        }

        .folio-content {
            margin-top: clamp(2.5rem, 7vw, 5.5rem);
        }

        .folio-content > * {
            margin-block: 0 1.35rem;
        }

        .folio-content > * + * {
            margin-top: 1.35rem;
        }

        .folio-content h1,
        .folio-content h2,
        .folio-content h3,
        .folio-content h4,
        .folio-content h5,
        .folio-content h6 {
            margin-top: clamp(2.25rem, 5vw, 4rem);
            margin-bottom: 0.8rem;
            font-weight: 400;
            line-height: 1.12;
        }

        .folio-content h1 {
            font-size: clamp(2.4rem, 6vw, 4.8rem);
        }

        .folio-content h2 {
            font-size: clamp(2rem, 4.8vw, 3.65rem);
        }

        .folio-content h3 {
            font-size: clamp(1.6rem, 3.8vw, 2.6rem);
        }

        .folio-content h4 {
            font-size: clamp(1.35rem, 2.6vw, 1.9rem);
        }

        .folio-content h5,
        .folio-content h6 {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 0;
            text-transform: uppercase;
        }

        .folio-content p,
        .folio-content li {
            font-size: clamp(1.05rem, 1.6vw, 1.22rem);
        }

        .folio-content ul,
        .folio-content ol {
            padding-left: 1.45rem;
        }

        .folio-content li + li {
            margin-top: 0.45rem;
        }

        .folio-content blockquote {
            margin: clamp(2rem, 5vw, 3.25rem) 0;
            padding: 0.25rem 0 0.25rem clamp(1.25rem, 4vw, 2.25rem);
            border-left: 2px solid var(--folio-text);
            color: var(--folio-text);
        }

        .folio-content blockquote p {
            margin: 0;
            font-size: clamp(1.45rem, 3.4vw, 2.35rem);
            line-height: 1.22;
        }

        .folio-content blockquote footer {
            margin-top: 1rem;
            color: var(--folio-muted);
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 0.84rem;
        }

        .folio-content figure {
            margin: clamp(2rem, 6vw, 4rem) 0;
        }

        .folio-content img {
            height: auto;
            border: 1px solid rgba(31, 29, 26, 0.08);
        }

        .folio-content figcaption {
            max-width: 42rem;
            margin-top: 0.7rem;
            color: var(--folio-muted);
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 0.82rem;
            line-height: 1.5;
        }

        .folio-content code {
            padding: 0.12em 0.32em;
            background: var(--folio-code-bg);
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            font-size: 0.86em;
        }

        .folio-content pre {
            overflow-x: auto;
            margin-block: clamp(1.8rem, 4vw, 3rem);
            padding: clamp(1rem, 3vw, 1.6rem);
            background: #24231f;
            color: #f7f8f7;
            font-size: 0.86rem;
            line-height: 1.65;
        }

        .folio-content pre code {
            padding: 0;
            background: transparent;
            color: inherit;
            font-size: inherit;
        }

        .folio-content table {
            margin-block: clamp(1.8rem, 4vw, 3rem);
            background: var(--folio-surface);
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 0.9rem;
            line-height: 1.45;
        }

        .folio-content th,
        .folio-content td {
            padding: 0.75rem 0.85rem;
            border: 1px solid var(--folio-border);
            text-align: left;
            vertical-align: top;
        }

        .folio-content th {
            background: #edf1e9;
            font-weight: 700;
        }

        .folio-content .block-embed {
            margin-block: clamp(1.8rem, 4vw, 3rem);
            padding: clamp(1rem, 3vw, 1.5rem);
            border: 1px solid var(--folio-border);
            background: rgba(255, 255, 255, 0.76);
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            overflow-wrap: anywhere;
        }

        .folio-content .block-gallery {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: clamp(0.8rem, 2vw, 1.25rem);
            margin-block: clamp(2rem, 6vw, 4rem);
        }

        .folio-content .block-gallery figure,
        .folio-content .block-gallery img {
            margin: 0;
        }

        .folio-content .block-columns {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: clamp(1.25rem, 4vw, 2.5rem);
            margin-block: clamp(2rem, 6vw, 4rem);
        }

        .folio-content .block-column > :first-child {
            margin-top: 0;
        }

        .folio-content .block-column > :last-child {
            margin-bottom: 0;
        }

        .folio-content .block-callout {
            margin-block: clamp(1.8rem, 4vw, 3rem);
            padding: clamp(1rem, 3vw, 1.6rem);
            border: 1px solid var(--folio-border);
            background: var(--folio-surface);
        }

        .folio-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding-block: 1.5rem clamp(1.5rem, 4vw, 2.5rem);
            border-top: 1px solid var(--folio-border);
            color: var(--folio-muted);
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 0.82rem;
            line-height: 1.45;
        }

        .folio-footer p {
            margin: 0;
        }

        .folio-footer a {
            color: inherit;
        }

        @media (min-width: 960px) {
            .folio-content > figure,
            .folio-content > img,
            .folio-content > .block-gallery,
            .folio-content > .block-columns,
            .folio-content > .block-embed,
            .folio-content > table {
                width: min(var(--folio-wide), calc(100vw - (var(--folio-gutter) * 2)));
                max-width: none;
                margin-left: calc((min(var(--folio-content), calc(100vw - (var(--folio-gutter) * 2))) - min(var(--folio-wide), calc(100vw - (var(--folio-gutter) * 2)))) / 2);
            }
        }

        @media (max-width: 720px) {
            html {
                font-size: 16px;
            }

            .folio-header,
            .folio-footer {
                width: min(100% - 2rem, var(--folio-wide));
            }

            .folio-header,
            .folio-footer {
                align-items: flex-start;
                flex-direction: column;
            }

            .folio-nav ul {
                justify-content: flex-start;
            }

            .folio-article {
                width: min(100% - 2rem, var(--folio-content));
            }

            .folio-content .block-gallery,
            .folio-content .block-columns {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="folio-site">
        <header class="folio-header">
            <a class="folio-brand" href="{{ url('/') }}">{{ $siteTitle }}</a>

            @if ($primaryNavItems->isNotEmpty())
                <nav class="folio-nav" aria-label="Primary navigation">
                    <ul>
                        @foreach ($primaryNavItems as $item)
                            @php
                                $href = $item->url;

                                if ($href === null && $item->linkable instanceof \App\Models\ContentEntry) {
                                    $href = url('/'.ltrim((string) $item->linkable->slug, '/'));
                                }

                                $href ??= '#';
                            @endphp
                            <li>
                                <a href="{{ $href }}">{{ $item->label }}</a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </header>

        <main class="folio-main">
            <article class="folio-article">
                <header class="folio-entry-header">
                    <p class="folio-kicker">{{ $entry->type->label ?? ucfirst((string) ($entry->type->key ?? 'entry')) }}</p>
                    <h1 class="folio-title">{{ $entry->title }}</h1>

                    @if ($entry->published_at)
                        <p class="folio-entry-meta">
                            Published {{ $entry->published_at->format('F j, Y') }}
                        </p>
                    @endif
                </header>

                <div class="folio-content">
                    {!! $html !!}
                </div>
            </article>
        </main>

        <footer class="folio-footer">
            <p>{{ $siteTitle }}</p>
            <p><a href="{{ url('/') }}">Home</a></p>
        </footer>
    </div>
</body>
</html>
