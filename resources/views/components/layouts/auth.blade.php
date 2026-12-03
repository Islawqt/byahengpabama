@props(['title', 'heading' => null, 'intro' => null])
{{-- Login, password and account pages: the Pabama bus on one side, the form
     on the other (on phones the bus sits above the form). --}}
<x-layouts.base :title="$title" :noindex="true">
    <div class="auth-shell auth-split">
        <aside class="auth-visual" aria-hidden="true">
            <div class="auth-visual-text">
                <p class="auth-visual-name">Pabama Corporation</p>
                <p class="auth-visual-note">{{ __('Bus line between CDO Agora Terminal and Kibawe, Bukidnon.') }}</p>
            </div>
            <img class="auth-visual-bus" src="{{ asset('images/pabama-bus-single-1000.webp') }}"
                srcset="{{ asset('images/pabama-bus-single-500.webp') }} 500w, {{ asset('images/pabama-bus-single-1000.webp') }} 1000w"
                sizes="(min-width: 900px) 46vw, 80vw" width="1026" height="651" alt="" decoding="async" fetchpriority="high">
            <span class="auth-visual-road"></span>
        </aside>
        <div class="auth-side">
        <div class="auth-top"><x-ui.lang-switch /><x-ui.theme-toggle /></div>
        <main id="main" class="auth-main">
            <a class="auth-brand" href="{{ route('welcome') }}">
                <x-ui.logo :height="48" />
                <span class="auth-brand-name">Byaheng<span class="brand-accent">Pabama</span></span>
            </a>
            <div class="card p-5 sm:p-6">
                @if ($heading)<h1 class="text-2xl">{{ $heading }}</h1>@endif
                @if ($intro)<p class="lede mt-2">{{ $intro }}</p>@endif
                <div class="{{ $heading || $intro ? 'mt-5' : '' }}">{{ $slot }}</div>
            </div>
            <div class="auth-footer">{{ $footer ?? __('Pabama Corporation · for staff only') }}</div>
        </main>
        </div>
    </div>
</x-layouts.base>
