@props([
    'title' => null,
    'description' => null,
    'documentTitle' => null,
    // narrow (560), page (1200) or admin (1680)
    'width' => 'narrow',
    'themeDefault' => 'system',
    'active' => null, // track | announcements
    // Home (landing page) on a computer: About us, News, Help, language,
    // light/dark and Get the app in the header. Phones keep their header.
    'home' => false,
])
<x-layouts.base :title="$title" :document-title="$documentTitle" :description="$description" :theme-default="$themeDefault">
    @isset($head)
        <x-slot:head>{{ $head }}</x-slot:head>
    @endisset

    <div class="page has-tabbar">
        <header @class(['app-header', 'home-header' => $home])>
            <div class="wrap wrap-page app-header-inner">
                <a class="brand-mark" href="{{ route('welcome') }}" aria-label="{{ __('ByahengPabama home') }}">
                    <x-ui.logo :height="30" />
                    <span class="brand-text">Byaheng<span class="brand-accent">Pabama</span></span>
                </a>
                <nav class="app-nav" aria-label="{{ __('Main') }}">
                    @if ($home)
                        {{-- No About us page yet: this goes to the company note in the footer. --}}
                        <a href="#about">{{ __('About us') }}</a>
                        <a href="{{ route('announcements.index') }}">{{ __('News') }}</a>
                    @else
                        <a href="{{ route('passenger') }}" @if ($active === 'track') aria-current="page" @endif>{{ __('Track a bus') }}</a>
                        <a href="{{ route('fares') }}" @if ($active === 'fares') aria-current="page" @endif>{{ __('Fares') }}</a>
                        <a href="{{ route('announcements.index') }}" @if ($active === 'announcements') aria-current="page" @endif>{{ __('News') }}</a>
                    @endif
                </nav>
                <div class="app-header-actions">
                    {{ $actions ?? '' }}
                    <x-ui.help-button />
                    <x-ui.lang-switch />
                    <x-ui.theme-toggle />
                    @if ($home)
                        <a class="btn btn-primary btn-sm header-app" href="{{ route('app') }}"><x-ui.icon name="phone-screen" />{{ __('Get the app') }}</a>
                    @endif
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
                <div class="footer-company" @if ($home) id="about" @endif>
                    <p class="footer-name">Pabama Corporation</p>
                    <p class="footer-note">{{ __('Bus line between CDO Agora Terminal and Kibawe, Bukidnon.') }}</p>
                </div>
                {{-- Only real details show: placeholders stay hidden until an admin sets them. --}}
                @php($details = array_filter(['hotline' => $company->real('company.hotline'), 'email' => $company->real('company.email'), 'hours' => $company->real('company.hours'), 'address' => $company->real('company.address')]))
                @if ($details)
                    <dl class="footer-details">
                        @isset($details['hotline'])<div><dt><x-ui.icon name="phone" /><span>{{ __('Hotline') }}</span></dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $details['hotline']) }}">{{ $details['hotline'] }}</a></dd></div>@endisset
                        @isset($details['email'])<div><dt><x-ui.icon name="mail" /><span>{{ __('Email') }}</span></dt><dd><a href="mailto:{{ $details['email'] }}">{{ $details['email'] }}</a></dd></div>@endisset
                        @isset($details['hours'])<div><dt><x-ui.icon name="clock" /><span>{{ __('Hours') }}</span></dt><dd>{{ $details['hours'] }}</dd></div>@endisset
                        @isset($details['address'])<div><dt><x-ui.icon name="pin" /><span>{{ __('Office') }}</span></dt><dd>{{ $details['address'] }}</dd></div>@endisset
                    </dl>
                @endif
                @if ($home)
                    {{-- Home on a computer: the four links from the new layout. Phones keep the row below. --}}
                    <nav class="footer-home desk-only" aria-label="{{ __('More') }}">
                        <a href="{{ route('announcements.index') }}">{{ __('Service updates') }}</a>
                        <a href="{{ route('padala') }}">Pabama Express Padala</a>
                        <a href="{{ route('lost.create') }}">{{ __('Report a lost item') }}</a>
                        <a href="{{ route('privacy') }}">{{ __('Data Privacy') }}</a>
                        <span>&copy; {{ now()->year }} Pabama Corporation</span>
                    </nav>
                @endif
                <p @class(['footer-legal', 'footer-legal-home' => $home])>
                    <span>&copy; {{ now()->year }} Pabama Corporation</span>
                    <a href="{{ route('privacy') }}">{{ __('Data Privacy') }}</a>
                    <a href="{{ route('terms') }}">{{ __('Terms of Use') }}</a>
                    <a href="{{ route('padala') }}">{{ __('Send a parcel') }}</a>
                    <a href="{{ route('app') }}" data-app-for="{{ \App\Support\AndroidApp::available() ? 'android ios' : 'ios' }}" hidden>{{ __('Get the app') }}</a>
                </p>
            </div>
        </footer>

        @include('partials.helper')

        {{-- Asks once whether we may count trips (no names, no ads). Until the
             passenger answers, nothing is counted; "Decline" keeps it that way. --}}
        @if (! in_array(request()->cookie('bp_consent'), ['yes', 'no'], true))
            <section class="consent" data-consent role="region" aria-label="{{ __('Privacy choice') }}">
                <p>{{ __('May we count which stops you look up, without your name, so Pabama can plan trips better? No ads.') }} <a href="{{ route('privacy') }}#trip-counts">{{ __('Privacy') }}</a></p>
                <div class="consent-actions">
                    <button type="button" class="btn btn-secondary" data-consent-answer="no">{{ __('Decline') }}</button>
                    <button type="button" class="btn btn-primary" data-consent-answer="yes">{{ __('Accept') }}</button>
                </div>
            </section>
        @endif

        {{-- Phones: the main pages are one thumb-tap away. The current tab is
             tinted, and the tapped tab lights up at once (ui.js). --}}
        @php($tabs = [
            ['href' => route('welcome'), 'icon' => 'home', 'label' => __('Home'), 'on' => request()->routeIs('welcome')],
            ['href' => route('passenger'), 'icon' => 'bus', 'label' => __('Track a bus'), 'on' => $active === 'track'],
            ['href' => route('fares'), 'icon' => 'calculator', 'label' => __('Fares'), 'on' => $active === 'fares'],
            ['href' => route('announcements.index'), 'icon' => 'megaphone', 'label' => __('News'), 'on' => $active === 'announcements'],
        ])
        <nav class="tabbar" aria-label="{{ __('Main') }}">
            @foreach ($tabs as $tab)
                <a class="tab" href="{{ $tab['href'] }}" @if ($tab['on']) aria-current="page" @endif><x-ui.icon :name="$tab['icon']" /><span>{{ $tab['label'] }}</span></a>
            @endforeach
        </nav>
    </div>
</x-layouts.base>
