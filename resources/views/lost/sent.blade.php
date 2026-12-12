{{-- After a lost item report: a receipt with the ticket, and how to check on it. --}}
<x-layouts.public :title="__('Report sent')" :document-title="__('Report sent').' · ByahengPabama'" width="narrow">
    <section class="lost-form lost-sent" aria-labelledby="sent-h">
        <header class="lost-head">
            <img src="{{ asset('images/pabama-logo-small.svg') }}" alt="" width="24" height="24">
            <p class="lost-head-title">{{ __('Report sent') }}</p>
        </header>
        <div class="lost-body">
            <div class="lost-done">
                <x-ui.icon name="check-circle" />
                <div>
                    <h1 id="sent-h" class="lost-q">{{ __('We received your report') }}</h1>
                    <p class="lost-help">{{ __('Keep your ticket number.') }}</p>
                </div>
            </div>
            <dl class="lost-receipt">
                <div><dt>{{ __('Ticket') }}</dt><dd class="num">{{ $report->ticket }}</dd></div>
                <div><dt>{{ __('Item') }}</dt><dd>{{ __($report->itemLabel()) }}</dd></div>
                <div><dt>{{ __('Trip') }}</dt><dd>{{ $report->route?->directionLabel() }} · {{ __($report->timeLabel()) }}</dd></div>
                <div><dt>{{ __('Status') }}</dt><dd class="lost-status">{{ __('Looking') }}</dd></div>
            </dl>
            <p class="lost-help">{{ __('Pabama staff will contact you if it is found. To check, ask Ally "check my ticket".') }}</p>
        </div>
        <footer class="lost-foot">
            <button type="button" class="btn btn-secondary" data-copy-link="{{ $report->ticket }}" data-copied-label="{{ __('Copied') }}"><x-ui.icon name="copy" /><span>{{ __('Copy ticket') }}</span></button>
            <a class="btn btn-primary" href="{{ route('welcome') }}">{{ __('Done') }}</a>
        </footer>
    </section>
</x-layouts.public>
