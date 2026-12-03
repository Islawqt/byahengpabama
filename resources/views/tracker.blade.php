{{-- GPS tracker for the phone that rides a bus. Opened once from the link
     made on Admin → Devices (the key stays in this browser). The conductor
     picks the direction and taps Start trip; the location is sent only until
     End trip. Points made with no signal are kept and sent later. --}}
<x-layouts.base title="Bus GPS tracker" theme-default="light" :noindex="true">
    <x-slot:head>@vite('resources/js/gps-tracker.js')</x-slot:head>
    <div class="page inspector-page">
        <header class="app-header">
            <div class="wrap wrap-narrow app-header-inner">
                <span class="brand-mark"><x-ui.logo :height="28" />@if (config('app.demo'))<x-ui.badge tone="warn">Demo</x-ui.badge>@endif</span>
            </div>
        </header>
        <main class="wrap wrap-narrow py-6 grid gap-5" data-gps data-me="{{ route('gps.me') }}" data-send="{{ route('gps.points') }}">
            <x-ui.card>
                <h1 class="text-xl font-semibold">Bus GPS tracker</h1>
                <p class="muted" data-gps-who>Checking this device…</p>
                <x-ui.alert tone="danger" class="mt-3" data-gps-error hidden></x-ui.alert>
            </x-ui.card>

            <x-ui.card data-gps-panel hidden>
                <div class="grid gap-4">
                    <div class="field">
                        <label class="field-label" for="gps-route">Direction</label>
                        <div class="select-wrap"><select id="gps-route" class="select select-lg" data-gps-route></select></div>
                    </div>
                    <x-ui.button type="button" size="lg" block data-gps-toggle>Start trip</x-ui.button>
                    <p class="gps-state" data-gps-state role="status" aria-live="polite">Not on a trip. Location is off.</p>
                    <dl class="gps-stats">
                        <div><dt>Sent</dt><dd data-gps-sent>0</dd></div>
                        <div><dt>Waiting for signal</dt><dd data-gps-queue>0</dd></div>
                        <div><dt>Last fix</dt><dd data-gps-last>—</dd></div>
                    </dl>
                    <p class="muted text-sm">Keep this page open and the phone charging. Location is sent only between Start trip and End trip, for the bus, not for any person.</p>
                </div>
            </x-ui.card>
        </main>
    </div>
</x-layouts.base>
