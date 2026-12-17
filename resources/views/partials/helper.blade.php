{{-- Ally, the chat helper: a rule-based chat helper (no AI). The button is
     all that loads with the page; resources/js/helper.js is fetched on the first tap. --}}
@php
    $helperText = \App\Support\HelperText::make();
@endphp
<div class="helper" data-helper
     data-info="{{ route('helper.info') }}" data-buses="{{ route('helper.buses') }}"
     data-complaints="{{ route('helper.complaints.store') }}" data-ticket="{{ url('helper/complaints') }}" data-text="{{ url('helper/text') }}" data-understand="{{ route('helper.understand') }}"
     data-fares="{{ route('fares') }}" data-csrf="{{ csrf_token() }}" data-token="{{ route('helper.token') }}">
    <script type="application/json" data-helper-text>{!! json_encode($helperText, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <button type="button" class="helper-fab" data-helper-open aria-expanded="false" aria-label="{{ __('Ask Ally') }}" title="{{ __('Ask Ally') }}" hidden>
        <x-ui.icon name="chat" animate />
        <span class="helper-fab-label">{{ __('Ask Ally') }}</span>
    </button>
</div>
