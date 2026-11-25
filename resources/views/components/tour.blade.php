@props(['steps' => [], 'page' => null])
{{-- The guided tour of this page, started by the Help button or, for a new visitor
     who asked for it, the first time they open the page (see resources/js/ui.js and tour.js).
     Each step: [selector or list of selectors, title, text]. --}}
@php($tourSteps = array_map(fn ($s) => ['el' => $s[0], 'title' => $s[1], 'text' => $s[2]], $steps))
<script type="application/json" id="tour-steps" data-page="{{ $page ?? request()->route()?->getName() }}"
    data-next="{{ __('Next') }}" data-back="{{ __('Back') }}" data-skip="{{ __('Skip') }}" data-done="{{ __('Done') }}"
    data-count="{{ __(':n of :total') }}"
    data-welcome-title="{{ __('New to ByahengPabama?') }}"
    data-welcome-text="{{ __('We can show you around, one part of the page at a time. It takes about a minute.') }}"
    data-welcome-yes="{{ __('Show me around') }}" data-welcome-no="{{ __('No, thanks') }}"
    data-welcome-never="{{ __('Do not ask me again') }}"
    data-lang="{{ app()->getLocale() }}" data-lang-label="{{ __('Language') }}"
    data-lang-en="{{ route('language', 'en') }}" data-lang-fil="{{ route('language', 'fil') }}" data-lang-ceb="{{ route('language', 'ceb') }}">{!! json_encode($tourSteps, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
