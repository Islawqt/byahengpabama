@php
    $user = auth()->user();
    $oldBus = (int) old('bus_id', $scannedBusId);
    // Bus id → the direction it is travelling, from the board or its last report.
    $wayOf = $board->pluck('route', 'id');
    $eta = fn (?int $m) => $m === null ? '' : ($m >= 60 ? '~'.round($m / 60).' h' : '~'.$m.' min');
    $first = $routes->first();
    $second = $routes->skip(1)->first();
@endphp
{{-- Line Inspector: report a bus at a checkpoint. Used on a phone, outdoors,
     often one-handed: scan the QR sticker, check the screen, press Send. --}}
<x-layouts.base title="Report a bus" theme-default="light" manifest="inspector.webmanifest">
    <x-slot:head>@vite('resources/js/inspector.js')</x-slot:head>
    <div class="page inspector-page">
        <header class="app-header">
            <div class="wrap wrap-narrow app-header-inner">
                <a class="brand-mark" href="{{ route('inspector') }}" aria-label="ByahengPabama: report a bus">
                    <x-ui.logo :height="28" />
                    @if (config('app.demo'))<x-ui.badge tone="warn">Demo</x-ui.badge>@endif
                </a>
                <button type="button" class="post-pill" id="post-btn" aria-haspopup="dialog">
                    <x-ui.icon name="pin" /><span>{{ $post?->name ?? 'Set your post' }}</span><x-ui.icon name="chevron-down" />
                </button>
                <div class="app-header-actions">
                    <x-ui.help-button />
                    <details class="menu">
                        <summary class="btn btn-quiet btn-sm" aria-label="Menu"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></summary>
                        <div class="menu-panel">
                            <p class="muted text-sm">{{ $user->name }}</p>
                            <a href="{{ route('profile.edit') }}">Profile</a>
                            @if ($user->isAdmin())<a href="{{ route('admin') }}">Admin</a>@endif
                            <div class="menu-row"><span>Theme</span><x-ui.theme-toggle /></div>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Log out</button></form>
                        </div>
                    </details>
                </div>
            </div>
        </header>

        <main id="main" class="page-main">
            <div class="wrap wrap-narrow">
                {{-- Shown only on phones that can install it and haven't yet. --}}
                <div class="install-card" id="install-card" hidden>
                    <img src="{{ asset('images/icon-v2-192.png') }}" alt="BP Inspector app icon" width="44" height="44">
                    <div class="min-w-0">
                        <p class="font-semibold">Install the inspector app</p>
                        <p class="muted text-sm" data-ios hidden>Tap <strong>Share</strong>, then <strong>Add to Home Screen</strong>.</p>
                        <p class="muted text-sm" data-android>Opens straight to this screen, full screen.</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" data-install hidden>Install</button>
                </div>

                <p class="signal-note" id="signal-note" role="status" hidden>
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M2 8.8a15 15 0 0 1 4.2-2.6M10 5.2A15 15 0 0 1 22 8.8M5 12.6a10 10 0 0 1 3.6-2.2M15 10.6a10 10 0 0 1 4 2M8.5 16.4a5 5 0 0 1 7 0M12 20h.01M3 3l18 18"/></svg>
                    <span><strong>No signal.</strong> Reports wait on this phone and send by themselves.</span>
                </p>

                @if ($buses->isEmpty())
                    <x-ui.card class="mt-4"><x-ui.empty title="No buses are in service" icon="bus">Ask an admin to add the buses first.</x-ui.empty></x-ui.card>
                @elseif (! $post)
                    <x-ui.card class="mt-4" title="Where are you posted?">
                        <div class="post-list">
                            @foreach ($checkpoints as $checkpoint)
                                <a class="btn btn-secondary btn-block" href="{{ route('inspector', ['post' => $checkpoint->id]) }}">{{ $checkpoint->name }}</a>
                            @endforeach
                        </div>
                    </x-ui.card>
                @else
                    <form method="POST" action="{{ route('inspector.reports.store') }}" id="report-form" data-undo-minutes="{{ $undoMinutes }}">
                        @csrf
                        <input type="hidden" name="checkpoint_id" value="{{ $post->id }}" data-name="{{ $post->name }}">
                        <input type="hidden" name="confirmed" value="0">

                        {{-- The screen always says what one press of Send records. --}}
                        <div class="remote-screen @if (session('status')) is-sent @endif" aria-live="polite">
                            <div class="remote-screen-row">
                                <span class="remote-screen-label">{{ $user->name }} · {{ $post->name }} post</span>
                                <span class="remote-screen-count" id="screen-count" data-sent="{{ $sentToday }}">{{ $sentToday }} sent today</span>
                            </div>
                            <p class="remote-screen-main">
                                <span id="screen-bus">Bus —</span>
                                <button type="button" class="remote-screen-way" id="screen-way" hidden aria-label="Change direction"></button>
                            </p>
                            <div class="remote-screen-foot">
                                <p class="remote-screen-status" id="screen-status">
                                    @if (session('status'))
                                        <svg class="done-check" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="12"/><path d="m7 12.5 3.2 3.2L17 9"/></svg>
                                        <span>{{ session('status') }} Passengers see it now.</span>
                                    @else
                                        <span>Scan the QR sticker of the bus that is passing.</span>
                                    @endif
                                </p>
                                @if ($last && session('status'))
                                    <button type="button" class="undo-btn" id="undo-btn" data-url="{{ route('inspector.reports.undo', $last) }}" data-until="{{ $last->created_at->addMinutes($undoMinutes)->getTimestampMs() }}">Undo</button>
                                @else
                                    <button type="button" class="undo-btn" id="undo-btn" hidden>Undo</button>
                                @endif
                            </div>
                        </div>

                        {{-- Hidden choices the scan fills in. --}}
                        <div class="sr-only">
                            @foreach ($buses as $bus)
                                <input type="radio" name="bus_id" value="{{ $bus->id }}" tabindex="-1"
                                    data-label="{{ $bus->label() }}" data-number="{{ $bus->number }}"
                                    data-route="{{ $wayOf[$bus->id] ?? $bus->latestReport?->bus_route_id }}" @checked($oldBus === $bus->id)>
                            @endforeach
                            @foreach ($routes as $route)
                                <input type="radio" name="bus_route_id" value="{{ $route->id }}" tabindex="-1" data-name="{{ $route->destination()?->name }}" @checked($loop->first)>
                            @endforeach
                        </div>

                        {{-- Route board: where each bus coming to this post was last seen. Information only. --}}
                        <section class="route-board" id="board" aria-label="Buses coming to {{ $post->name }}">
                            <p class="board-edge">↓ From the {{ $first?->origin()?->name ?? 'CDO' }} side, going to {{ $first?->destination()?->name }}</p>
                            <ol class="board-line">
                                @foreach ($checkpoints as $checkpoint)
                                    @php($here = $board->where('at', $checkpoint->id)->sortBy('minutes'))
                                    <li class="board-stop @if ($checkpoint->is($post)) is-post @endif">
                                        <span class="board-dot" aria-hidden="true"></span>
                                        <span class="board-name">{{ $checkpoint->name }}@if ($checkpoint->is($post)) <small>· your post</small>@endif</span>
                                        <span class="board-buses">
                                            @foreach ($here as $b)
                                                <span class="board-bus @if ($b['late']) is-late @endif @if ($b['stopped']) is-stopped @endif" data-bus="{{ $b['id'] }}">
                                                    <strong>{{ $b['bus'] }}</strong>
                                                    <small>{{ $b['stopped'] ? 'stopped' : ($b['late'] ? 'late' : $eta($b['minutes'])) }}</small>
                                                </span>
                                            @endforeach
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                            @if ($second)<p class="board-edge">↑ From the {{ $second->origin()?->name ?? 'Kibawe' }} side, going to {{ $second->destination()?->name }}</p>@endif
                        </section>

                        <button type="button" class="scan-big" id="scan-btn">
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M7 12h10"/></svg>
                            <span>Scan the bus QR</span>
                        </button>
                        @error('bus_id')<p class="field-error mt-1.5"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>@enderror
                        @error('checkpoint_id')<p class="field-error mt-1.5"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>@enderror

                        {{-- Stays at the bottom of the screen, under the thumb. --}}
                        <div class="confirm-bar">
                            <button type="button" class="key key-problem" id="problem-btn" disabled aria-label="Report a problem with this bus">
                                <x-ui.icon name="alert" /><span>Problem</span>
                            </button>
                            <button type="submit" class="key key-send" id="confirm-btn" data-busy-label="Sending…" disabled>
                                <span>Scan a bus</span>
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
                            {{-- Only when scanning is slow or the camera fails: the buses due here. --}}
                            <div class="scan-slow" id="scan-slow" hidden>
                                <p class="font-semibold">Taking long? Pick from the buses due at {{ $post->name }}:</p>
                                <div class="scan-slow-keys">
                                    @forelse ($board->sortBy('minutes')->take(6) as $b)
                                        <button type="button" class="key key-due" data-pick="{{ $b['bus'] }}"><strong>{{ $b['bus'] }}</strong><small>{{ $b['late'] ? 'late' : $eta($b['minutes']) }}</small></button>
                                    @empty
                                        <p class="muted text-sm">No buses are due here right now. Keep trying the QR, or ask an admin.</p>
                                    @endforelse
                                </div>
                            </div>
                            <button type="button" class="btn btn-secondary btn-block" id="scan-cancel">Cancel</button>
                        </dialog>

                        {{-- "Is this Bus 108?": the bus was already past here, or came too fast. --}}
                        <dialog class="sheet" id="check-sheet" aria-labelledby="check-title" @if ($check) data-open @endif>
                            <div class="check-head"><span class="check-icon"><x-ui.icon name="alert" /></span><h2 class="text-xl" id="check-title">Is this {{ $check['bus'] ?? 'the right bus' }}?</h2></div>
                            <p class="mt-3" id="check-text">{{ $check['reason'] ?? '' }}</p>
                            <div class="sheet-keys">
                                <button type="button" class="btn btn-primary btn-lg btn-block" id="check-other">Pick another bus</button>
                                <button type="button" class="btn btn-secondary btn-lg btn-block" id="check-send" data-bus="{{ $check['bus_id'] ?? '' }}" data-route="{{ $check['route_id'] ?? '' }}">It's {{ $check['bus'] ?? 'this bus' }}: send it</button>
                            </div>
                            <p class="muted text-sm mt-3 text-center">A report sent after this check is flagged for the admin.</p>
                        </dialog>
                    </form>
                @endif

                <dialog class="sheet" id="post-sheet" aria-labelledby="post-title">
                    <h2 class="text-lg" id="post-title">Your post</h2>
                    <div class="post-list mt-3">
                        @foreach ($checkpoints as $checkpoint)
                            <a class="btn btn-block {{ $checkpoint->is($post) ? 'btn-primary' : 'btn-secondary' }}" href="{{ route('inspector', ['post' => $checkpoint->id]) }}">{{ $checkpoint->name }}</a>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-quiet btn-block mt-2" data-close-sheet>Cancel</button>
                </dialog>
            </div>
        </main>
    </div>

    <x-tour :steps="[
        ['.remote-screen', 'This screen', 'It always shows what Send will record: the bus and where it is going. After sending you can Undo for 2 minutes.'],
        ['#board', 'Buses coming', 'Where each bus coming to your post was last seen, and about when it reaches you.'],
        ['#scan-btn', 'Scan the bus QR', 'Scan the QR sticker inside the bus to pick it. If scanning is slow, the buses due here are shown to pick from.'],
        ['#post-btn', 'Your post', 'Change your checkpoint here if you moved.'],
        ['#problem-btn', 'Problem', 'Mark a breakdown or a flat tire. Passengers will see the bus as stopped.'],
        ['#confirm-btn', 'Send', 'Sends the report. With no signal, it waits on the phone and sends by itself later.'],
        ['.help-btn', 'Help', 'Tap Help to see this guide again.'],
    ]" />
</x-layouts.base>
