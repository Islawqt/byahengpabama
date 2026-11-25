{{-- Language: a pill that opens a short menu of full names (English, Tagalog, Bisaya).
     Plain links inside <details>, so it works without JavaScript. --}}
@php
    $current = app()->getLocale();
    $languages = \App\Http\Middleware\SetLocale::LOCALES;
    $codes = ['en' => 'EN', 'fil' => 'TL', 'ceb' => 'BIS'];
@endphp
<details {{ $attributes->merge(['class' => 'pick pick-lang']) }} data-pick>
    <summary class="pick-btn" aria-label="{{ __('Language') }}: {{ $languages[$current] ?? 'English' }}">
        <span class="pick-icon" aria-hidden="true"><x-ui.icon name="globe" /></span>
        <span class="pick-value">{{ $languages[$current] ?? 'English' }}</span>
        <x-ui.icon name="chevron-down" class="pick-chev" />
    </summary>
    <div class="pick-menu">
        <p class="pick-title" aria-hidden="true">{{ __('Language') }}</p>
        @foreach ($languages as $code => $name)
            <a class="pick-option" href="{{ route('language', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" @if ($current === $code) aria-current="true" @endif>
                <span class="pick-code" aria-hidden="true">{{ $codes[$code] }}</span>
                <span class="pick-name">{{ $name }}</span>
                <x-ui.icon name="check" class="pick-tick" />
            </a>
        @endforeach
    </div>
</details>
