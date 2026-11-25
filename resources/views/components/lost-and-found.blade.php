{{-- "Left something on the bus?" with Pabama's hotline. The bus number is
     what staff need first, so the tip says where to find it. --}}
@php($hotline = app(\App\Support\Settings::class)->real('company.hotline'))
<aside {{ $attributes->merge(['class' => 'help-box']) }} aria-labelledby="lost-h-{{ $id = uniqid() }}">
    <span class="help-icon" aria-hidden="true"><x-ui.icon name="search" /></span>
    <div class="min-w-0">
        <h2 class="help-title" id="lost-h-{{ $id }}">{{ __('Left something on the bus?') }}</h2>
        <p class="help-text">{{ __('Call our hotline and tell us the bus number, your trip and the time you rode. The bus number is painted on the front and sides of the bus, and shown here while you track it.') }}</p>
        @if ($hotline)
            <a class="help-call" href="tel:{{ preg_replace('/[^0-9+]/', '', $hotline) }}"><x-ui.icon name="phone" /><span>{{ $hotline }}</span></a>
        @else
            <p class="help-text">{{ __('Ask at the Pabama terminal or tell the conductor on your next trip.') }}</p>
        @endif
    </div>
</aside>
