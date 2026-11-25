{{-- Kuya Kondi, the Pabama Helper: a rule-based chat helper (no AI). The button is
     all that loads with the page; resources/js/helper.js is fetched on the first tap. --}}
@php
    $helperText = \App\Support\HelperText::make();
@endphp
<div class="helper" data-helper
     data-info="{{ route('helper.info') }}" data-buses="{{ route('helper.buses') }}"
     data-complaints="{{ route('helper.complaints.store') }}" data-ticket="{{ url('helper/complaints') }}" data-text="{{ url('helper/text') }}" data-understand="{{ route('helper.understand') }}"
     data-fares="{{ route('fares') }}" data-csrf="{{ csrf_token() }}">
    <script type="application/json" data-helper-text>{!! json_encode($helperText, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <button type="button" class="helper-fab" data-helper-open aria-expanded="false" aria-label="{{ __('Ask Pabama Helper') }}" title="{{ __('Ask Pabama Helper') }}" hidden>
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5H10l-4.5 4v-4h0A1.5 1.5 0 0 1 4 14.5Z"/><path d="M8.5 9.5h.01M12 9.5h.01M15.5 9.5h.01"/></svg>
        <span class="helper-fab-label">{{ __('Helper') }}</span>
    </button>
</div>
