@props([
    'title' => null,
    'description' => null,
    // The whole <title>, when a page wants more than "Title · ByahengPabama" (the home page).
    'documentTitle' => null,
    // Which installed app this page belongs to: the passenger app or the inspector remote.
    'manifest' => 'site.webmanifest',
    // Staff pages (login, password): keep them out of search results.
    'noindex' => false,
    // 'system' follows the phone/OS; 'light' is the inspector default.
    'themeDefault' => 'system',
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="fx-first" translate="no" data-offline-text="{{ __('No signal. Last update :time (:min min ago). Times may be off.') }}" data-offline-saved="{{ __('No signal. Showing the page from :time (:min min ago).') }}" data-offline-send="{{ __('No signal. Try again.') }}" data-theme-default="{{ $themeDefault }}" @if ($themeDefault !== 'system') data-theme="{{ $themeDefault }}" @endif>
<head>
<meta charset="utf-8">
{{-- Like an app: the page itself can't be pinched, zoomed or dragged sideways (also resources/css/motion.css). --}}
<meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
<link rel="preload" href="/fonts/overpass-var.woff2" as="font" type="font/woff2" crossorigin>
{{-- The site has its own language switch: stop Chrome offering Google Translate. --}}
<meta name="google" content="notranslate">
{{-- When this page was made. A page much older than that came from the phone's saved copy (sw.js), so its live parts refresh at once. --}}
<meta name="bp-made" content="{{ now()->timestamp }}">
<title>{{ $documentTitle ?? ($title ? $title.' · ByahengPabama' : 'ByahengPabama') }}</title>
@if ($description || ! $noindex)
<meta name="description" content="{{ $description ?: __('See where Pabama buses are between CDO Agora Terminal and Kibawe, when the next one arrives, and how much the fare is.') }}">
@endif
{{-- One address per page for Google (no ?query copies), and the demo copy stays out of search. --}}
<link rel="canonical" href="{{ url()->current() }}">
@if (config('app.demo') || $noindex)
<meta name="robots" content="noindex, nofollow">
@endif
{{-- Link preview when the page is shared on Messenger, Facebook, Viber, X, etc. --}}
<meta property="og:type" content="website">
<meta property="og:site_name" content="ByahengPabama">
<meta property="og:title" content="{{ $documentTitle ?? ($title ? $title.' · ByahengPabama' : 'ByahengPabama') }}">
<meta property="og:description" content="{{ $description ?: 'See where Pabama buses are between CDO Agora Terminal and Kibawe, when the next one arrives, and how much the fare is.' }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ asset('images/og-card.jpg') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="A Pabama double-decker bus beside the words: Where's the bus? Now you'll know.">
<meta property="og:locale" content="{{ ['fil' => 'fil_PH', 'ceb' => 'ceb_PH'][app()->getLocale()] ?? 'en_PH' }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#F4F3EF">
@include('partials.icons', ['manifest' => $manifest])
{{-- Lite mode (phones only, not the admin pages): fewer animations. Set before
     the page paints. The person's own choice (the Lite mode switch) wins;
     otherwise: Data Saver, 2 GB of memory or less, 2 cores or less, or an
     earlier check that found this phone slow (ui.js measures it once). --}}
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    try {
        var n = navigator, user = localStorage.getItem('bp-lite-user'), lite = localStorage.getItem('bp-lite');
        if (matchMedia('(pointer: coarse)').matches && !/^\/admin(\/|$)/.test(location.pathname)
            && (user === '1' || (user !== '0' && (lite === '1' || (lite !== '0' && ((n.connection && n.connection.saveData)
                || (n.deviceMemory && n.deviceMemory <= 3) || (n.hardwareConcurrency && n.hardwareConcurrency <= 2))))))) {
            document.documentElement.classList.add('lite');
        }
    } catch (e) {}
</script>
{{-- Set the theme before any CSS paints, so there is no flash of the wrong one. --}}
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    // Installed app, first open this visit: show the driving-bus opening screen.
    try {
        if (matchMedia('(display-mode: standalone)').matches && !sessionStorage.getItem('bp-splash')) {
            document.documentElement.classList.add('show-splash');
            sessionStorage.setItem('bp-splash', '1');
        }
    } catch (e) {}
</script>
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
(function (d) {
    var r = d.documentElement, p, t, m;
    // Each visit starts like the phone; a tap on the switch lasts for this visit only.
    try { localStorage.removeItem('bp-theme'); p = sessionStorage.getItem('bp-theme'); } catch (e) {}
    if (p !== 'light' && p !== 'dark' && p !== 'system') p = r.getAttribute('data-theme-default') || 'system';
    t = p === 'system' ? (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : p;
    r.setAttribute('data-theme-pref', p);
    r.setAttribute('data-theme', t);
    r.style.colorScheme = t;
    r.className += ' js';
    // Text size chosen on this device (admin Settings): kept until changed.
    try { var z = localStorage.getItem('bp-text'); if (z === 's' || z === 'l' || z === 'xl') r.setAttribute('data-text', z); } catch (e) {}
    m = d.querySelector('meta[name="theme-color"]');
    if (m) m.setAttribute('content', t === 'dark' ? '#121212' : '#F4F3EF');
})(document);
</script>
@vite(['resources/css/app.css', 'resources/js/ui.js'])
{{-- Safety net: if the styles failed to load (weak signal, an old saved page
     after an update), drop the saved pages and reload once. --}}
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
addEventListener('load', function () {
    var ok = getComputedStyle(document.documentElement).getPropertyValue('--canvas').trim() !== '';
    try {
        if (ok) { sessionStorage.removeItem('bp-css-retry'); return; }
        if (sessionStorage.getItem('bp-css-retry')) return;
        sessionStorage.setItem('bp-css-retry', '1');
    } catch (e) { return; }
    var go = function () { location.reload(); };
    if (window.caches) caches.keys().then(function (k) { return Promise.all(k.filter(function (n) { return n.indexOf('bp-pages-') === 0; }).map(function (n) { return caches.delete(n); })); }).then(go, go); else go();
});
</script>
{{-- Start fetching a page as soon as a link is pressed or hovered, so it opens faster. --}}
<script type="speculationrules" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">{"prefetch":[{"where":{"and":[{"href_matches":"/*"},{"not":{"href_matches":["/lang/*","/logout","/admin/analytics/report*"]}}]},"eagerness":"moderate"}]}</script>
{{ $head ?? '' }}
</head>
<body {{ $attributes }}>
@include('partials.app-splash')
<a class="skip-link" href="#main">Skip to content</a>
@include('partials.test-notice')
{{ $slot }}
    <x-test-links />
</body>
</html>
