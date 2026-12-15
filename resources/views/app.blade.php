@php($apk = \App\Support\AndroidApp::available())
<x-layouts.public :title="__('Get the app')" :document-title="__('Get the app').' · ByahengPabama'" width="narrow" :description="__('ByahengPabama on your phone: the Android app, or the iPhone Home Screen.')">
    <h1 class="text-3xl">{{ __('Get the app') }}</h1>
    <p class="lede mt-2">{{ __('ByahengPabama on your Home Screen opens faster and works on weak signal. It is free and shows the same bus times as this site.') }}</p>

    <section id="android" class="card mt-6 app-steps" aria-labelledby="android-h">
        <h2 id="android-h" class="text-xl">{{ __('Android') }}</h2>
        @if ($apk)
            <a class="app-card-download mt-4" href="{{ \App\Support\AndroidApp::url() }}" download><x-ui.icon name="download" /><span>{{ __('Download APK · :size', ['size' => \App\Support\AndroidApp::size()]) }}</span></a>
            <ol class="mt-4">
                <li>{{ __('Tap the download button above.') }}</li>
                <li>{{ __('When it finishes, open the file (it is also in your Downloads).') }}</li>
                <li>{{ __('If your phone asks, allow installing apps from Chrome (or your browser), then tap Install.') }}</li>
                <li>{{ __('Open ByahengPabama from your Home Screen.') }}</li>
            </ol>
            <p class="field-hint mt-3">{{ __('Android warns about apps that are not from the Play Store. This app is ByahengPabama itself, opened in Chrome, and asks for nothing more than the website does.') }}</p>
        @else
            <p class="mt-2">{{ __('The Android app is coming soon. For now, in Chrome tap the ⋮ menu, then Add to Home screen.') }}</p>
        @endif
    </section>

    <section id="iphone" class="card mt-4 app-steps" aria-labelledby="iphone-h">
        <h2 id="iphone-h" class="text-xl">{{ __('iPhone') }}</h2>
        <p class="mt-2">{{ __('It opens full screen, like an app. Free, nothing to download.') }}</p>
        @include('partials.ios-steps', ['class' => 'mt-3'])
    </section>

    @include('partials.lite-toggle', ['class' => 'mt-4'])

    <p class="muted mt-6">{{ __('On a computer? Open byahengpabama.site on your phone.') }}</p>
</x-layouts.public>
