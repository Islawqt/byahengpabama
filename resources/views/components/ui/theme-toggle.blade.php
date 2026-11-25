{{-- Theme: the same pill as the language menu. Light, Dark, or the same as the phone.
     Needs JavaScript to switch (hidden without it; the page then follows the phone). --}}
<details {{ $attributes->merge(['class' => 'pick pick-theme']) }} data-pick>
    <summary class="pick-btn" aria-label="{{ __('Change theme') }}">
        <span class="pick-icon" aria-hidden="true">
            <x-ui.icon name="sun" data-v="light" /><x-ui.icon name="moon" data-v="dark" /><x-ui.icon name="phone-screen" data-v="system" />
        </span>
        <span class="pick-value" aria-hidden="true"><span data-v="light">{{ __('Light') }}</span><span data-v="dark">{{ __('Dark') }}</span><span data-v="system">{{ __('Auto') }}</span></span>
        <x-ui.icon name="chevron-down" class="pick-chev" />
    </summary>
    <div class="pick-menu">
        <p class="pick-title" aria-hidden="true">{{ __('Theme') }}</p>
        @foreach (['light' => ['sun', __('Light')], 'dark' => ['moon', __('Dark')], 'system' => ['phone-screen', __('Same as my phone')]] as $pref => [$icon, $label])
            <button type="button" class="pick-option" data-theme-set="{{ $pref }}">
                <span class="pick-code" aria-hidden="true"><x-ui.icon :name="$icon" /></span>
                <span class="pick-name">{{ $label }}</span>
                <x-ui.icon name="check" class="pick-tick" />
            </button>
        @endforeach
    </div>
</details>
