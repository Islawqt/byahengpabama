@props(['title', 'heading' => null, 'intro' => null])
{{-- Login, password and account pages: one centred column. --}}
<x-layouts.base :title="$title" :noindex="true">
    <div class="auth-shell">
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
</x-layouts.base>
