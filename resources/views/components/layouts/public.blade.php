@props([
    'title' => null,
    'description' => null,
    // narrow (560), page (1200) or admin (1680)
    'width' => 'narrow',
    'themeDefault' => 'system',
])
<x-layouts.base :title="$title" :description="$description" :theme-default="$themeDefault">
    @isset($head)
        <x-slot:head>{{ $head }}</x-slot:head>
    @endisset

    <div class="page">
        <header class="app-header">
            <div class="wrap wrap-{{ $width }} app-header-inner">
                <a class="brand-mark" href="{{ route('welcome') }}" aria-label="ByahengPabama home">
                    <x-ui.logo :height="28" />
                    <span class="brand-text">Byaheng<span class="brand-accent">Pabama</span></span>
                </a>
                <div class="app-header-actions">
                    {{ $actions ?? '' }}
                    <x-ui.theme-menu />
                </div>
            </div>
        </header>

        <main id="main" class="page-main">
            <div class="wrap wrap-{{ $width }}">
                {{ $slot }}
            </div>
        </main>

        @isset($footer)
            <footer class="app-footer">
                <div class="wrap wrap-{{ $width }}">{{ $footer }}</div>
            </footer>
        @endisset
    </div>
</x-layouts.base>
