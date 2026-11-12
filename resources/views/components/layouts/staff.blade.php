@props(['title'])
{{-- Signed-in pages outside the admin area (profile, password change). --}}
<x-layouts.base :title="$title">
    <div class="page">
        <header class="app-header app-header-busy">
            <div class="wrap wrap-narrow app-header-inner">
                <a class="brand-mark" href="{{ route('dashboard') }}" aria-label="ByahengPabama: my page">
                    <x-ui.logo :height="28" />
                    <span class="brand-text">Byaheng<span class="brand-accent">Pabama</span></span>
                </a>
                <div class="app-header-actions">
                    <x-ui.theme-toggle />
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-ui.button type="submit" variant="quiet" size="sm">Log out</x-ui.button>
                    </form>
                </div>
            </div>
        </header>
        <main id="main" class="page-main">
            <div class="wrap wrap-narrow">{{ $slot }}</div>
        </main>
    </div>
</x-layouts.base>
