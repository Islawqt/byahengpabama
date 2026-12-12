<x-layouts.admin title="Routes & fares" active="routes" heading="Routes & fares" intro="Stops, distances and travel times for each route, and the LTFRB fares passengers see.">
    @unless ($verified)
        <x-ui.alert tone="warn" title="Distances not yet verified" class="mb-5">
            Some km values are estimates (marked VERIFY). Check each stop against Pabama's official fare matrix,
            then tick “Distances match the official fare matrix” in <a href="{{ route('admin.settings') }}">Settings</a>.
        </x-ui.alert>
    @endunless

    {{-- Fares --}}
    <x-ui.card title="Fares" subtitle="Base fare for the first km, plus a rate for each succeeding km. A new fare is a new schedule with its own start date." class="mb-6">
        @foreach ($classes as $class)
            @php($current = $fares->schedule($class))
            <div class="mb-3">
                <p class="font-semibold">{{ $class->label() }} buses</p>
                @if ($current)
                    <p class="muted text-sm">
                        ₱{{ number_format($current->base_fare, 2) }} for the first {{ rtrim(rtrim(number_format($current->base_km, 1), '0'), '.') }} km,
                        then ₱{{ number_format($current->rate_per_succeeding_km, 2) }} per km ·
                        {{ rtrim(rtrim(number_format($current->discount_rate * 100, 1), '0'), '.') }}% off for students, seniors and PWDs ·
                        {{ $current->rounding->label() }} · since {{ $current->effective_date->format('M j, Y') }}@if ($current->valid_until) · valid until {{ $current->valid_until->format('M j, Y') }}@endif
                    </p>
                @else
                    <p class="muted text-sm">No fare set yet, so passengers don't see a fare for these buses.</p>
                @endif
            </div>
        @endforeach

        <div class="card card-flush mt-4">
            <table class="data-table" data-stack="md">
                <thead><tr><th>Class</th><th class="num">Base</th><th class="num">Per km</th><th class="num">Discount</th><th>Rounding</th><th>Source</th><th>Effective</th><th></th></tr></thead>
                <tbody>
                    @forelse ($schedules as $schedule)
                        @php($inForce = $fares->schedule($schedule->bus_class)?->is($schedule))
                        <tr>
                            <td data-label="Class">{{ $schedule->bus_class->label() }}</td>
                            <td data-label="Base" class="num whitespace-nowrap">₱{{ number_format($schedule->base_fare, 2) }} / {{ rtrim(rtrim(number_format($schedule->base_km, 1), '0'), '.') }} km</td>
                            <td data-label="Per km" class="num">₱{{ number_format($schedule->rate_per_succeeding_km, 2) }}</td>
                            <td data-label="Discount" class="num">{{ rtrim(rtrim(number_format($schedule->discount_rate * 100, 1), '0'), '.') }}%</td>
                            <td data-label="Rounding">{{ $schedule->rounding->label() }}</td>
                            <td data-label="Source">
                                {{ $schedule->source_reference }}
                                @if ($schedule->official_pdf_url)<br><a href="{{ $schedule->official_pdf_url }}" rel="noopener" target="_blank">Official PDF</a>@endif
                            </td>
                            <td data-label="Effective">
                                <span class="whitespace-nowrap">{{ $schedule->effective_date->format('M j, Y') }}</span>
                                <br><x-ui.badge :tone="$inForce ? 'ok' : ($schedule->effective_date->isFuture() ? 'info' : 'neutral')">{{ $inForce ? 'In force' : ($schedule->effective_date->isFuture() ? 'Upcoming' : 'Past') }}</x-ui.badge>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.fares.destroy', $schedule) }}" onsubmit="return confirm('Remove this fare schedule?')">
                                    @csrf @method('DELETE')
                                    <x-ui.button type="submit" variant="quiet" size="sm">Remove</x-ui.button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-ui.empty title="No fares yet">Add the LTFRB fare below.</x-ui.empty></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <details class="inline-details mt-4" @if ($errors->hasBag('fare')) open @endif>
            <summary class="btn btn-secondary">Add a fare schedule</summary>
            @php($fe = $errors->getBag('fare'))
            <form method="POST" action="{{ route('admin.fares.store') }}" class="form-grid form-grid-3 mt-4">
                @csrf
                <x-ui.select label="Bus class" name="bus_class" :options="collect($classes)->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()" :error="$fe->first('bus_class')" />
                <x-ui.field label="Base fare (₱)" name="base_fare" type="number" step="0.01" min="0" inputmode="decimal" required :error="$fe->first('base_fare')" />
                <x-ui.field label="Base covers the first (km)" name="base_km" type="number" step="0.1" min="0" value="5" required :error="$fe->first('base_km')" />
                <x-ui.field label="Each succeeding km (₱)" name="rate_per_succeeding_km" type="number" step="0.01" min="0" inputmode="decimal" required :error="$fe->first('rate_per_succeeding_km')" />
                <x-ui.field label="Discount (%)" name="discount_percent" type="number" step="0.1" min="0" max="100" value="20" required :error="$fe->first('discount_percent')" hint="Students, senior citizens, PWDs." />
                <x-ui.select label="Rounding" name="rounding" :options="collect($roundings)->mapWithKeys(fn ($r) => [$r->value => $r->label()])->all()" :error="$fe->first('rounding')" />
                <x-ui.field label="Source (LTFRB memorandum circular no.)" name="source_reference" required class="span-full" :error="$fe->first('source_reference')" />
                <x-ui.field label="Effective date" name="effective_date" type="date" required :error="$fe->first('effective_date')" hint="The day the rates actually took effect (e.g. Sept 28, 2026, after the March suspension)." />
                <x-ui.field label="Valid until (optional)" name="valid_until" type="date" :error="$fe->first('valid_until')" hint="The end date printed on the LTFRB fare guide." />
                <x-ui.field label="Official PDF link (optional)" name="official_pdf_url" type="url" placeholder="https://" :error="$fe->first('official_pdf_url')" />
                <div class="span-full"><x-ui.button type="submit" data-busy-label="Saving…">Save fare schedule</x-ui.button></div>
            </form>
        </details>
    </x-ui.card>

    {{-- Routes --}}
    @php($ordinary = $fares->schedule())
    @foreach ($routes as $route)
        @php($bag = $errors->getBag('route'.$route->id))
        @php($hasReturn = $routes->contains(fn ($r) => ! $r->is($route) && $r->checkpoints->pluck('id')->reverse()->values()->all() === $route->checkpoints->pluck('id')->all()))
        <x-ui.card :title="$route->name" subtitle="Stops are ordered by km from the first stop. Minutes are optional scheduled travel times; without them, ETAs use the average speed." class="mb-6">
            @if ($bag->any())
                <x-ui.alert tone="danger" class="mb-4" role="alert">{{ $bag->first() }}</x-ui.alert>
            @endif
            <form method="POST" action="{{ route('admin.routes.stops', $route) }}">
                @csrf @method('PUT')
                <div class="card card-flush">
                    <table class="data-table" data-stack="md">
                        <thead><tr><th class="num">#</th><th>Stop</th><th>km from start</th><th>Minutes from start</th><th class="num">Fare from start</th><th>Remove</th></tr></thead>
                        <tbody>
                            @foreach ($route->checkpoints as $i => $stop)
                                <tr>
                                    <td data-label="#" class="num muted">{{ $stop->pivot->sequence }}</td>
                                    <td data-label="Stop" class="font-semibold">
                                        {{ $stop->name }}
                                        <input type="hidden" name="stops[{{ $i }}][checkpoint_id]" value="{{ $stop->id }}">
                                    </td>
                                    <td data-label="km from start">
                                        <input class="input max-w-28" type="number" step="0.1" min="0" inputmode="decimal" aria-label="{{ $stop->name }}: km from start"
                                               name="stops[{{ $i }}][km]" value="{{ old("stops.$i.km", rtrim(rtrim(number_format($stop->pivot->km_from_origin, 1, '.', ''), '0'), '.')) }}" required>
                                    </td>
                                    <td data-label="Minutes from start">
                                        <input class="input max-w-28" type="number" step="1" min="0" inputmode="numeric" aria-label="{{ $stop->name }}: minutes from start"
                                               name="stops[{{ $i }}][minutes]" value="{{ old("stops.$i.minutes", $stop->pivot->minutes_from_origin) }}">
                                    </td>
                                    <td data-label="Fare from start" class="num">
                                        @if ($ordinary && $i > 0)
                                            @php($km = $route->distanceBetween($route->origin(), $stop))
                                            ₱{{ number_format($ordinary->fare($km), 2) }} <span class="muted">/ ₱{{ number_format($ordinary->discountedFare($km), 2) }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td data-label="Remove">
                                        @if ($i > 0)
                                            <label class="check"><input type="checkbox" name="stops[{{ $i }}][remove]" value="1"><span class="visually-hidden">Remove {{ $stop->name }}</span></label>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            @php($n = $route->checkpoints->count())
                            <tr>
                                <td data-label="#" class="muted">New</td>
                                <td data-label="Stop">
                                    <div class="select-wrap">
                                        <select class="select" name="stops[{{ $n }}][checkpoint_id]" aria-label="Add a stop">
                                            <option value="">Add a stop…</option>
                                            @foreach ($checkpoints->whereNotIn('id', $route->checkpoints->pluck('id')) as $checkpoint)
                                                <option value="{{ $checkpoint->id }}">{{ $checkpoint->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </td>
                                <td data-label="km from start"><input class="input max-w-28" type="number" step="0.1" min="0" name="stops[{{ $n }}][km]" aria-label="New stop: km from start"></td>
                                <td data-label="Minutes from start"><input class="input max-w-28" type="number" step="1" min="0" name="stops[{{ $n }}][minutes]" aria-label="New stop: minutes from start"></td>
                                <td></td><td></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 flex flex-wrap items-center gap-4">
                    <x-ui.button type="submit" data-busy-label="Saving…">Save stops</x-ui.button>
                    @if ($hasReturn)
                        <label class="check"><input type="checkbox" name="mirror" value="1" checked><span>Also update the return route (same stops, reversed)</span></label>
                    @endif
                </div>
            </form>
            {{-- The road on the passenger map: fetched once from OpenStreetMap, then saved. --}}
            <form method="POST" action="{{ route('admin.routes.road-line', $route) }}" class="mt-4 flex flex-wrap items-center gap-3">
                @csrf
                <x-ui.button type="submit" variant="secondary" size="sm" data-busy-label="Getting the road…">Refresh road line</x-ui.button>
                <span class="field-hint">
                    @if ($route->road_line_updated_at)
                        Map road line saved {{ $route->road_line_updated_at->diffForHumans() }}. Refresh after changing stops or map pins.
                    @else
                        No road line yet: the passenger map draws straight lines between stops. Needs every stop's map pin.
                    @endif
                </span>
            </form>
        </x-ui.card>
    @endforeach

    <div class="bento">
        {{-- Checkpoints --}}
        <x-ui.card flush class="span-8" title="Checkpoints" subtitle="Places inspectors report from. Rename them here; add them to a route above.">
            <table class="data-table" data-stack="md">
                <thead><tr><th>Code</th><th>Name</th><th>Location</th><th>Map pin</th><th></th></tr></thead>
                <tbody>
                    @foreach ($checkpoints as $checkpoint)
                        @php($cb = $errors->getBag('checkpoint'.$checkpoint->id))
                        <tr>
                            <td data-label="Code" class="whitespace-nowrap font-mono text-sm">{{ $checkpoint->code }}</td>
                            <td data-label="Name" class="font-semibold">{{ $checkpoint->name }}</td>
                            <td data-label="Location">{{ $checkpoint->location ?? '—' }}</td>
                            <td data-label="Map pin" class="whitespace-nowrap text-sm">{{ $checkpoint->pin() ?? 'Not set' }}</td>
                            <td>
                                <details class="inline-details" @if ($cb->any()) open @endif>
                                    <summary class="btn btn-secondary btn-sm">Edit</summary>
                                    <form method="POST" action="{{ route('admin.checkpoints.update', $checkpoint) }}" class="mt-3 grid gap-3" style="min-width: 220px">
                                        @csrf @method('PATCH')
                                        <x-ui.field label="Name" name="name" :id="'cp-name-'.$checkpoint->id" :value="$checkpoint->name" required :error="$cb->first('name')" />
                                        <x-ui.field label="Location" name="location" :id="'cp-loc-'.$checkpoint->id" :value="$checkpoint->location" :error="$cb->first('location')" />
                                        <x-ui.field label="Map pin (optional)" name="pin" :id="'cp-pin-'.$checkpoint->id" :value="$checkpoint->pin()" placeholder="7.93090, 125.09817" :error="$cb->first('pin')" hint="In Google Maps, right-click the stop and click the numbers to copy them. Used by Use my location." />
                                        <fieldset class="grid gap-2">
                                            <legend class="field-label">Local emergency numbers (optional)</legend>
                                            <p class="field-hint">Shown by the chat helper when a passenger reports an accident near this stop. Enter only numbers confirmed with the town; 911 and Red Cross 143 are always shown.</p>
                                            @foreach (\App\Models\Checkpoint::HOTLINES as $kind => $label)
                                                <x-ui.field :label="$label" :name="'hotlines['.$kind.']'" :id="'cp-'.$kind.'-'.$checkpoint->id" :value="$checkpoint->hotlines[$kind] ?? ''" inputmode="tel" :error="$cb->first('hotlines.'.$kind)" />
                                            @endforeach
                                        </fieldset>
                                        <x-ui.button type="submit" size="sm">Save</x-ui.button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>

        <div class="span-4 grid content-start gap-4">
            @php($ce = $errors->getBag('checkpoint'))
            <x-ui.card title="Add a checkpoint">
                <form method="POST" action="{{ route('admin.checkpoints.store') }}" class="grid gap-4">
                    @csrf
                    <x-ui.field label="Short code" name="code" required maxlength="10" hint="Letters and numbers, e.g. QZN." :error="$ce->first('code')" />
                    <x-ui.field label="Name" name="name" :id="'new-cp-name'" required :error="$ce->first('name')" />
                    <x-ui.field label="Location (optional)" name="location" :id="'new-cp-loc'" :error="$ce->first('location')" />
                    <x-ui.button type="submit">Add checkpoint</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="Add a route">
                <form method="POST" action="{{ route('admin.routes.store') }}" class="grid gap-4">
                    @csrf
                    <x-ui.field label="Route name" name="name" :id="'route-name'" required placeholder="e.g. CDO Agora Terminal → Kibawe" />
                    @php($options = $checkpoints->pluck('name', 'id')->all())
                    <x-ui.select label="First stop" name="origin_id" :options="$options" placeholder="Choose…" />
                    <x-ui.select label="Last stop" name="destination_id" :options="$options" placeholder="Choose…" />
                    <x-ui.field label="Distance between them (km)" name="km" type="number" step="0.1" min="0" required />
                    <x-ui.button type="submit">Add route</x-ui.button>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-layouts.admin>
