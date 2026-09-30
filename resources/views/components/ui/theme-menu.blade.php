{{-- Light / Dark / System. Hidden without JavaScript, when the page follows the OS. --}}
<details class="theme-menu" data-theme-menu>
    <summary class="btn btn-quiet btn-sm" aria-label="Change theme">
        <x-ui.icon name="theme" />
        <span>Theme</span>
        <span class="theme-menu-value" aria-hidden="true"></span>
    </summary>
    <fieldset class="theme-menu-panel">
        <legend class="visually-hidden">Theme</legend>
        <label class="theme-option">
            <input type="radio" name="bp-theme" value="light">
            <x-ui.icon name="sun" /> Light
        </label>
        <label class="theme-option">
            <input type="radio" name="bp-theme" value="dark">
            <x-ui.icon name="moon" /> Dark
        </label>
        <label class="theme-option">
            <input type="radio" name="bp-theme" value="system">
            <x-ui.icon name="monitor" />
            <span class="theme-option-text">System <span class="theme-option-hint">Same as your phone</span></span>
        </label>
    </fieldset>
</details>
