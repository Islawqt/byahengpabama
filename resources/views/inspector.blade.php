@php
    $user = auth()->user();
    $oldBus = (int) old('bus_id', $scannedBusId);
    $oldRoute = (int) old('bus_route_id');
@endphp
{{-- Line Inspector: report a bus at a checkpoint. Used on a phone, outdoors,
     often one-handed: big tiles, light theme by default, one pinned button. --}}
<x-layouts.base title="Report a bus" theme-default="light" manifest="inspector.webmanifest">
    <x-slot:head>@vite('resources/js/inspector.js')</x-slot:head>
    <div class="page">
        <header class="app-header">
            <div class="wrap wrap-narrow app-header-inner">
                <a class="brand-mark" href="{{ route('inspector') }}" aria-label="ByahengPabama: report a bus">
                    <x-ui.logo :height="28" />
                    <span class="brand-text">Byaheng<span class="brand-accent">Pabama</span></span>
                    @if (config('app.demo'))<x-ui.badge tone="warn">Demo</x-ui.badge>@endif
                </a>
                <div class="app-header-actions">
                    <x-ui.help-button />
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

                {{-- Shown only on phones that can install it and haven't yet. --}}
                <div class="install-card" id="install-card" hidden>
                    <img src="{{ asset('images/icon-192.png') }}" alt="BP Inspector app icon" width="44" height="44">
                    <div class="min-w-0">
                        <p class="font-semibold">Install the inspector app</p>
                        <p class="muted text-sm" data-ios hidden>Tap <strong>Share</strong>, then <strong>Add to Home Screen</strong>.</p>
                        <p class="muted text-sm" data-android>Opens straight to this remote, full screen.</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" data-install hidden>Install</button>
                </div>

                @if ($buses->isEmpty())
                    <x-ui.card class="mt-4"><x-ui.empty title="No buses are in service" icon="bus">Ask an admin to add the buses first.</x-ui.empty></x-ui.card>
                @else
                    {{-- Built like a remote control: a small screen that always says what
                         will be sent, a keypad of buses, and one big Send key. --}}
                    <form method="POST" action="{{ route('inspector.reports.store') }}" id="report-form" class="remote">
                        @csrf

                        <div class="remote-screen @if (session('status')) is-sent @endif" aria-live="polite">
                            <div class="remote-screen-row">
                                <span class="remote-screen-label">Your post</span>
                                <span class="remote-screen-post" id="screen-post">—</span>
                            </div>
                            <p class="remote-screen-main">
                                <span id="screen-bus">Bus —</span>
                                <span class="remote-screen-way" id="screen-way"></span>
                            </p>
                            <p class="remote-screen-status" id="screen-status">
                                @if (session('status'))
                                    <svg class="done-check" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="12"/><path d="m7 12.5 3.2 3.2L17 9" pathLength="1"/></svg>
                                    <span>{{ session('status') }} Passengers can see it now.</span>
                                @else
                                    <span>Press the bus that just passed.</span>
                                @endif
                            </p>
                        </div>

                        <fieldset class="remote-group">
                            <legend>Going to</legend>
                            <div class="remote-ways">
                                @foreach ($routes as $route)
                                    <label>
                                        <input class="choice-input" type="radio" name="bus_route_id" value="{{ $route->id }}" required
                                            data-name="{{ $route->destination()?->name }}" @checked($oldRoute ? $oldRoute === $route->id : $loop->first)>
                                        <span class="key key-way">
                                            <x-ui.icon name="arrow-right" class="{{ $loop->first ? 'key-down' : 'key-up' }}" />
                                            <span>{{ $route->destination()?->name }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('bus_route_id')<p class="field-error mt-1.5"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>@enderror
                        </fieldset>

                        <fieldset class="remote-group">
                            <legend>Bus number</legend>
                            <button type="button" class="key key-scan" id="scan-btn">
                                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M7 12h10"/></svg>
                                <span>Scan the bus QR</span>
                            </button>
                            <div class="remote-keys">
                                @foreach ($buses as $bus)
                                    <label>
                                        <input class="choice-input" type="radio" name="bus_id" value="{{ $bus->id }}" required
                                            data-label="{{ $bus->label() }}" data-number="{{ $bus->number }}" data-route="{{ $bus->latestReport?->bus_route_id }}" @checked($oldBus === $bus->id)>
                                        <span class="key key-bus @if ($bus->openProblem) key-stopped @endif">
                                            <span class="num">{{ $bus->number }}</span>
                                            <span class="key-sub">{{ $bus->openProblem ? 'Stopped' : ($bus->latestReport ? $bus->latestReport->checkpoint->code.' · '.$bus->latestReport->reported_at->diffForHumans(short: true, syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE) : 'new') }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('bus_id')<p class="field-error mt-1.5"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>@enderror
                        </fieldset>

                        <details class="remote-post" @if (! $defaultCheckpointId || $errors->has('checkpoint_id')) open @endif>
                            <summary><x-ui.icon name="pin" /><span>Change your post</span></summary>
                            <div class="remote-posts">
                                @foreach ($checkpoints as $checkpoint)
                                    <label>
                                        <input class="choice-input" type="radio" name="checkpoint_id" value="{{ $checkpoint->id }}" required
                                            data-name="{{ $checkpoint->name }}" @checked($defaultCheckpointId === $checkpoint->id)>
                                        <span class="key key-post">{{ $checkpoint->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('checkpoint_id')<p class="field-error mt-1.5"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>@enderror
                        </details>

                        {{-- Stays at the bottom of the screen, under the thumb. --}}
                        <div class="confirm-bar">
                            <button type="button" class="key key-problem" id="problem-btn" disabled aria-label="Report a problem with this bus">
                                <x-ui.icon name="alert" /><span>Problem</span>
                            </button>
                            <button type="submit" class="key key-send" id="confirm-btn" data-busy-label="Sending…" disabled>
                                <span>Pick a bus</span>
                            </button>
                        </div>

                        {{-- A bus that stopped on the road. Sends the same form to a different address. --}}
                        <dialog class="sheet" id="problem-sheet" aria-labelledby="problem-title">
                            <h2 class="text-lg" id="problem-title">What happened to the bus?</h2>
                            <p class="muted text-sm mt-1">Passengers will see it as <strong>Stopped</strong>. It clears by itself when the bus is reported at a checkpoint again.</p>
                            <div class="sheet-keys">
                                @foreach (\App\Models\BusProblem::KINDS as $kind => $label)
                                    <button type="submit" class="key key-reason" name="kind" value="{{ $kind }}" formaction="{{ route('inspector.problems.store') }}" formnovalidate>{{ $label }}</button>
                                @endforeach
                            </div>
                            <button type="button" class="btn btn-quiet btn-block mt-2" id="problem-cancel">Cancel</button>
                        </dialog>

                        <dialog class="sheet sheet-scan" id="scan-sheet" aria-label="Scan the bus QR">
                            <div class="scan-view">
                                <video id="scan-video" playsinline muted></video>
                                <span class="scan-frame" aria-hidden="true"></span>
                            </div>
                            <p class="scan-note" id="scan-note" aria-live="polite">Point the camera at the QR sticker inside the bus.</p>
                            <button type="button" class="btn btn-secondary btn-block" id="scan-cancel">Cancel</button>
                        </dialog>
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

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        var form = document.getElementById('report-form');
        if (!form) return;
        var button = document.getElementById('confirm-btn');
        var screen = { post: document.getElementById('screen-post'), bus: document.getElementById('screen-bus'), way: document.getElementById('screen-way'), status: document.getElementById('screen-status') };
        var picked = function (name) { return form.querySelector('input[name=' + name + ']:checked'); };

        // The screen and the Send key always say exactly what one press will record.
        function sync(fromUser) {
            var bus = picked('bus_id');
            var post = picked('checkpoint_id');
            var way = picked('bus_route_id');

            screen.post.textContent = post ? post.dataset.name : 'Not set';
            screen.bus.textContent = bus ? bus.dataset.label : 'Bus —';
            screen.way.textContent = bus && way ? '→ ' + way.dataset.name : '';
            if (fromUser) {
                form.querySelector('.remote-screen').classList.remove('is-sent');
                screen.status.textContent = !post ? 'Set your post first.' : !bus ? 'Press the bus that just passed.' : 'Ready. Press Send.';
            }

            button.disabled = !(bus && post && way);
            button.querySelector('span').textContent = !post ? 'Set your post' : !bus ? 'Pick a bus' : 'Send: ' + bus.dataset.label + ' at ' + post.dataset.name;
        }

        form.addEventListener('change', function (event) {
            // Default the direction to the one this bus was last reported on.
            if (event.target.name === 'bus_id' && event.target.dataset.route) {
                var way = form.querySelector('input[name=bus_route_id][value="' + event.target.dataset.route + '"]');
                if (way) way.checked = true;
            }
            if (event.target.name === 'checkpoint_id') form.querySelector('.remote-post').open = false;
            if (navigator.vibrate) navigator.vibrate(12); // a small tick, like a real key
            sync(true);
        });

        sync(false);
    })();
    </script>
    <x-tour :steps="[
        ['.remote-screen', 'This screen', 'It always shows what will be sent: your post, the bus, and where it is going.'],
        ['.remote-ways', 'Where the bus is going', 'Choose the direction of the bus.'],
        ['#scan-btn', 'Scan the bus QR', 'Scan the QR sticker inside the bus to pick it at once.'],
        ['.remote-keys', 'Or press the bus number', 'Each key shows the last checkpoint of the bus and how long ago.'],
        ['.remote-post', 'Your post', 'Change your checkpoint here if you moved to another post.'],
        ['#problem-btn', 'Problem', 'Mark a breakdown or a flat tire. Passengers will see the bus as stopped.'],
        ['#confirm-btn', 'Send', 'Sends the report. Passengers see it right away.'],
        ['.help-btn', 'Help', 'Tap Help to see this guide again.'],
    ]" />
</x-layouts.base>
