{{-- One tap switches between light and dark. Until someone taps it, the page
     follows the phone's own setting. Hidden without JavaScript. --}}
<button type="button" class="btn btn-quiet btn-sm theme-toggle" data-theme-toggle
        data-to-dark="{{ __('Switch to dark theme') }}" data-to-light="{{ __('Switch to light theme') }}"
        aria-label="{{ __('Change theme') }}">
    <span class="theme-toggle-icon" aria-hidden="true"><x-ui.icon name="sun" data-v="light" /><x-ui.icon name="moon" data-v="dark" /></span>
    <span class="theme-toggle-value" aria-hidden="true"><span data-v="light">{{ __('Light') }}</span><span data-v="dark">{{ __('Dark') }}</span></span>
</button>
