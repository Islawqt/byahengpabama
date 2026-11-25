{{-- Opening screen of the installed app (home-screen icon): a little Pabama
     double-decker drives until the page is ready. Only once per visit, and
     only when opened as an app; a normal browser tab never sees it. --}}
<div class="app-splash" aria-hidden="true">
    <div class="splash-stage">
        <svg class="splash-bus" viewBox="0 0 240 132" focusable="false">
            <g class="splash-speed" stroke-linecap="round">
                <line x1="2" y1="46" x2="26" y2="46" />
                <line x1="10" y1="66" x2="30" y2="66" />
                <line x1="0" y1="86" x2="22" y2="86" />
            </g>
            <g class="splash-body">
                {{-- body --}}
                <path d="M40 22 Q40 12 52 12 H206 Q222 12 226 28 L232 70 V94 Q232 100 226 100 H44 Q40 100 40 94 Z" fill="#EE5524" />
                {{-- black upper fairing that sweeps down the front, as on the real bus --}}
                <path d="M52 12 H206 Q222 12 226 28 L232 70 H214 L208 40 Q205 30 196 30 H40 V22 Q40 12 52 12 Z" fill="#17181A" />
                {{-- upper deck windows --}}
                <rect x="46" y="17" width="150" height="11" rx="3" fill="#2A2C30" />
                {{-- lower windows and door --}}
                <rect x="72" y="50" width="78" height="20" rx="3" fill="#202226" />
                <rect x="158" y="44" width="20" height="44" rx="3" fill="#2B2D31" />
                {{-- windshield --}}
                <path d="M212 40 L226 40 L230 70 L216 70 Z" fill="#202226" />
                {{-- livery sun --}}
                <circle cx="58" cy="60" r="9" fill="#FFB347" opacity=".9" />
                {{-- headlight and bumper --}}
                <rect x="222" y="80" width="10" height="5" rx="2" fill="#FFF4D6" />
                <rect x="200" y="92" width="32" height="6" rx="3" fill="#C9401A" />
            </g>
            {{-- wheels: two at the back, one at the front --}}
            <g class="splash-wheel"><circle cx="78" cy="102" r="12" fill="#151517" /><circle cx="78" cy="102" r="5" fill="#C9CBD0" /><path d="M78 92 V112 M68 102 H88" stroke="#4A4C51" stroke-width="2" /></g>
            <g class="splash-wheel"><circle cx="106" cy="102" r="12" fill="#151517" /><circle cx="106" cy="102" r="5" fill="#C9CBD0" /><path d="M106 92 V112 M96 102 H116" stroke="#4A4C51" stroke-width="2" /></g>
            <g class="splash-wheel"><circle cx="200" cy="102" r="12" fill="#151517" /><circle cx="200" cy="102" r="5" fill="#C9CBD0" /><path d="M200 92 V112 M190 102 H210" stroke="#4A4C51" stroke-width="2" /></g>
            {{-- road --}}
            <line class="splash-road" x1="0" y1="122" x2="240" y2="122" />
        </svg>
        <p class="splash-text">{{ __('Loading') }}<span class="splash-dots"><span>.</span><span>.</span><span>.</span></span></p>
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
