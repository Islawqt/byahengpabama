{{-- Lost something?: one question per step (Step 1 of 4 …), tap instead of
     type. Without JavaScript all four steps show on one page with one Send
     button, so the form still works on any phone. --}}
@php
    use App\Models\LostItemReport;
    $items = collect(LostItemReport::ITEMS)->map(fn ($label) => __($label))->all();
    $times = collect(LostItemReport::TIMES)->map(fn ($label) => __($label))->all();
    $directions = $routes->mapWithKeys(fn ($route) => [$route->id => $route->directionLabel()])->all();
    $buses = $buses->mapWithKeys(fn ($bus) => [$bus->id => __('Bus :number', ['number' => $bus->number])])->all();
    // After a failed send, open the first step that has a problem.
    $firstError = collect([1 => ['item'], 2 => ['bus_route_id', 'time_of_day', 'bus_id'], 3 => ['description'], 4 => ['phone']])
        ->search(fn ($fields) => collect($fields)->contains(fn ($f) => $errors->has($f))) ?: 1;
@endphp
<x-layouts.public :title="__('Report a lost item')" :document-title="__('Report a lost item').' · ByahengPabama'" width="narrow" :description="__('Left something on a Pabama bus? Report it and Pabama staff will look for it.')">
    <x-slot:head>@vite('resources/js/lost.js')</x-slot:head>

    <h1 class="text-3xl">{{ __('Report a lost item') }}</h1>
    <p class="lede mt-2">{{ __('Left something on a Pabama bus? Tell us about it and Pabama staff will look for it. It takes about a minute.') }}</p>

    <form method="POST" action="{{ route('lost.store') }}" class="card lost-form mt-6" data-lost-form data-start="{{ $firstError }}" novalidate>
        @csrf
        {{-- Left empty by people; bots that fill every field are turned away. --}}
        <div class="visually-hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

        <div class="lost-progress" data-lost-progress hidden>
            <div class="lost-bar"><span data-lost-bar></span></div>
            <p class="field-hint" data-lost-count data-template="{{ __('Step :step of :total') }}" aria-live="polite"></p>
        </div>

        <section class="lost-step" data-step="1">
            <x-ui.choice-grid :label="__('What did you lose?')" name="item" :options="$items" :cols="2" data-auto-next />
            <p class="field-error mt-1.5" data-step-error hidden><x-ui.icon name="alert" /><span>{{ __('Pick what you lost.') }}</span></p>
        </section>

        <section class="lost-step" data-step="2">
            <x-ui.choice-grid :label="__('Which trip?')" name="bus_route_id" :options="$directions" :cols="2" />
            <x-ui.choice-grid :label="__('What time?')" name="time_of_day" :options="$times" :cols="3" class="mt-4" />
            <div class="mt-4">
                <x-ui.select :label="__('Bus number (optional)')" name="bus_id" :options="$buses" :placeholder="__('I don\'t know')"
                    :hint="__('Painted on the front and sides of the bus.')" />
            </div>
            <p class="field-error mt-1.5" data-step-error hidden><x-ui.icon name="alert" /><span>{{ __('Pick the direction and the time of your trip.') }}</span></p>
        </section>

        <section class="lost-step" data-step="3">
            <x-ui.field :label="__('Describe it')" name="description" type="textarea" rows="4" maxlength="500" data-required
                :hint="__('Color, brand, and anything inside. For example: black backpack with a school ID inside.')" />
            <p class="field-error mt-1.5" data-step-error hidden><x-ui.icon name="alert" /><span>{{ __('Describe the item so staff can recognize it.') }}</span></p>
        </section>

        <section class="lost-step" data-step="4">
            <x-ui.field :label="__('Your phone number')" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" data-required placeholder="0917 123 4567" />
            <p class="field-hint mt-2 lost-privacy"><x-ui.icon name="info" /><span>{{ __('Used only to call you about your item. Deleted after 90 days.') }} <a href="{{ route('privacy') }}#lost">{{ __('Data Privacy') }}</a></span></p>
            <p class="field-error mt-1.5" data-step-error hidden><x-ui.icon name="alert" /><span>{{ __('Enter your phone number so staff can call you.') }}</span></p>
        </section>

        <div class="lost-actions mt-6">
            <button type="button" class="btn btn-quiet" data-lost-back hidden>{{ __('Back') }}</button>
            <button type="button" class="btn btn-primary btn-lg" data-lost-next hidden>{{ __('Next') }}</button>
            <button type="submit" class="btn btn-primary btn-lg" data-lost-send>{{ __('Send report') }}</button>
        </div>
    </form>
</x-layouts.public>
