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
    $counts = ['complaints' => $newComplaints, 'lost' => $lostLooking];
    // The sidebar: single pages, and dropdown groups on computers.
    $nav = ['tracking', 'buses', 'routes', 'bulletins',
        ['id' => 'complaints', 'label' => 'Complaints', 'icon' => 'mail', 'keys' => ['complaints', 'lost']],
        ['id' => 'reports', 'label' => 'Reports', 'icon' => 'chart', 'keys' => ['analytics', 'activity']],
        ['id' => 'system', 'label' => 'System', 'icon' => 'monitor', 'keys' => ['accounts', 'devices', 'backups', 'settings']],
    ];
    $user = auth()->user();
    $initials = $user->initials();
    $updates = \App\Support\AdminUpdates::for($user);
@endphp
<x-layouts.base :title="$title">
    @isset($head)
        <x-slot:head>{{ $head }}</x-slot:head>
    @endisset

    {{-- Computers: the sidebar can fold to icons (the droplet on its edge). Set before the
         sidebar is drawn, so a folded sidebar doesn't flash open on every page. --}}
    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">try { if (localStorage.getItem('admin-mini') === '1') document.documentElement.classList.add('admin-mini'); } catch (e) {}</script>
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
                    @foreach ($nav as $entry)
                        @if (is_string($entry))
                            @php([$route, $label, $icon] = $links[$entry])
                            <a href="{{ route($route) }}" @if ($active === $entry) aria-current="page" @endif>
                                <x-ui.icon :name="$icon" /><span>{{ $label }}</span>
                            </a>
                        @else
                            {{-- Computers: a dropdown group (open while you're on one of its pages).
                                 Phones: the group melts away and its pages sit in the More grid. --}}
                            @php($open = in_array($active, $entry['keys'], true))
                            @php($groupCount = collect($entry['keys'])->sum(fn ($k) => $counts[$k] ?? 0))
                            <div class="admin-group{{ $open ? ' is-open' : '' }}" data-admin-group>
                                <button type="button" class="admin-group-head" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="admin-group-{{ $entry['id'] }}" @if ($open) data-current @endif>
                                    <x-ui.icon :name="$entry['icon']" /><span>{{ $entry['label'] }}</span>
                                    @if ($groupCount)<span class="admin-count" title="Need attention">{{ $groupCount }}</span>@endif
                                    <x-ui.icon name="chevron-down" class="admin-group-chev" />
                                </button>
                                <div class="admin-sub" id="admin-group-{{ $entry['id'] }}"><div>
                                    @foreach ($entry['keys'] as $key)
                                        @php([$route, $label, $icon] = $links[$key])
                                        <a href="{{ route($route) }}" @if ($active === $key) aria-current="page" @endif>
                                            <x-ui.icon :name="$icon" /><span>{{ $label }}</span>
                                            @if ($counts[$key] ?? 0)<span class="admin-count" title="{{ $key === 'lost' ? 'Lost items still being looked for' : 'New complaints' }}">{{ $counts[$key] }}</span>@endif
                                        </a>
                                    @endforeach
                                </div></div>
                            </div>
                        @endif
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
                    {{-- Folded sidebar: the first tap on the door opens the sidebar and
                         lights up Log out; the second tap logs out (admin-updates.js). --}}
                    <form method="POST" action="{{ route('logout') }}" data-admin-logout>
                        @csrf
                        <x-ui.button type="submit" variant="quiet" size="sm" icon="door" title="Log out">Log out</x-ui.button>
                        <span class="admin-logout-hint" role="status" data-admin-logout-hint></span>
                    </form>
                </div>
            </div>
        </aside>
        <button type="button" class="admin-fold" data-admin-fold aria-label="Hide sidebar labels" title="Hide sidebar">
            <svg class="admin-fold-shape" viewBox="0 0 28 64" aria-hidden="true" focusable="false"><path d="M0 0 C0 10 4 14 10 18 C20 24 26 26 26 32 C26 38 20 40 10 46 C4 50 0 54 0 64 Z" /></svg>
            <span class="admin-fold-arrow" aria-hidden="true"></span>
        </button>
        <div class="admin-tip" data-admin-tip hidden></div>
        <div class="admin-scrim" data-admin-menu hidden></div>

        <main id="main" class="admin-main">
            {{-- Updates, top right (desktop; phones have it in the top bar). --}}
            <div class="admin-corner"><x-admin.updates-bell :count="$updates['count']" /></div>
            <x-admin.updates-panel :updates="$updates" />
            <x-admin.forward-sheet />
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
