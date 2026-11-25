{{-- Light / dark: one tap. The red knob rolls right and the sun turns into the moon.
     Each visit starts the same as the phone's setting; a tap lasts until the visit ends.
     Needs JavaScript (hidden without it; the page then follows the phone). --}}
<button type="button" {{ $attributes->merge(['class' => 'theme-switch']) }} data-theme-toggle role="switch" aria-checked="false"
        aria-label="{{ __('Dark theme') }}" title="{{ __('Change theme') }}">
    <span class="theme-switch-knob" aria-hidden="true">
        <x-ui.icon name="sun" class="theme-switch-sun" /><x-ui.icon name="moon" class="theme-switch-moon" />
    </span>
</button>
