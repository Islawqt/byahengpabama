{{-- Browsers that support it use the SVG; the .ico is the fallback. Phones'
     home-screen icons (apple-touch, manifest) must be PNG. --}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('site.webmanifest') }}">
