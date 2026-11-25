@props(['title', 'active' => null, 'heading' => null, 'intro' => null])
@php
    $links = [
        'tracking' => ['admin', 'Bus tracking', 'bus'],
        'analytics' => ['admin.analytics', 'Analytics', 'chart'],
        'buses' => ['admin.buses.index', 'Buses', 'bus'],
        'routes' => ['admin.routes', 'Routes & fares', 'pin'],
        'bulletins' => ['admin.announcements.index', 'Bulletins', 'info'],
        'accounts' => ['admin.accounts.index', 'Accounts', 'check-circle'],
        'settings' => ['admin.settings', 'Settings', 'clock'],
    ];
@endphp
<x-layouts.base :title="$title">
    @isset($head)
        <x-slot:head>{{ $head }}</x-slot:head>
    @endisset

    <div class="admin-shell">
        <aside class="admin-side">
            <a class="brand-mark" href="{{ route('admin') }}" aria-label="ByahengPabama admin">
                <x-ui.logo :height="28" />
                <span class="brand-text">Byaheng<span class="brand-accent">Pabama</span></span>
                @if (config('app.demo'))<x-ui.badge tone="warn" title="Demo database: data is refreshed each time demo.bat starts">Demo</x-ui.badge>@endif
            </a>
            <nav class="admin-nav" aria-label="Admin">
                @foreach ($links as $key => [$route, $label, $icon])
                    <a href="{{ route($route) }}" @if ($active === $key) aria-current="page" @endif>
                        <x-ui.icon :name="$icon" /><span>{{ $label }}</span>
                    </a>
                @endforeach
                <span class="admin-nav-divider" aria-hidden="true"></span>
                <a href="{{ route('inspector') }}"><x-ui.icon name="check" /><span>Inspector view</span></a>
                <a href="{{ route('passenger') }}"><x-ui.icon name="arrow-right" /><span>Passenger view</span></a>
            </nav>
            <div class="admin-user">
                <p class="admin-user-name">{{ auth()->user()->name }}</p>
                <p class="admin-user-email">{{ auth()->user()->email }}</p>
                <div class="admin-user-actions">
                    <x-ui.help-button />
                    <x-ui.button variant="quiet" size="sm" :href="route('profile.edit')">Profile</x-ui.button>
                    <x-ui.theme-toggle />
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-ui.button type="submit" variant="quiet" size="sm">Log out</x-ui.button>
                    </form>
                </div>
            </div>
        </aside>

        <main id="main" class="admin-main">
            <x-ui.toast />
            @if ($heading)
                <div class="section-header">
                    <div>
                        <h1 class="text-2xl">{{ $heading }}</h1>
                        @if ($intro)<p class="lede mt-1 max-w-3xl">{{ $intro }}</p>@endif
                    </div>
                    {{ $actions ?? '' }}
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
