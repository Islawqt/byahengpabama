@props([
    'title' => null,
    'description' => null,
    // 'system' follows the phone/OS; 'light' is the inspector default.
    'themeDefault' => 'system',
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme-default="{{ $themeDefault }}" @if ($themeDefault !== 'system') data-theme="{{ $themeDefault }}" @endif>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title ? $title.' · ByahengPabama' : 'ByahengPabama' }}</title>
@if ($description)
<meta name="description" content="{{ $description }}">
@endif
<meta name="theme-color" content="#F4F3EF">
@include('partials.icons')
{{-- Set the theme before any CSS paints, so there is no flash of the wrong one. --}}
<script>
(function (d) {
    var r = d.documentElement, p, t, m;
    try { p = localStorage.getItem('bp-theme'); } catch (e) {}
    if (p !== 'light' && p !== 'dark' && p !== 'system') p = r.getAttribute('data-theme-default') || 'system';
    t = p === 'system' ? (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : p;
    r.setAttribute('data-theme-pref', p);
    r.setAttribute('data-theme', t);
    r.style.colorScheme = t;
    r.className += ' js';
    m = d.querySelector('meta[name="theme-color"]');
    if (m) m.setAttribute('content', t === 'dark' ? '#121212' : '#F4F3EF');
})(document);
</script>
@vite(['resources/css/app.css', 'resources/js/ui.js'])
{{-- Start fetching a page as soon as a link is pressed or hovered, so it opens faster. --}}
<script type="speculationrules">{"prefetch":[{"where":{"and":[{"href_matches":"/*"},{"not":{"href_matches":["/lang/*","/logout","/admin/analytics/export*"]}}]},"eagerness":"moderate"}]}</script>
{{ $head ?? '' }}
</head>
<body {{ $attributes }}>
<a class="skip-link" href="#main">Skip to content</a>
{{ $slot }}
</body>
</html>
