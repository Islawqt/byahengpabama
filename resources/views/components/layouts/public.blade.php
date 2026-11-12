@props([
    'title' => null,
    'description' => null,
    // narrow (560), page (1200) or admin (1680)
    'width' => 'narrow',
    'themeDefault' => 'system',
    'active' => null, // track | announcements
])
<x-layouts.base :title="$title" :description="$description" :theme-default="$themeDefault">
    @isset($head)
        <x-slot:head>{{ $head }}</x-slot:head>
    @endisset

    <div class="page">
        <header class="app-header">
            <div class="wrap wrap-{{ $width }} app-header-inner">
                <a class="brand-mark" href="{{ route('welcome') }}" aria-label="{{ __('ByahengPabama home') }}">
                    <x-ui.logo :height="30" />
                    <span class="brand-text">Byaheng<span class="brand-accent">Pabama</span></span>
                </a>
                <nav class="app-nav" aria-label="{{ __('Main') }}">
                    <a href="{{ route('passenger') }}" @if ($active === 'track') aria-current="page" @endif>{{ __('Track a bus') }}</a>
                    <a href="{{ route('announcements.index') }}" @if ($active === 'announcements') aria-current="page" @endif>{{ __('Announcements') }}</a>
                </nav>
                <div class="app-header-actions">
                    {{ $actions ?? '' }}
                    <x-ui.lang-switch />
                    <x-ui.theme-toggle />
                </div>
            </div>
        </header>

        <main id="main" class="page-main">
            <div class="wrap wrap-{{ $width }}">
                {{ $slot }}
            </div>
        </main>

        <footer class="app-footer">
            <div class="wrap wrap-{{ $width }} footer-inner">
                @isset($footer)<div class="footer-note">{{ $footer }}</div>@endisset
                <nav class="footer-links" aria-label="{{ __('More') }}">
                    <a href="{{ route('passenger') }}">{{ __('Track a bus') }}</a>
                    <a href="{{ route('announcements.index') }}">{{ __('Announcements') }}</a>
                    <a href="{{ route('login') }}">{{ __('Staff log in') }}</a>
                </nav>
                <p>{{ __('Pabama Corporation · CDO Agora Terminal ↔ Kibawe, Bukidnon') }}</p>
            </div>
        </footer>
    </div>
</x-layouts.base>
