<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($paths as $path)@foreach($locales as $locale)
<url><loc>{{ \App\Support\PublicSite::url($path, $locale) }}</loc>@foreach($locales as $alternate)<xhtml:link rel="alternate" hreflang="{{ $alternate }}" href="{{ \App\Support\PublicSite::url($path, $alternate) }}" />@endforeach<xhtml:link rel="alternate" hreflang="x-default" href="{{ \App\Support\PublicSite::url($path, 'ar') }}" /></url>
@endforeach
@endforeach
</urlset>
