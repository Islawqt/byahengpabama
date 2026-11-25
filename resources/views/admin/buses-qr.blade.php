{{-- One sticker per bus, A4, cut along the dashed lines. Stick it inside the
     bus near the door, where the Line Inspector can reach it. --}}
<x-layouts.base title="Bus QR stickers" theme-default="light">
    <x-slot:head>@vite('resources/js/qr-sheet.js')</x-slot:head>

    <main class="qr-page">
        <div class="qr-toolbar">
            <div>
                <h1 class="text-xl">Bus QR stickers</h1>
                <p class="muted text-sm">Print on A4, cut along the dashed lines, and stick one inside each bus near the door. Inspectors scan it from the remote's <strong>Scan the bus QR</strong> key, or with the phone's camera.</p>
            </div>
            <div class="flex gap-2">
                <a class="btn btn-secondary" href="{{ route('admin.buses.index') }}">Back</a>
                <button type="button" class="btn btn-primary" data-print>Print</button>
            </div>
        </div>

        @if ($buses->isEmpty())
            <p class="muted">No buses in service yet.</p>
        @else
            <div class="qr-grid">
                @foreach ($buses as $bus)
                    <section class="qr-sticker">
                        <div class="qr-head">
                            <x-ui.logo :height="26" />
                            <span class="qr-brand">Byaheng<span class="brand-accent">Pabama</span></span>
                        </div>
                        <div class="qr-code" data-qr="{{ route('inspector', ['bus' => $bus->number]) }}" data-qr-logo="{{ asset('images/pabama-logo-small.svg') }}" role="img" aria-label="QR code for {{ $bus->label() }}"></div>
                        <p class="qr-bus">{{ $bus->label() }}</p>
                        <p class="qr-hint">Line Inspector: scan to report this bus</p>
                    </section>
                @endforeach
            </div>
        @endif
    </main>
</x-layouts.base>
