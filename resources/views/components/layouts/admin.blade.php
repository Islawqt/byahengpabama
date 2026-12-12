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
        'lost' => ['admin.lost.index', 'Lost items', 'search'],
        'analytics' => ['admin.analytics', 'Analytics', 'chart'],
        'accounts' => ['admin.accounts.index', 'Accounts', 'check-circle'],
        'activity' => ['admin.activity', 'Activity', 'refresh'],
        'devices' => ['admin.devices', 'Devices', 'pin'],
        'backups' => ['admin.backups', 'Backups', 'download'],
        'settings' => ['admin.settings', 'Settings', 'clock'],
    ];
    $newComplaints = \App\Models\Complaint::where('status', 'new')->count();
    $lostLooking = \App\Models\LostItemReport::where('status', 'looking')->count();
    $user = auth()->user();
    $initials = $user->initials();
    $updates = \App\Support\AdminUpdates::for($user);
@endphp
<x-layouts.base :title="$title">
    @isset($head)
        <x-slot:head>{{ $head }}</x-slot:head>
    @endisset

    <div class="admin-shell">
        <aside class="admin-side" data-admin-side>
            <div class="admin-top">
                {{-- You: your initials, name and role. Tap to open your profile. --}}
                <a class="admin-brand" href="{{ route('profile.edit') }}" @if ($active === 'profile') aria-current="page" @endif aria-label="Your profile: {{ $user->name }}">
                    <span class="admin-disc admin-initials" aria-hidden="true">
                        @if ($user->avatarUrl())<img class="admin-photo" src="{{ $user->avatarUrl() }}" alt="" width="80" height="80">@else{{ $initials }}@endif
                    </span>
                    <span class="admin-brand-text">
                        <b>{{ $user->name }}</b>
                        <small>Admin @if (config('app.demo'))<x-ui.badge tone="warn" title="Demo database: sample data, reset every night">Demo</x-ui.badge>@endif</small>
                    </span>
                </a>
                {{-- Phones and tablets: Help and Updates stay at the top (the theme is in More). --}}
                <div class="admin-top-actions">
                    <x-ui.help-button />
                    <x-admin.updates-bell :count="$updates['count']" />
                </div>
            </div>
            <div class="admin-panel" id="admin-panel">
                <nav class="admin-nav" aria-label="Admin">
                    @foreach ($links as $key => [$route, $label, $icon])
                        <a href="{{ route($route) }}" @if ($active === $key) aria-current="page" @endif>
                            <x-ui.icon :name="$icon" /><span>{{ $label }}</span>
                            @if ($key === 'complaints' && $newComplaints)<span class="admin-count" title="New complaints">{{ $newComplaints }}</span>@endif
                            @if ($key === 'lost' && $lostLooking)<span class="admin-count" title="Lost items still being looked for">{{ $lostLooking }}</span>@endif
                        </a>
                    @endforeach
                    {{-- Temporary: jump to the other views while testing. To be removed. --}}
                    <p class="admin-nav-label">Testing shortcuts · to be removed</p>
                    <a href="{{ route('inspector') }}"><x-ui.icon name="check" /><span>Inspector view</span></a>
                    <a href="{{ route('passenger') }}"><x-ui.icon name="arrow-right" /><span>Passenger view</span></a>
                </nav>
                {{-- Bottom: the theme switch, Help and Log out. Profile is the circle at the top. --}}
                <div class="admin-theme">
                    <span>Dark mode</span>
                    <x-ui.theme-toggle />
                </div>
                <div class="admin-user">
                    <x-ui.help-button />
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-ui.button type="submit" variant="quiet" size="sm" icon="arrow-right">Log out</x-ui.button>
                    </form>
                </div>
            </div>
        </aside>
        <div class="admin-scrim" data-admin-menu hidden></div>

        <main id="main" class="admin-main">
            {{-- Updates, top right (desktop; phones have it in the top bar). --}}
            <div class="admin-corner"><x-admin.updates-bell :count="$updates['count']" /></div>
            <x-admin.updates-panel :updates="$updates" />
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
            <button type="button" class="tab admin-more" data-admin-menu aria-expanded="false" aria-controls="admin-panel" @if (in_array($active, ['routes', 'lost', 'analytics', 'accounts', 'activity', 'settings'], true)) aria-current="page" @endif>
                <x-ui.icon name="menu" /><span>More</span>
            </button>
        </nav>
    </div>
    @vite('resources/js/admin-updates.js')
</x-layouts.base>
