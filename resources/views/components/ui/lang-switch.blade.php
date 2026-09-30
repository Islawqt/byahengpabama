{{-- EN | FIL. Plain links, so it works without JavaScript. --}}
@php($current = app()->getLocale())
<nav class="lang-switch" aria-label="{{ __('Language') }}">
    <a href="{{ route('language', 'en') }}" lang="en" hreflang="en" @if ($current === 'en') aria-current="true" @endif aria-label="English">EN</a>
    <a href="{{ route('language', 'fil') }}" lang="fil" hreflang="fil" @if ($current === 'fil') aria-current="true" @endif aria-label="Filipino">FIL</a>
</nav>
