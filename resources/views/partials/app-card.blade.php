{{-- Get the app (Home, below the three tiles). Only on phones, never inside
     the app itself: app-promo.js shows the one for this phone, and hides it
     for 30 days once closed. Android: the download, once the APK is uploaded.
     iPhone: the Home Screen steps right in the card. --}}
@php($apk = \App\Support\AndroidApp::available())
@if ($apk)
    <section class="app-card" data-app-for="android" data-app-card hidden aria-labelledby="app-android-h">
        <div class="app-card-head">
            <span class="app-card-icon" aria-hidden="true"><x-ui.icon name="bus" /></span>
            <div>
                <h2 id="app-android-h" class="app-card-title">{{ __('Get the app for Android') }}</h2>
                <p class="app-card-sub">{{ __('Opens straight to bus times, full screen. Same info as this site.') }}</p>
            </div>
            <button type="button" class="app-card-close" data-app-card-close aria-label="{{ __('Hide this for 30 days') }}" title="{{ __('Hide this for 30 days') }}"><x-ui.icon name="x" /></button>
        </div>
        <a class="app-card-download" href="{{ \App\Support\AndroidApp::url() }}" download><x-ui.icon name="download" /><span>{{ __('Download APK · :size', ['size' => \App\Support\AndroidApp::size()]) }}</span></a>
        <p class="app-card-note">{{ __('Your phone may ask you to allow installs from Chrome.') }} <a href="{{ route('app') }}">{{ __('How to install') }}</a></p>
    </section>
@endif
<section class="app-card" data-app-for="ios" data-app-card hidden aria-labelledby="app-ios-h">
    <div class="app-card-head">
        <span class="app-card-icon" aria-hidden="true"><x-ui.icon name="bus" /></span>
        <div>
            <h2 id="app-ios-h" class="app-card-title">{{ __('Put ByahengPabama on your Home Screen') }}</h2>
            <p class="app-card-sub">{{ __('It opens full screen, like an app. Free, nothing to download.') }}</p>
        </div>
        <button type="button" class="app-card-close" data-app-card-close aria-label="{{ __('Hide this for 30 days') }}" title="{{ __('Hide this for 30 days') }}"><x-ui.icon name="x" /></button>
    </div>
    {{-- The steps stay folded, so the card is small until someone wants it. --}}
    <details class="app-card-more">
        <summary>{{ __('Show me how') }}</summary>
        @include('partials.ios-steps', ['class' => 'app-card-steps'])
    </details>
</section>
