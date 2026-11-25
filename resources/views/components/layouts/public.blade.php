@props([
    'title' => null,
    'description' => null,
    'documentTitle' => null,
    // narrow (560), page (1200) or admin (1680)
    'width' => 'narrow',
    'themeDefault' => 'system',
    'active' => null, // track | announcements
])
<x-layouts.base :title="$title" :document-title="$documentTitle" :description="$description" :theme-default="$themeDefault">
    @isset($head)
        <x-slot:head>{{ $head }}</x-slot:head>
    @endisset

    <div class="page has-tabbar">
        <header class="app-header">
            <div class="wrap wrap-page app-header-inner">
                <a class="brand-mark" href="{{ route('welcome') }}" aria-label="{{ __('ByahengPabama home') }}">
                    <x-ui.logo :height="30" />
                    <span class="brand-text">Byaheng<span class="brand-accent">Pabama</span></span>
                </a>
                <nav class="app-nav" aria-label="{{ __('Main') }}">
                    <a href="{{ route('passenger') }}" @if ($active === 'track') aria-current="page" @endif>{{ __('Track a bus') }}</a>
                    <a href="{{ route('fares') }}" @if ($active === 'fares') aria-current="page" @endif>{{ __('Fares') }}</a>
                    <a href="{{ route('announcements.index') }}" @if ($active === 'announcements') aria-current="page" @endif>{{ __('Announcements') }}</a>
                </nav>
                <div class="app-header-actions">
                    {{ $actions ?? '' }}
                    <x-ui.help-button />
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
            <div class="wrap wrap-page footer-inner">
                @php($company = app(\App\Support\Settings::class))
                <div class="footer-company">
                    <p class="footer-name">Pabama Corporation</p>
                    <p class="footer-note">{{ __('Bus line between CDO Agora Terminal and Kibawe, Bukidnon.') }}</p>
                </div>
                <dl class="footer-details">
                    <div><dt><x-ui.icon name="phone" /><span>{{ __('Hotline') }}</span></dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $company->get('company.hotline')) }}">{{ $company->get('company.hotline') }}</a></dd></div>
                    <div><dt><x-ui.icon name="mail" /><span>{{ __('Email') }}</span></dt><dd>{{ $company->get('company.email') }}</dd></div>
                    <div><dt><x-ui.icon name="clock" /><span>{{ __('Hours') }}</span></dt><dd>{{ $company->get('company.hours') }}</dd></div>
                    <div><dt><x-ui.icon name="pin" /><span>{{ __('Office') }}</span></dt><dd>{{ $company->get('company.address') }}</dd></div>
                </dl>
                <p class="footer-legal">
                    <span>&copy; {{ now()->year }} Pabama Corporation</span>
                    <a href="{{ route('privacy') }}">{{ __('Data Privacy') }}</a>
                </p>
            </div>
        </footer>

        @include('partials.helper')

        {{-- Phones: the main pages are one thumb-tap away. --}}
        <nav class="tabbar" aria-label="{{ __('Main') }}">
            <a class="tab" href="{{ route('welcome') }}" @if (request()->routeIs('welcome')) aria-current="page" @endif><x-ui.icon name="home" /><span>{{ __('Home') }}</span></a>
            <a class="tab" href="{{ route('passenger') }}" @if ($active === 'track') aria-current="page" @endif><x-ui.icon name="bus" /><span>{{ __('Track a bus') }}</span></a>
            <a class="tab" href="{{ route('fares') }}" @if ($active === 'fares') aria-current="page" @endif><x-ui.icon name="calculator" /><span>{{ __('Fares') }}</span></a>
            <a class="tab" href="{{ route('announcements.index') }}" @if ($active === 'announcements') aria-current="page" @endif><x-ui.icon name="megaphone" /><span>{{ __('News') }}</span></a>
            {{-- Phones: Pabama Helper sits in the tab bar, so it never covers the bus list. --}}
            <button type="button" class="tab helper-tab" data-helper-open aria-label="{{ __('Ask Pabama Helper') }}" hidden><x-ui.icon name="chat" /><span>{{ __('Helper') }}</span></button>
        </nav>
    </div>
</x-layouts.base>
