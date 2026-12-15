<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title><![CDATA[{{ $settings['site_title'] ?? 'AmanProjects' }}]]></title>
        <link>{{ url('/') }}</link>
        <description><![CDATA[{{ $settings['meta_description'] ?? '' }}]]></description>
        <language>en-in</language>
        <atom:link href="{{ route('feed.xml') }}" rel="self" type="application/rss+xml" />
        <lastBuildDate>{{ now()->toRfc2822String() }}</lastBuildDate>

@foreach($posts as $post)
        <item>
            <title><![CDATA[{{ $post->title }}]]></title>
            <link>{{ route('blog.show', $post->slug) }}</link>
            <guid isPermaLink="true">{{ route('blog.show', $post->slug) }}</guid>
            <pubDate>{{ ($post->published_at ?? $post->created_at)->toRfc2822String() }}</pubDate>
            <description><![CDATA[{{ $post->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($post->content), 320) }}]]></description>
        </item>
@endforeach

@foreach($videos as $video)
        <item>
            <title><![CDATA[{{ $video->title }}]]></title>
            <link>{{ route('videos.show', $video->slug) }}</link>
            <guid isPermaLink="true">{{ route('videos.show', $video->slug) }}</guid>
            <pubDate>{{ ($video->published_at ?? $video->created_at ?? now())->toRfc2822String() }}</pubDate>
            <description><![CDATA[{{ \Illuminate\Support\Str::limit(strip_tags((string) ($video->description ?: $video->title)), 320) }}]]></description>
        </item>
@endforeach
    </channel>
</rss>
