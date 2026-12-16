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
        {{-- Ally's face: a speech bubble with a small smile. --}}
        <svg class="pulsoicon helper-fab-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3c5 0 9 3.4 9 7.6s-4 7.6-9 7.6c-1 0-2-.1-2.9-.4L5 20l1-3.6C4.2 15 3 12.9 3 10.6 3 6.4 7 3 12 3z"/><circle cx="9" cy="10.5" r=".9" fill="currentColor"/><circle cx="15" cy="10.5" r=".9" fill="currentColor"/><path d="M9.5 13.5c1.4 1.1 3.6 1.1 5 0"/></svg>
        <span class="helper-fab-label">{{ __('Ask Ally') }}</span>
    </button>
</div>
