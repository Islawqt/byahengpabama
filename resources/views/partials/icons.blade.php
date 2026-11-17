{{-- Browsers that support it use the SVG; the .ico is the fallback. Phones'
     home-screen icons (apple-touch, manifest) must be PNG. --}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
{{-- Google Search shows a square icon that is a multiple of 48 px beside the result. --}}
<link rel="icon" href="{{ asset('images/icon-192.png') }}" type="image/png" sizes="192x192">
<link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset($manifest ?? 'site.webmanifest') }}">
