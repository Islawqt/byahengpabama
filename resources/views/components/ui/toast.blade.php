{{-- One-line success message after an action; slides in and fades out. --}}
@if (session('status') && ! in_array(session('status'), ['profile-updated', 'password-updated', 'verification-link-sent']))
    <div class="toast-region" role="status" aria-live="polite">
        <div class="toast">
            <x-ui.icon name="check-circle" />
            <span>{{ session('status') }}</span>
            <button type="button" class="toast-close" aria-label="{{ __('Close') }}">×</button>
        </div>
    </div>
@endif
