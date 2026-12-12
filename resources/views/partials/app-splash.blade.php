{{-- Opening screen of the installed app (home-screen icon): Pabama red, the
     logo in a white circle with a soft pulse, the name and "by Pabama Tours".
     It continues the phone's own red launch screen (site.webmanifest), then
     fades into the page. Only once per visit, and only when opened as an
     app; a normal browser tab never sees it. --}}
<div class="app-splash" aria-hidden="true">
    <div class="splash-stage">
        <span class="splash-logo"><img src="{{ asset('images/pabama-logo-small.svg') }}" alt="" width="66" height="57"></span>
        <p class="splash-name">ByahengPabama</p>
        <p class="splash-by">{{ __('by Pabama Tours') }}</p>
    </div>
</div>
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var root = document.documentElement;
        if (!root.classList.contains('show-splash')) return;
        function hide() {
            root.classList.add('splash-out');
            setTimeout(function () { root.classList.remove('show-splash', 'splash-out'); }, 380);
        }
        function ready() { setTimeout(hide, Math.max(0, 1100 - performance.now())); }
        if (document.readyState === 'complete') ready(); else addEventListener('load', ready);
        setTimeout(hide, 6000); // never stay stuck on a slow connection
    })();
</script>
