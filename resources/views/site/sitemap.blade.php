{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
{{-- resources/views/site/sitemap.blade.php --}}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($urls as $url)
    <url><loc>{{ $url }}</loc></url>
@endforeach
</urlset>
