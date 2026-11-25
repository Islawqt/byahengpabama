{{-- Starts the guided tour of the page. Hidden until ui.js finds a tour on the page. --}}
<button type="button" class="btn btn-quiet btn-sm help-btn" data-tour-start hidden
        aria-label="{{ __('Help: show me around this page') }}" title="{{ __('Help: show me around this page') }}">
    <x-ui.icon name="help" /><span class="help-btn-label" aria-hidden="true">{{ __('Help') }}</span>
</button>
