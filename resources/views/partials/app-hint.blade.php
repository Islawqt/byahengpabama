{{-- After a passenger has checked buses twice: one thin line under the
     results. Hidden for 30 days once closed (app-promo.js). --}}
@php($apk = \App\Support\AndroidApp::available())
<p class="app-hint" data-app-hint hidden>
    <span class="app-hint-text">{{ __('Checking buses often?') }}
        @if ($apk)<a href="{{ route('app') }}" data-app-for="android" hidden>{{ __('Get the Android app') }}</a>@endif
        <a href="{{ route('app') }}#iphone" data-app-for="ios" hidden>{{ __('Add it to your Home Screen') }}</a></span>
    <button type="button" class="app-hint-close" data-app-hint-close aria-label="{{ __('Hide this for 30 days') }}" title="{{ __('Hide this for 30 days') }}"><x-ui.icon name="x" /></button>
</p>
