@php($table = $route && $tableClass ? collect($matrices)->firstWhere('id', $route->id) : null)
<x-layouts.public :title="__('Fares')" width="page" active="fares" :document-title="__('Pabama bus fare matrix and fare calculator').' · ByahengPabama'" :description="__('Pabama bus fares between CDO Agora Terminal and Kibawe, for ordinary and aircon buses, with the student, senior and PWD discount.')">
    <x-slot:head>@vite('resources/js/fares.js')</x-slot:head>

    <h1 class="text-3xl">{{ __('Fares') }}</h1>
    <p class="lede mt-2">{{ __('Work out your fare before you ride. Students, senior citizens and PWDs get 20% off.') }}</p>

    @if (! $route || ! $tableClass)
        <x-ui.card class="mt-5"><x-ui.empty :title="__('No fares yet')" icon="info">{{ __('Fares appear here once Pabama sets them up.') }}</x-ui.empty></x-ui.card>
    @else
        <x-ui.card class="mt-5" :title="__('Fare calculator')" data-tour="calc">
            <x-fare-calculator :matrices="$matrices" :type="$type" :route="$route->id" :from="$from" :to="$to" />
        </x-ui.card>

        <section class="section fares-matrix" aria-labelledby="matrix-h">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="matrix-h">{{ __('Fare matrix') }}</h2>
                    <p class="muted text-sm mt-1">{{ __(':class bus · regular fare, with the discounted fare below', ['class' => __($tableClass->label())]) }}</p>
                </div>
                <nav class="chips" data-tour="matrix-options" aria-label="{{ __('Fare matrix options') }}">
                    @foreach ($routes as $option)
                        <a class="chip" href="{{ route('fares', ['route' => $option->id, 'type' => $tableClass->value]) }}" @if ($option->is($route)) aria-current="true" @endif>{{ $option->directionLabel() }}</a>
                    @endforeach
                    @foreach ($classes as $class)
                        <a class="chip" href="{{ route('fares', ['route' => $route->id, 'type' => $class->value]) }}" @if ($class === $tableClass) aria-current="true" @endif>{{ __($class->label()) }}</a>
                    @endforeach
                </nav>
            </div>

            {{-- Phones: a short list from one stop (fares.js) instead of the wide table. --}}
            <div class="fares-from phone-only mt-3" data-fare-list data-route="{{ $route->id }}" data-class="{{ $tableClass->value }}"></div>

            <p class="field-hint mt-3 matrix-swipe desk-only">{{ __('Swipe the table sideways to see every stop.') }}</p>
            <div class="card card-flush mt-2 matrix-wrap desk-only" tabindex="0" role="region" aria-label="{{ __('Fare matrix') }}">
                <table class="matrix">
                    <thead>
                        <tr><th scope="col">{{ __('From ↓ / To →') }}</th>
                            @foreach (array_slice($table['stops'], 1) as $stop)<th scope="col">{{ $stop['name'] }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (array_slice($table['stops'], 0, -1) as $i => $from)
                            <tr>
                                <th scope="row">{{ $from['name'] }}</th>
                                @foreach (array_slice($table['stops'], 1) as $j => $to)
                                    @php($cell = $j >= $i ? ($table['fares'][$from['id'].'-'.$to['id']][$tableClass->value] ?? null) : null)
                                    <td class="num">
                                        @if ($cell)<strong>₱{{ number_format($cell[0], 2) }}</strong><span>₱{{ number_format($cell[1], 2) }}</span>@else<span aria-hidden="true">·</span>@endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @php($schedule = $schedules[$tableClass->value])
            <p class="field-hint mt-3">
                {{ __('₱:base for the first :km km, then ₱:rate for every km after. Effective :date.', ['base' => number_format($schedule->base_fare, 2), 'km' => rtrim(rtrim(number_format($schedule->base_km, 1), '0'), '.'), 'rate' => number_format($schedule->rate_per_succeeding_km, 2), 'date' => $schedule->effective_date->isoFormat('LL')]) }}
                @if ($schedule->valid_until) {{ __('Valid until :date.', ['date' => $schedule->valid_until->isoFormat('LL')]) }} @endif
                {{ __('Based on LTFRB rates. The fare matrix posted inside the bus is the official one.') }}
                {{ __('The conductor may round the fare, so the amount you pay can be slightly different from the one shown here.') }}
            </p>
        </section>
    @endif
    <x-tour :steps="[
        ['[data-tour=calc]', __('Fare calculator'), __('Choose where you get on and off, and the bus type. Tap the arrows to switch the stops for the trip back.')],
        ['[data-tour=matrix-options]', __('Direction and bus type'), __('Switch the table to the other direction or bus type.')],
        [['.matrix-wrap', '.fares-from'], __('Fare matrix'), __('Find where you get on at the left and where you get off at the top. The smaller amount is the discounted fare.')],
    ]" />
</x-layouts.public>
