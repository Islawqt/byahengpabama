{{-- Pabama Express Padala: what Pabama itself has announced (Pabama Tours'
     Facebook page). Only those facts; no prices, since none were posted. --}}
@php($phone = app(\App\Support\Settings::class)->get('company.padala_phone'))
<x-layouts.public :title="__('Send a parcel')" :document-title="__('Send a parcel').' · ByahengPabama'" width="narrow" :description="__('Pabama Express Padala: send parcels, documents and goods on Pabama buses.')">
    <h1 class="text-3xl">{{ __('Send a parcel') }}</h1>
    <p class="lede mt-2">{{ __('Pabama Express Padala carries parcels, documents and goods on Pabama buses, every day on all routes.') }}</p>

    <section class="card mt-6" aria-labelledby="padala-when-h">
        <h2 id="padala-when-h" class="text-xl">{{ __('When it arrives') }}</h2>
        <ul class="padala-list mt-3">
            <li>{{ __('To Bukidnon: send between 8:00 AM and 1:30 PM and it arrives the same day.') }}</li>
            <li>{{ __('Sent after 1:30 PM, it arrives the next day.') }}</li>
            <li>{{ __('Routes: CDO to Kibawe, CDO to Puntian (Quezon), and CDO to Gingoog City.') }}</li>
        </ul>
    </section>

    <section class="card mt-4" aria-labelledby="padala-where-h">
        <h2 id="padala-where-h" class="text-xl">{{ __('Where to send it') }}</h2>
        <ul class="padala-list mt-3">
            <li><b>{{ __('CDO office') }}</b> · {{ __('Market City, Agora Terminal, Lapasan') }}</li>
            <li><b>{{ __('Bukidnon') }}</b> · Malaybalay City, Valencia City, Maramag, Don Carlos, {{ __('and Kibawe terminals; Puntian, Quezon') }}</li>
            <li><b>{{ __('Misamis Oriental') }}</b> · Balingasag, Salay, Balingoan {{ __('and Gingoog City terminals') }}</li>
        </ul>
        <p class="field-hint mt-3">{{ __('If no one is at the terminal, wait for the bus and hand your parcel to the conductor.') }}</p>
    </section>

    <section class="card mt-4" aria-labelledby="padala-ask-h">
        <h2 id="padala-ask-h" class="text-xl">{{ __('Price and questions') }}</h2>
        <p class="mt-2">{{ __('Ask the office or the conductor for the price. It depends on the parcel.') }}</p>
        @if ($phone)
            <a class="btn btn-primary mt-3" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"><x-ui.icon name="phone" /><span>{{ __('Call :number', ['number' => $phone]) }}</span></a>
        @endif
    </section>
</x-layouts.public>
