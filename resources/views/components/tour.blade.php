@props(['steps' => []])
{{-- The guided tour of this page, started by the Help button (see resources/js/tour.js).
     Each step: [selector or list of selectors, title, text]. --}}
@php($tourSteps = array_map(fn ($s) => ['el' => $s[0], 'title' => $s[1], 'text' => $s[2]], $steps))
<script type="application/json" id="tour-steps"
    data-next="{{ __('Next') }}" data-back="{{ __('Back') }}" data-skip="{{ __('Skip') }}" data-done="{{ __('Done') }}"
    data-count="{{ __(':n of :total') }}">{!! json_encode($tourSteps, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
