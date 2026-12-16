{{-- Lost something?: one question per step, like a booking form. A header
     bar, four-part progress, the earlier answers as small tags to tap and
     change, and Back / Continue in the same place on every step.
     Without JavaScript all four steps show on one page with one Send button. --}}
@php
    use App\Models\LostItemReport;
    $directions = $routes->mapWithKeys(fn ($route) => [$route->id => $route->directionLabel()]);
    $times = collect(LostItemReport::TIMES)->map(fn ($label) => __($label));
    $contactType = old('contact_type', 'phone');
    // After a failed send, open the first step that has a problem.
    $firstError = collect([1 => ['item'], 2 => ['bus_route_id', 'time_of_day', 'bus_number'], 3 => ['description'], 4 => ['contact_type', 'phone', 'email']])
        ->search(fn ($fields) => collect($fields)->contains(fn ($f) => $errors->has($f))) ?: 1;
    $back = url()->previous() !== url()->current() ? url()->previous() : route('welcome');
@endphp
<x-layouts.public :title="__('Report a lost item')" :document-title="__('Report a lost item').' · ByahengPabama'" width="narrow" :description="__('Left something on a Pabama bus? Report it and Pabama staff will look for it.')">
    <x-slot:head>@vite('resources/js/lost.js')</x-slot:head>

    <form method="POST" action="{{ route('lost.store') }}" class="lost-form" data-lost-form data-start="{{ $firstError }}" novalidate>
        @csrf
        {{-- Left empty by people; bots that fill every field are turned away. --}}
        <div class="visually-hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

        <header class="lost-head">
            <img src="{{ asset('images/pabama-logo-small.svg') }}" alt="" width="24" height="24">
            <h1 class="lost-head-title">{{ __('Report a lost item') }}</h1>
            <a class="lost-close" href="{{ $back }}" aria-label="{{ __('Close') }}"><x-ui.icon name="x" /></a>
        </header>

        <div class="lost-body">
            <div class="lost-progress" data-lost-progress hidden>
                <div class="lost-seg" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
                <p class="lost-meta"><span data-lost-count data-template="{{ __('Step :step of :total') }}" aria-live="polite"></span><span data-lost-name></span></p>
                <div class="lost-tags" data-lost-tags></div>
            </div>

            <fieldset class="lost-step" data-step="1" data-name="{{ __('About 1 minute') }}">
                <legend class="lost-q">{{ __('What did you lose?') }}</legend>
                <p class="lost-help">{{ __('Pick the closest one. You can describe it next.') }}</p>
                <div class="lost-rows" data-auto-next>
                    @foreach (LostItemReport::ITEMS as $value => [$label, $hint])
                        <label class="lost-row">
                            <input class="choice-input" type="radio" name="item" value="{{ $value }}" data-tag="{{ __($label) }}" @checked(old('item') === $value)>
                            <span class="lost-row-box">
                                <span class="lost-radio" aria-hidden="true"></span>
                                <span><b>{{ __($label) }}</b><small>{{ __($hint) }}</small></span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('item')<p class="field-error"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>@enderror
                <p class="field-error" data-step-error hidden><x-ui.icon name="alert" /><span>{{ __('Pick what you lost.') }}</span></p>
            </fieldset>

            <fieldset class="lost-step" data-step="2" data-name="{{ __('Trip') }}">
                <legend class="lost-q">{{ __('Which trip were you on?') }}</legend>
                <div class="lost-pills">
                    @foreach ($directions as $value => $label)
                        <label><input class="choice-input" type="radio" name="bus_route_id" value="{{ $value }}" data-tag="{{ $label }}" @checked((string) old('bus_route_id') === (string) $value)><span class="lost-pill">{{ $label }}</span></label>
                    @endforeach
                </div>
                <p class="lost-label">{{ __('Time of the trip') }}</p>
                <div class="lost-pills">
                    @foreach ($times as $value => $label)
                        <label><input class="choice-input" type="radio" name="time_of_day" value="{{ $value }}" data-tag="{{ $label }}" @checked(old('time_of_day') === $value)><span class="lost-pill">{{ $label }}</span></label>
                    @endforeach
                </div>
                <p class="lost-label"><label for="lost-bus">{{ __('Bus number') }}</label> <span class="lost-optional">· {{ __('optional') }}</span></p>
                <input id="lost-bus" class="input lost-bus" type="text" name="bus_number" maxlength="20" value="{{ old('bus_number') }}"
                    inputmode="{{ $numericBuses ? 'numeric' : 'text' }}" autocomplete="off" autocapitalize="characters" placeholder="8801" data-tag-prefix="{{ __('Bus') }}"
                    aria-describedby="lost-bus-why lost-bus-check" data-bus-list='@json($busList, JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT)'
                    data-bus-ok="{{ __('Bus :bus is a Pabama bus (:class). Staff will check this bus first.') }}"
                    data-bus-unknown="{{ __('Bus :bus is not in Pabama\'s bus list. Check the number on the bus, or leave it blank. You can still send.') }}">
                <p class="lost-help" id="lost-bus-why">{{ __('Adding it helps staff find your item faster.') }} {{ __('Painted on the front and sides of the bus. Leave it blank if you are not sure.') }}</p>
                <p class="lost-bus-check" id="lost-bus-check" data-bus-check aria-live="polite" hidden></p>
                @error('bus_number')<p class="field-error"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>@enderror
                @if ($errors->hasAny(['bus_route_id', 'time_of_day']))<p class="field-error"><x-ui.icon name="alert" /><span>{{ $errors->first('bus_route_id') ?: $errors->first('time_of_day') }}</span></p>@endif
                <p class="field-error" data-step-error hidden><x-ui.icon name="alert" /><span>{{ __('Pick the direction and the time of your trip.') }}</span></p>
            </fieldset>

            <fieldset class="lost-step" data-step="3" data-name="{{ __('Description') }}">
                <legend class="lost-q">{{ __('How will staff know it\'s yours?') }}</legend>
                <textarea id="lost-description" class="input" name="description" rows="4" maxlength="500" data-required aria-label="{{ __('Describe it') }}"
                    placeholder="{{ __('Black backpack, Jansport, school ID inside') }}">{{ old('description') }}</textarea>
                <p class="lost-help">{{ __('Color, brand, and anything inside.') }}</p>
                @error('description')<p class="field-error"><x-ui.icon name="alert" /><span>{{ $message }}</span></p>@enderror
                <p class="field-error" data-step-error hidden><x-ui.icon name="alert" /><span>{{ __('Describe the item so staff can recognize it.') }}</span></p>
            </fieldset>

            <fieldset class="lost-step" data-step="4" data-name="{{ __('Contact') }}">
                <legend class="lost-q">{{ __('How can staff reach you?') }}</legend>
                <p class="lost-help">{{ __('We contact you when your item is found.') }}</p>
                <div class="lost-switch">
                    <label><input class="choice-input" type="radio" name="contact_type" value="phone" data-contact-type @checked($contactType === 'phone')><span><x-ui.icon name="phone" />{{ __('Phone') }}</span></label>
                    <label><input class="choice-input" type="radio" name="contact_type" value="email" data-contact-type @checked($contactType === 'email')><span><x-ui.icon name="mail" />{{ __('Email') }}</span></label>
                </div>
                <div class="lost-input" data-contact="phone">
                    <span class="lost-prefix" aria-hidden="true">+63</span>
                    <input class="input" type="tel" name="phone" inputmode="tel" autocomplete="tel-national" maxlength="20" value="{{ old('phone') }}"
                        placeholder="917 123 4567" aria-label="{{ __('Mobile number') }}">
                </div>
                <div class="lost-input" data-contact="email">
                    <input class="input" type="email" name="email" inputmode="email" autocomplete="email" maxlength="120" value="{{ old('email') }}"
                        placeholder="juan@gmail.com" aria-label="{{ __('Email') }}">
                </div>
                @if ($errors->hasAny(['phone', 'email']))<p class="field-error"><x-ui.icon name="alert" /><span>{{ $errors->first('phone') ?: $errors->first('email') }}</span></p>@endif
                <p class="field-error" data-step-error hidden><x-ui.icon name="alert" /><span>{{ __('Enter your mobile number or email so staff can reach you.') }}</span></p>
                {{-- The Data Privacy part about lost items, opened right here, so the
                     passenger doesn't leave the form (or lose what they typed). --}}
                <details class="lost-privacy">
                    <summary><x-ui.icon name="check-circle" /><span>{{ __('How we protect your details') }}</span><x-ui.icon name="chevron-down" /></summary>
                    <div class="lost-privacy-body">
                        <p>{{ __('If you report a lost item, we keep what you lost, your trip, your description and the phone number or email you give, so Pabama staff can look for it and contact you. Only Pabama admins can see lost item reports.') }}</p>
                        <p>{{ __('Your phone number or email is used only to contact you about your item. The whole report, with your contact details, is deleted 90 days after you send it.') }}</p>
                        <a href="{{ route('privacy') }}#lost">{{ __('Read the full Data Privacy page') }}</a>
                    </div>
                </details>
            </fieldset>
        </div>

        <footer class="lost-foot">
            <button type="button" class="btn btn-secondary" data-lost-back hidden>{{ __('Back') }}</button>
            <button type="button" class="btn btn-primary" data-lost-next hidden>{{ __('Continue') }}</button>
            <button type="submit" class="btn btn-primary" data-lost-send>{{ __('Send report') }}</button>
        </footer>
    </form>
</x-layouts.public>
