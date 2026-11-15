@php
    $user = auth()->user();
    $oldBus = (int) old('bus_id');
    $oldRoute = (int) old('bus_route_id');
@endphp
{{-- Line Inspector: report a bus at a checkpoint. Used on a phone, outdoors,
     often one-handed: big tiles, light theme by default, one pinned button. --}}
<x-layouts.base title="Report a bus" theme-default="light">
    <div class="page">
        <header class="app-header">
            <div class="wrap wrap-narrow app-header-inner">
                <a class="brand-mark" href="{{ route('inspector') }}" aria-label="ByahengPabama: report a bus">
                    <x-ui.logo :height="28" />
                    <span class="brand-text">Byaheng<span class="brand-accent">Pabama</span></span>
                    @if (config('app.demo'))<x-ui.badge tone="warn">Demo</x-ui.badge>@endif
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
            <div class="wrap wrap-narrow">
                <div class="section-header">
                    <div>
                        <h1 class="text-2xl">Report a bus</h1>
                        <p class="muted mt-1">
                            Line Inspector: {{ $user->name }} ·
                            <a href="{{ route('profile.edit') }}">Profile</a>
                            @if ($user->isAdmin()) · <a href="{{ route('admin') }}">Admin</a>@endif
                        </p>
                    </div>
                </div>

                @if (session('status'))
                    <div class="card report-done" role="status">
                        <svg class="done-check" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="12"/><path d="m7 12.5 3.2 3.2L17 9" pathLength="1"/></svg>
                        <div>
                            <p class="card-title">{{ session('status') }}</p>
                            <p class="muted text-sm">Passengers can see it now. Report the next bus below.</p>
                        </div>
                    </div>
                @endif

                @if ($buses->isEmpty())
                    <x-ui.card class="mt-4"><x-ui.empty title="No buses are in service" icon="bus">Ask an admin to add the buses first.</x-ui.empty></x-ui.card>
                @else
                    <form method="POST" action="{{ route('inspector.reports.store') }}" id="report-form" class="report-form">
                        @csrf

                        <fieldset class="fieldset">
                            <legend class="field-label">1. Which bus passed?</legend>
                            <div class="choice-grid" style="--cols: 3">
                                @foreach ($buses as $bus)
                                    <label>
                                        <input class="choice-input" type="radio" name="bus_id" value="{{ $bus->id }}" required
                                            data-label="{{ $bus->label() }}" data-route="{{ $bus->latestReport?->bus_route_id }}" @checked($oldBus === $bus->id)>
                                        <span class="choice bus-tile">
                                            <span class="num">{{ $bus->number }}</span>
                                            @if ($bus->latestReport)
                                                <span class="choice-sub">{{ $bus->latestReport->checkpoint->name }}</span>
                                                <span class="choice-sub">{{ $bus->latestReport->reported_at->diffForHumans(short: true) }}</span>
                                            @else
                                                <span class="choice-sub">No report yet</span>
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('bus_id')<p class="field-error mt-1.5"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>@enderror
                        </fieldset>

                        <fieldset class="fieldset">
                            <legend class="field-label">2. Which way is it going?</legend>
                            <div class="segmented">
                                @foreach ($routes as $route)
                                    <label>
                                        <input class="choice-input" type="radio" name="bus_route_id" value="{{ $route->id }}" required @checked($oldRoute ? $oldRoute === $route->id : $loop->first)>
                                        <span class="segment">To {{ $route->destination()?->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('bus_route_id')<p class="field-error mt-1.5"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>@enderror
                        </fieldset>

                        <fieldset class="fieldset">
                            <legend class="field-label">3. Your checkpoint</legend>
                            <div class="choice-grid" style="--cols: 2">
                                @foreach ($checkpoints as $checkpoint)
                                    <label>
                                        <input class="choice-input" type="radio" name="checkpoint_id" value="{{ $checkpoint->id }}" required
                                            data-name="{{ $checkpoint->name }}" @checked($defaultCheckpointId === $checkpoint->id)>
                                        <span class="choice"><span>{{ $checkpoint->name }}</span></span>
                                    </label>
                                @endforeach
                            </div>
                            @error('checkpoint_id')<p class="field-error mt-1.5"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>@enderror
                        </fieldset>

                        {{-- Stays at the bottom of the screen, under the thumb. --}}
                        <div class="confirm-bar">
                            <x-ui.button type="submit" size="lg" block id="confirm-btn" data-busy-label="Saving…">Mark checkpoint</x-ui.button>
                        </div>
                    </form>
                @endif

                <x-ui.card flush title="Your reports today" class="mt-6">
                    @if ($recent->isEmpty())
                        <x-ui.empty title="No reports yet today" icon="clock">Each bus you mark appears here.</x-ui.empty>
                    @else
                        <ul class="bus-list">
                            @foreach ($recent as $report)
                                <li class="bus-row">
                                    <p><span class="font-semibold">{{ $report->bus->label() }}</span> <span class="muted">at {{ $report->checkpoint->name }}</span></p>
                                    <p class="muted text-sm num" title="{{ $report->reported_at->diffForHumans() }}">{{ $report->reported_at->format('g:i A') }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </div>
        </main>
    </div>

    <script>
    (function () {
        var form = document.getElementById('report-form');
        if (!form) return;
        var button = document.getElementById('confirm-btn');
        var picked = function (name) { return form.querySelector('input[name=' + name + ']:checked'); };

        // The button always says exactly what one tap will record.
        function syncButton() {
            var bus = picked('bus_id');
            var checkpoint = picked('checkpoint_id');
            button.disabled = !(bus && checkpoint);
            button.querySelector('span').textContent = !bus ? 'Pick a bus'
                : !checkpoint ? 'Pick your checkpoint'
                : 'Mark ' + bus.dataset.label + ' at ' + checkpoint.dataset.name;
        }

        form.addEventListener('change', function (event) {
            // Default the direction to the one this bus was last reported on.
            if (event.target.name === 'bus_id' && event.target.dataset.route) {
                var direction = form.querySelector('input[name=bus_route_id][value="' + event.target.dataset.route + '"]');
                if (direction) direction.checked = true;
            }
            syncButton();
        });

        syncButton();
    })();
    </script>
</x-layouts.base>
