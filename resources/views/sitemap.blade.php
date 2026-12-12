{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>{{ $app->url('/') }}</loc></url>@foreach($projects as $item)<url><loc>{{ $app->url('/work/'.rawurlencode($item->slug)) }}</loc><lastmod>{{ $item->updated_at->toAtomString() }}</lastmod></url>@endforeach</urlset>
