{{-- After a lost item report: the ticket, and how to check on it. --}}
<x-layouts.public :title="__('Report sent')" :document-title="__('Report sent').' · ByahengPabama'" width="narrow">
    <div class="card lost-sent mt-6">
        <span class="lost-sent-icon" aria-hidden="true"><x-ui.icon name="check-circle" /></span>
        <h1 class="text-2xl">{{ __('Report sent') }}</h1>
        <p class="field-hint mt-3">{{ __('Your ticket') }}</p>
        <p class="lost-ticket num">{{ $ticket }}</p>
        <p class="mt-1"><x-ui.badge tone="warn">{{ __('Looking') }}</x-ui.badge></p>
        <p class="mt-4">{{ __('Pabama staff will call you if it is found. Save your ticket, or ask Ally "check my ticket" anytime.') }}</p>
        <a class="btn btn-primary btn-lg w-full mt-6" href="{{ route('welcome') }}">{{ __('Done') }}</a>
    </div>
</x-layouts.public>
