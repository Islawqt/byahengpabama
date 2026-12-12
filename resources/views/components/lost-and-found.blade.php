{{-- "Left something on the bus?": the Report a lost item form first, Pabama's
     hotline second. --}}
@php($hotline = app(\App\Support\Settings::class)->real('company.hotline'))
<aside {{ $attributes->merge(['class' => 'help-box']) }} aria-labelledby="lost-h-{{ $id = uniqid() }}">
    <span class="help-icon" aria-hidden="true"><x-ui.icon name="search" /></span>
    <div class="min-w-0">
        <h2 class="help-title" id="lost-h-{{ $id }}">{{ __('Left something on the bus?') }}</h2>
        <p class="help-text">{{ __('Report it and Pabama staff will look for it. You get a ticket to check on it later.') }}</p>
        <a class="btn btn-primary btn-sm mt-2" href="{{ route('lost.create') }}"><x-ui.icon name="search" /><span>{{ __('Report a lost item') }}</span></a>
        @if ($hotline)
            <a class="help-call" href="tel:{{ preg_replace('/[^0-9+]/', '', $hotline) }}"><x-ui.icon name="phone" /><span>{{ __('Or call :number', ['number' => $hotline]) }}</span></a>
        @endif
    </div>
</aside>
