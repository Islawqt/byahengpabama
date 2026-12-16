<x-layouts.admin title="Buses" active="buses" heading="Buses" intro="Buses out of service are hidden from inspectors and passengers but keep their report history.">
    <div class="day-strip rise" aria-label="Checkpoint reports each day, last 7 days">
        @foreach ($days as $d)
            <div @class(['is-today' => $d['day']->isToday()])>{{ $d['day']->isToday() ? 'Today' : $d['day']->format('D') }}<b>{{ $d['count'] }}</b></div>
        @endforeach
    </div>
    <div class="bento">
        <x-ui.card flush class="span-8" title="All buses">
            <x-slot:actions><x-ui.button size="sm" variant="secondary" :href="route('admin.buses.qr')" target="_blank">Print QR stickers</x-ui.button></x-slot:actions>
            @if ($buses->isEmpty())
                <x-ui.empty title="No buses yet" icon="bus">Add the first bus with the form.</x-ui.empty>
            @else
                <table class="data-table" data-stack="md">
                    <thead><tr><th>Bus</th><th>Plate</th><th>Class</th><th>Status</th><th>Last seen</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($buses as $bus)
                            <tr>
                                <td data-label="Bus" class="font-semibold">{{ $bus->label() }}</td>
                                <td data-label="Plate">{{ $bus->plate_number ?? '—' }}</td>
                                <td data-label="Class">{{ $bus->class->label() }}</td>
                                <td data-label="Status"><x-ui.badge :tone="$bus->is_active ? 'ok' : 'neutral'">{{ $bus->is_active ? 'In service' : 'Out of service' }}</x-ui.badge></td>
                                <td data-label="Last seen">
                                    @if ($bus->latestReport)
                                        {{ $bus->latestReport->checkpoint->name }} <span class="muted">· {{ $bus->latestReport->reported_at->diffForHumans(short: true) }}</span>
                                    @else
                                        <span class="muted">Never reported</span>
                                    @endif
                                </td>
                                <td>
                                    <details class="inline-details" @if ($errors->hasBag('bus'.$bus->id)) open @endif>
                                        <summary class="btn btn-secondary btn-sm">Edit</summary>
                                        <form method="POST" action="{{ route('admin.buses.update', $bus) }}" class="mt-3 grid gap-3" style="min-width: 220px">
                                            @csrf @method('PATCH')
                                            <x-ui.field label="Plate number" name="plate_number" :id="'plate-'.$bus->id" :value="$bus->plate_number" :error="$errors->getBag('bus'.$bus->id)->first('plate_number')" />
                                            <x-ui.select label="Class" name="class" :id="'class-'.$bus->id" :options="collect($classes)->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()" :selected="$bus->class->value" />
                                            <x-ui.button type="submit" size="sm">Save</x-ui.button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.buses.update', $bus) }}" class="mt-2">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $bus->is_active ? 0 : 1 }}">
                                            <x-ui.button type="submit" size="sm" :variant="$bus->is_active ? 'danger' : 'secondary'">{{ $bus->is_active ? 'Take out of service' : 'Return to service' }}</x-ui.button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-ui.card>

        <x-ui.card class="span-4" title="Add a bus">
            <form method="POST" action="{{ route('admin.buses.store') }}" class="grid gap-4">
                @csrf
                <x-ui.field label="Bus number" name="number" required placeholder="e.g. 8801" hint="4 digits, as painted on the bus. Shown to passengers as “Bus 8801”." inputmode="numeric" maxlength="4" pattern="[0-9]{4}" />
                <x-ui.field label="Plate number (optional)" name="plate_number" placeholder="e.g. KVD 4118" />
                <x-ui.select label="Class" name="class" :options="collect($classes)->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()" selected="ordinary" hint="Decides which fare applies." />
                <x-ui.button type="submit" data-busy-label="Adding…">Add bus</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.admin>
