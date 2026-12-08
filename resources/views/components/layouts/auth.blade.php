@props(['title', 'heading' => null, 'intro' => null])
{{-- Login, password and account pages: plain and centered, like a sign-in
     page should be. A thin red line on top, the logo, then the form. --}}
<x-layouts.base :title="$title" :noindex="true">
    <div class="auth-shell auth-plain">
        <div class="auth-top"><x-ui.lang-switch /><x-ui.theme-toggle /></div>
        <main id="main" class="auth-main">
            <a class="auth-brand" href="{{ route('welcome') }}" aria-label="ByahengPabama">
                <x-ui.logo :height="64" />
            </a>
            <div class="auth-body">
                @if ($heading)<h1 class="auth-title">{{ $heading }}</h1>@endif
                @if ($intro)<p class="auth-intro">{{ $intro }}</p>@endif
                <div class="{{ $heading || $intro ? 'mt-5' : '' }}">{{ $slot }}</div>
            </div>
            <div class="auth-footer">{{ $footer ?? __('Pabama Corporation · for staff only') }}</div>
        </main>
    </div>
</x-layouts.base>
