@php
    use App\Models\Navigation;

    $pageTitle = data_get($entry->seo, 'title') ?: $entry->title;
    $pageDescription = data_get($entry->seo, 'description');
    $siteName = config('app.name', 'Folio');
    $primaryNavigationItems = collect();

    try {
        $primaryNavigation = Navigation::query()->where('key', 'primary')->first();

        if ($primaryNavigation) {
            $primaryNavigationItems = $primaryNavigation->items()
                ->whereNull('parent_id')
                ->defaultOrder()
                ->get();
        }
    } catch (\Throwable) {
        $primaryNavigationItems = collect();
    }
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    @if ($pageDescription)
        <meta name="description" content="{{ $pageDescription }}">
    @endif
    <style>
        :root {
            --fm-background: #fff;
            --fm-canvas: #f7f7f2;
            --fm-text: #111;
            --fm-muted: #565656;
            --fm-border: #d7d7d2;
            --fm-accent: #cd2653;
            --fm-accent-dark: #a91d43;
            --fm-code: #f1f1ec;
            --fm-measure: 43rem;
            --fm-wide: 74rem;
        }

        * {
            box-sizing: border-box;
        }

        html {
            font-size: 16px;
            line-height: 1.15;
            -webkit-text-size-adjust: 100%;
        }

        body {
            margin: 0;
            background: var(--fm-background);
            color: var(--fm-text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            font-size: 1.125rem;
            line-height: 1.65;
        }

        a {
            color: var(--fm-accent);
            text-decoration-thickness: 0.08em;
            text-underline-offset: 0.16em;
        }

        a:hover,
        a:focus {
            color: var(--fm-accent-dark);
            text-decoration-thickness: 0.12em;
        }

        img,
        iframe,
        video,
        embed,
        object {
            display: block;
            max-width: 100%;
        }

        table {
            width: min(100%, var(--fm-wide));
            margin: 3rem auto;
            border-collapse: collapse;
            font-size: 1rem;
            line-height: 1.45;
        }

        th,
        td {
            padding: 0.85rem 1rem;
            border: 1px solid var(--fm-border);
            vertical-align: top;
        }

        th {
            background: var(--fm-canvas);
            font-weight: 800;
            text-align: left;
        }

        .site-shell {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background:
                linear-gradient(var(--fm-canvas), var(--fm-canvas)) top / 100% 19rem no-repeat,
                var(--fm-background);
        }

        .site-header,
        .site-footer {
            width: min(calc(100% - 2rem), var(--fm-wide));
            margin: 0 auto;
        }

        .site-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            padding: 2rem 0 1.5rem;
            border-bottom: 1px solid var(--fm-border);
        }

        .site-brand {
            color: var(--fm-text);
            font-size: 1rem;
            font-weight: 900;
            letter-spacing: 0;
            line-height: 1;
            text-decoration: none;
            text-transform: uppercase;
        }

        .primary-nav {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 0.5rem 1.25rem;
            margin: 0;
            padding: 0;
            list-style: none;
            font-size: 0.92rem;
            font-weight: 800;
            line-height: 1.2;
        }

        .primary-nav a {
            color: var(--fm-text);
            text-decoration: none;
        }

        .primary-nav a:hover,
        .primary-nav a:focus {
            color: var(--fm-accent);
            text-decoration: underline;
        }

        main {
            flex: 1;
        }

        .entry-header {
            width: min(calc(100% - 2rem), var(--fm-wide));
            margin: 0 auto;
            padding: clamp(3rem, 8vw, 6.5rem) 0 clamp(2.5rem, 7vw, 5.5rem);
            text-align: center;
        }

        .entry-kicker {
            margin: 0 0 1rem;
            color: var(--fm-accent);
            font-size: 0.78rem;
            font-weight: 900;
            letter-spacing: 0.11em;
            line-height: 1.25;
            text-transform: uppercase;
        }

        .entry-title {
            max-width: 56rem;
            margin: 0 auto;
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(3.25rem, 9vw, 6.75rem);
            font-weight: 900;
            letter-spacing: 0;
            line-height: 0.92;
        }

        .entry-summary {
            max-width: 38rem;
            margin: 1.5rem auto 0;
            color: var(--fm-muted);
            font-size: clamp(1.15rem, 2vw, 1.35rem);
            line-height: 1.5;
        }

        .entry-content {
            padding: 0 0 clamp(3rem, 8vw, 6rem);
        }

        .entry-content > * {
            width: min(calc(100% - 2rem), var(--fm-measure));
            margin-left: auto;
            margin-right: auto;
        }

        .entry-content > * + * {
            margin-top: 1.5rem;
        }

        .entry-content h1,
        .entry-content h2,
        .entry-content h3,
        .entry-content h4,
        .entry-content h5,
        .entry-content h6 {
            margin-top: 3rem;
            margin-bottom: 1rem;
            font-family: Georgia, "Times New Roman", serif;
            font-weight: 900;
            letter-spacing: 0;
            line-height: 1.08;
        }

        .entry-content h1 {
            font-size: clamp(2.6rem, 5vw, 4.25rem);
        }

        .entry-content h2 {
            font-size: clamp(2.1rem, 4vw, 3.35rem);
        }

        .entry-content h3 {
            font-size: clamp(1.7rem, 3vw, 2.35rem);
        }

        .entry-content h4 {
            font-size: 1.45rem;
        }

        .entry-content h5,
        .entry-content h6 {
            font-size: 1.15rem;
            text-transform: uppercase;
        }

        .entry-content p,
        .entry-content ul,
        .entry-content ol {
            margin-top: 0;
            margin-bottom: 0;
        }

        .entry-content ul,
        .entry-content ol {
            padding-left: 1.5rem;
        }

        .entry-content li + li {
            margin-top: 0.45rem;
        }

        .entry-content blockquote {
            width: min(calc(100% - 2rem), 52rem);
            margin-top: 3rem;
            margin-bottom: 3rem;
            padding: 0.25rem 0 0.25rem clamp(1.25rem, 4vw, 2.25rem);
            border-left: 0.25rem solid var(--fm-accent);
            color: var(--fm-text);
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(1.45rem, 3vw, 2.2rem);
            font-weight: 700;
            line-height: 1.22;
        }

        .entry-content blockquote p {
            margin: 0;
        }

        .entry-content blockquote footer {
            margin-top: 1rem;
            color: var(--fm-muted);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            font-size: 0.95rem;
            font-weight: 800;
            line-height: 1.3;
        }

        .entry-content figure,
        .entry-content .block-gallery,
        .entry-content .block-columns,
        .entry-content .block-embed,
        .entry-content table,
        .entry-content pre {
            width: min(calc(100% - 2rem), var(--fm-wide));
        }

        .entry-content figure {
            margin-top: 3rem;
            margin-bottom: 3rem;
        }

        .entry-content figure img,
        .entry-content > img {
            width: auto;
            height: auto;
            margin-left: auto;
            margin-right: auto;
        }

        .entry-content figcaption {
            max-width: var(--fm-measure);
            margin: 0.75rem auto 0;
            color: var(--fm-muted);
            font-size: 0.92rem;
            line-height: 1.45;
            text-align: center;
        }

        .entry-content pre {
            overflow-x: auto;
            margin-top: 2rem;
            margin-bottom: 2rem;
            padding: 1.25rem;
            border: 1px solid var(--fm-border);
            background: var(--fm-code);
            font-size: 0.95rem;
            line-height: 1.55;
        }

        .entry-content code {
            padding: 0.1rem 0.25rem;
            background: var(--fm-code);
            font-family: "SFMono-Regular", Consolas, "Liberation Mono", Menlo, monospace;
            font-size: 0.9em;
        }

        .entry-content pre code {
            padding: 0;
            background: transparent;
            font-size: 1em;
        }

        .entry-content .block-callout {
            padding: 1.25rem 1.5rem;
            border-left: 0.3rem solid var(--fm-accent);
            background: var(--fm-canvas);
            font-weight: 700;
        }

        .entry-content .block-columns {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(16rem, 100%), 1fr));
            gap: clamp(1.25rem, 3vw, 2rem);
            margin-top: 3rem;
            margin-bottom: 3rem;
        }

        .entry-content .block-column > * {
            margin-top: 0;
            margin-bottom: 0;
        }

        .entry-content .block-column > * + * {
            margin-top: 1rem;
        }

        .entry-content .block-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(14rem, 100%), 1fr));
            gap: 1rem;
            margin-top: 3rem;
            margin-bottom: 3rem;
        }

        .entry-content .block-gallery img {
            width: 100%;
            height: 100%;
            aspect-ratio: 4 / 3;
            object-fit: cover;
        }

        .entry-content .block-embed {
            margin-top: 3rem;
            margin-bottom: 3rem;
            padding: 1.5rem;
            border: 1px solid var(--fm-border);
            background: var(--fm-canvas);
            overflow-wrap: anywhere;
        }

        .site-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 2rem 0;
            border-top: 1px solid var(--fm-border);
            color: var(--fm-muted);
            font-size: 0.92rem;
        }

        .site-footer a {
            font-weight: 800;
        }

        @media (max-width: 720px) {
            body {
                font-size: 1rem;
            }

            .site-header,
            .site-footer {
                align-items: flex-start;
                flex-direction: column;
            }

            .primary-nav {
                justify-content: flex-start;
            }

            .entry-header {
                text-align: left;
            }

            .entry-title,
            .entry-summary {
                margin-left: 0;
                margin-right: 0;
            }

            .entry-content blockquote {
                font-size: 1.35rem;
            }
        }
    </style>
</head>
<body>
    <div class="site-shell">
        <header class="site-header">
            <a class="site-brand" href="{{ url('/') }}">{{ $siteName }}</a>
            @if ($primaryNavigationItems->isNotEmpty())
                <nav aria-label="Primary navigation">
                    <ul class="primary-nav">
                        @foreach ($primaryNavigationItems as $item)
                            <li>
                                <a href="{{ $item->url ?: '#' }}">{{ $item->label }}</a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </header>

        <main>
            <article>
                <header class="entry-header">
                    <p class="entry-kicker">{{ $entry->type->label ?? 'Published' }}</p>
                    <h1 class="entry-title">{{ $entry->title }}</h1>
                    @if ($pageDescription)
                        <p class="entry-summary">{{ $pageDescription }}</p>
                    @endif
                </header>

                <div class="entry-content">
                    {!! $html !!}
                </div>
            </article>
        </main>

        <footer class="site-footer">
            <span>&copy; {{ now()->year }} {{ $siteName }}</span>
            <a href="{{ url('/') }}">Home</a>
        </footer>
    </div>
</body>
</html>
