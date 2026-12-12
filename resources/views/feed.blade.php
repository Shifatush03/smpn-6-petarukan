{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>Berita SMP Negeri 6 Petarukan</title>
        <link>{{ url('/') }}</link>
        <description>Berita, kegiatan, dan prestasi SMP Negeri 6 Petarukan, Kabupaten Pemalang.</description>
        <language>id</language>
        <atom:link href="{{ url('/rss.xml') }}" rel="self" type="application/rss+xml" />
@foreach ($articles as $article)
        <item>
            <title>{{ $article->title }}</title>
            <link>{{ url('/berita/'.$article->slug) }}</link>
            <guid isPermaLink="true">{{ url('/berita/'.$article->slug) }}</guid>
            <pubDate>{{ $article->created_at->toRssString() }}</pubDate>
            <category>{{ $article->category }}</category>
            <description>{{ \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags($article->body_html))), 300) }}</description>
        </item>
@endforeach
    </channel>
</rss>
