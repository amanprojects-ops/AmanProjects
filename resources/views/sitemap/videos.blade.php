<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">
@foreach($videos as $video)
    <url>
        <loc>{{ route('videos.show', $video->slug) }}</loc>
        <lastmod>{{ $video->updated_at ? $video->updated_at->tz('UTC')->toAtomString() : now()->tz('UTC')->toAtomString() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.85</priority>
        <video:video>
            <video:thumbnail_loc>{{ $video->thumbnail_url }}</video:thumbnail_loc>
            <video:title><![CDATA[{{ $video->title }}]]></video:title>
            <video:description><![CDATA[{{ \Illuminate\Support\Str::limit(strip_tags((string) ($video->description ?: $video->title)), 2048) }}]]></video:description>
            <video:player_loc>{{ $video->embed_url }}</video:player_loc>
            <video:publication_date>{{ ($video->published_at ?? $video->created_at ?? now())->tz('UTC')->toAtomString() }}</video:publication_date>
            <video:family_friendly>yes</video:family_friendly>
        </video:video>
    </url>
@endforeach
</urlset>
