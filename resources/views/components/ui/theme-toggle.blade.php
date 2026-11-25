{{-- Light / dark: one tap. The red knob rolls right as the sun turns into the moon,
     and a little bus drives across with its lights on at night.
     Each visit starts the same as the phone's setting; a tap lasts until the visit ends.
     Needs JavaScript (hidden without it; the page then follows the phone). --}}
<button type="button" {{ $attributes->merge(['class' => 'theme-switch']) }} data-theme-toggle role="switch" aria-checked="false"
        aria-label="{{ __('Dark theme') }}" title="{{ __('Change theme') }}">
    <span class="theme-switch-bus" aria-hidden="true">
        <svg viewBox="0 0 30 16" focusable="false">
            <path class="bus-beam" d="M2 9.5 L-9 6 L-9 13.5 Z" fill="#ffe680" fill-opacity=".6" />
            <rect x="2" y="2" width="26" height="10" rx="2.5" fill="#c8102e" />
            <rect x="2" y="7.5" width="26" height="1.6" fill="#fff" />
            <rect class="bus-window" x="4" y="3.5" width="5" height="3" rx=".8" />
            <rect class="bus-window" x="10.5" y="3.5" width="5" height="3" rx=".8" />
            <rect class="bus-window" x="17" y="3.5" width="5" height="3" rx=".8" />
            <rect class="bus-window" x="23.2" y="3.5" width="3.3" height="3" rx=".8" />
            <rect class="bus-lamp" x="2" y="9.6" width="1.6" height="1.5" rx=".4" fill="#ffe9a8" />
            <circle cx="8" cy="12.5" r="2.2" fill="#222" /><circle cx="8" cy="12.5" r=".9" fill="#999" />
            <circle cx="22" cy="12.5" r="2.2" fill="#222" /><circle cx="22" cy="12.5" r=".9" fill="#999" />
        </svg>
    </span>
    <span class="theme-switch-knob" aria-hidden="true">
        <x-ui.icon name="sun" class="theme-switch-sun" /><x-ui.icon name="moon" class="theme-switch-moon" />
    </span>
</button>
