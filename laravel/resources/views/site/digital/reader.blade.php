<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $title->title }} | Vaishali Book Centre</title>
        <link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/reader.css') }}">
    </head>
    <body>
        <header>
            <a href="{{ $title->is_free ? route('archive') : ($title->isPublished() ? $title->url() : route('admin.digital-titles.edit', $title)) }}" class="back">Close</a>
            <h1>{{ $title->title }}</h1>
            <div class="zoom"><button type="button" data-zoom="-1" aria-label="Smaller">&minus;</button><button type="button" data-zoom="1" aria-label="Larger">+</button></div>
        </header>
        <main id="reader" data-url="{{ route('digital.page', [$title, 0]) }}" data-pages="{{ json_encode($pages) }}" data-total="{{ $title->pages_ready }}" data-key="vbc-page-{{ $title->id }}" tabindex="0">
            <img id="page" alt="" draggable="false">
            <p id="message" role="status" hidden></p>
        </main>
        <footer>
            <button type="button" id="previous">Previous</button>
            <form id="go"><label>Page <input id="number" type="number" min="1" max="{{ $title->pages_ready }}" inputmode="numeric"></label> of {{ $title->pages_ready }}</form>
            <button type="button" id="next">Next</button>
        </footer>
        @unless ($canRead)
            <aside id="end" hidden>
                <h2>That was the preview</h2>
                <p>Order this catalogue to read all {{ $title->pages_ready }} pages.</p>
                <a class="button" href="{{ $title->url() }}">See price and order</a>
            </aside>
        @endunless
        <noscript>Please switch JavaScript on to read this catalogue.</noscript>
        <script src="{{ App\Support\Asset::url('js/reader.js') }}"></script>
    </body>
</html>
