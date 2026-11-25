{{-- Demo site only: a slow scrolling strip saying this is a test version.
     Tap or hover to pause; with "reduce motion" it stays still and wraps. --}}
@php($settings = app(\App\Support\Settings::class))
@if (config('app.demo') && $settings->get('notice.show'))
    @php($noticeText = trim((string) $settings->get('notice.text')) ?: __('Test version: ByahengPabama is a student capstone project still being tested with Pabama Corporation. Bus times, fares, and features may still change.'))
    <div class="test-notice" role="note" aria-label="{{ __('Test version notice') }}">
        <div class="test-notice-track" tabindex="0">
            <span>{{ $noticeText }}</span>
            <span aria-hidden="true">{{ $noticeText }}</span>
        </div>
    </div>
@endif
