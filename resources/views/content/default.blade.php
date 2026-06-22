<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $entry->seo['title'] ?? $entry->title }}</title>
    @isset($entry->seo['description'])
        <meta name="description" content="{{ $entry->seo['description'] }}">
    @endisset
</head>
<body>
    <main>
        <article>
            <h1>{{ $entry->title }}</h1>
            {!! $html !!}
        </article>
    </main>
</body>
</html>
