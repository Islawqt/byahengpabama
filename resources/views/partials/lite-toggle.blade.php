{{-- Lite mode switch (phones only; hidden until ui.js finds a touch screen).
     It turns on by itself on slower phones; this lets people choose. --}}
<div class="lite-row {{ $class ?? '' }}" data-lite-row hidden>
    <div class="lite-text">
        <span class="lite-title" id="lite-title">{{ __('Lite mode') }}</span>
        <span class="lite-sub">{{ __('Fewer animations, smoother on slower phones. Turn it off for the full experience.') }}</span>
    </div>
    <button type="button" class="lite-switch" role="switch" aria-checked="false" aria-labelledby="lite-title" data-lite-toggle><span class="lite-knob" aria-hidden="true"></span></button>
</div>
