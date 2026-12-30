<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach([
        route('home'),
        route('fleet.index'),
        route('pages.services'),
        route('pages.transfers'),
        route('pages.permits'),
        route('pages.blogs'),
        route('pages.partners'),
        route('pages.about'),
        route('pages.faq'),
        route('pages.contact'),
        route('pages.terms'),
        route('pages.privacy'),
    ] as $url)
        <url>
            <loc>{{ $url }}</loc>
            <changefreq>weekly</changefreq>
        </url>
    @endforeach
    @foreach($vehicles as $v)
        <url>
            <loc>{{ route('fleet.show', $v->id) }}</loc>
            <lastmod>{{ $v->updated_at?->toAtomString() }}</lastmod>
            <changefreq>daily</changefreq>
        </url>
    @endforeach
    @foreach($posts as $p)
        <url>
            <loc>{{ route('pages.blogs.show', $p->slug) }}</loc>
            <lastmod>{{ $p->updated_at?->toAtomString() }}</lastmod>
            <changefreq>monthly</changefreq>
        </url>
    @endforeach
</urlset>
