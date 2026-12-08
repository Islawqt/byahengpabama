{{-- iPhone: adding the site to the Home Screen (Home card and /app).
     Share, Add to Home Screen and Add are the iPhone's own button names. --}}
@php([$pulso, $inner] = \App\Support\Icons::get('share'))
@php($share = '<strong>Share</strong> <svg class="pulsoicon inline-icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$inner.'</svg>')
<ol class="{{ $class ?? '' }}">
    <li>{!! __('In Safari, tap :share at the bottom.', ['share' => $share]) !!}</li>
    <li>{!! __('Scroll down and tap :add.', ['add' => '<strong>Add to Home Screen</strong>']) !!}</li>
    <li>{!! __('Tap :add.', ['add' => '<strong>Add</strong>']) !!}</li>
</ol>
