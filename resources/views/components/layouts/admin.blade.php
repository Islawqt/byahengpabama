@props(['title', 'active' => null, 'heading' => null, 'intro' => null])
@php
    // [route, label, icon]. "tracking" is the dashboard (kept as the key so pages
    // and tests that pass active="tracking" keep working).
    $links = [
        'tracking' => ['admin', 'Dashboard', 'home'],
        'buses' => ['admin.buses.index', 'Buses', 'bus'],
        'routes' => ['admin.routes', 'Routes & fares', 'pin'],
        'bulletins' => ['admin.announcements.index', 'News', 'megaphone'],
        'complaints' => ['admin.complaints.index', 'Complaints', 'mail'],
        'analytics' => ['admin.analytics', 'Analytics', 'chart'],
        'accounts' => ['admin.accounts.index', 'Accounts', 'check-circle'],
        'activity' => ['admin.activity', 'Activity', 'refresh'],
        'settings' => ['admin.settings', 'Settings', 'clock'],
    ];
    $newComplaints = \App\Models\Complaint::where('status', 'new')->count();
    $user = auth()->user();
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<x-layouts.base :title="$title">
    @isset($head)
        <x-slot:head>{{ $head }}</x-slot:head>
    @endisset

    <div class="admin-shell">
        <aside class="admin-side" data-admin-side>
            <div class="admin-top">
                <a class="admin-brand" href="{{ route('admin') }}" aria-label="ByahengPabama admin">
                    <span class="admin-disc"><img src="{{ asset('images/pabama-logo-small.svg') }}" alt="" width="40" height="40"></span>
                    <span class="admin-brand-text">
                        <b>Pabama Admin</b>
                        <small>ByahengPabama @if (config('app.demo'))<x-ui.badge tone="warn" title="Demo database: sample data, reset every night">Demo</x-ui.badge>@endif</small>
                    </span>
                </a>
                {{-- Phones and tablets: Help and the theme stay at the top. --}}
                <div class="admin-top-actions">
                    <x-ui.help-button />
                    <x-ui.theme-toggle />
                </div>
            </div>
            <div class="admin-panel" id="admin-panel">
                <nav class="admin-nav" aria-label="Admin">
                    @foreach ($links as $key => [$route, $label, $icon])
                        <a href="{{ route($route) }}" @if ($active === $key) aria-current="page" @endif>
                            <x-ui.icon :name="$icon" /><span>{{ $label }}</span>
                            @if ($key === 'complaints' && $newComplaints)<span class="admin-count" title="New complaints">{{ $newComplaints }}</span>@endif
                        </a>
                    @endforeach
                    <span class="admin-nav-divider" aria-hidden="true"></span>
                    <a href="{{ route('inspector') }}"><x-ui.icon name="check" /><span>Inspector view</span></a>
                    <a href="{{ route('passenger') }}"><x-ui.icon name="arrow-right" /><span>Passenger view</span></a>
                </nav>
                <div class="admin-user">
                    <span class="admin-avatar" aria-hidden="true">{{ $initials }}</span>
                    <div class="min-w-0">
                        <p class="admin-user-name">{{ $user->name }}</p>
                        <p class="admin-user-email">{{ $user->email }}</p>
                    </div>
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
            </div>
        </aside>
        <div class="admin-scrim" data-admin-menu hidden></div>

        <main id="main" class="admin-main">
            <x-ui.toast />
            @if ($heading)
                <div class="section-header admin-head">
                    <div>
                        <h1>{{ $heading }}</h1>
                        @if ($intro)<p class="lede mt-1 max-w-3xl">{{ $intro }}</p>@endif
                    </div>
                    {{ $actions ?? '' }}
                </div>
            @endif
            {{ $slot }}
        </main>

        {{-- Phones and tablets: the most used pages one tap away; the rest under More. --}}
        <nav class="tabbar admin-tabbar" aria-label="Admin shortcuts">
            @foreach (['tracking', 'buses', 'complaints', 'bulletins'] as $key)
                @php([$route, $label, $icon] = $links[$key])
                <a class="tab" href="{{ route($route) }}" @if ($active === $key) aria-current="page" @endif>
                    <x-ui.icon :name="$icon" /><span>{{ $label }}</span>
                    @if ($key === 'complaints' && $newComplaints)<span class="admin-count admin-count-tab">{{ $newComplaints }}</span>@endif
                </a>
            @endforeach
            <button type="button" class="tab admin-more" data-admin-menu aria-expanded="false" aria-controls="admin-panel" @if (in_array($active, ['routes', 'analytics', 'accounts', 'activity', 'settings'], true)) aria-current="page" @endif>
                <x-ui.icon name="menu" /><span>More</span>
            </button>
        </nav>
    </div>
</x-layouts.base>
