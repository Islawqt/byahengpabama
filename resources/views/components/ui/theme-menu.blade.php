{{-- Light / Dark / System. Hidden without JavaScript, when the page follows the OS. --}}
<details class="theme-menu" data-theme-menu data-label-light="{{ __('Light') }}" data-label-dark="{{ __('Dark') }}" data-label-system="{{ __('System') }}" data-label-theme="{{ __('Theme') }}" data-label-change="{{ __('Change theme') }}">
    <summary class="btn btn-quiet btn-sm" aria-label="{{ __('Change theme') }}">
        <x-ui.icon name="theme" />
        <span>{{ __('Theme') }}</span>
        <span class="theme-menu-value" aria-hidden="true"><span data-v="light">{{ __('Light') }}</span><span data-v="dark">{{ __('Dark') }}</span><span data-v="system">{{ __('System') }}</span></span>
    </summary>
    <fieldset class="theme-menu-panel">
        <legend class="visually-hidden">{{ __('Theme') }}</legend>
        <label class="theme-option">
            <input type="radio" name="bp-theme" value="light">
            <x-ui.icon name="sun" /> {{ __('Light') }}
        </label>
        <label class="theme-option">
            <input type="radio" name="bp-theme" value="dark">
            <x-ui.icon name="moon" /> {{ __('Dark') }}
        </label>
        <label class="theme-option">
            <input type="radio" name="bp-theme" value="system">
            <x-ui.icon name="monitor" />
            <span class="theme-option-text">{{ __('System') }} <span class="theme-option-hint">{{ __('Same as your phone') }}</span></span>
        </label>
    </fieldset>
</details>
