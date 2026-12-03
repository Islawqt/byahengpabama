{{-- Terms of Use: what the site is for and what we can and can't promise.
     Same look as the Data Privacy page (sections as cards). --}}
<x-layouts.public :title="__('Terms of Use')" :document-title="__('Terms of Use').' · ByahengPabama'" width="narrow" :description="__('The rules for using ByahengPabama: bus times are estimates, fares follow the posted schedule, and complaints must be true.')">
    <h1 class="text-3xl">{{ __('Terms of Use') }}</h1>
    <p class="lede mt-2">{{ __('By using ByahengPabama you agree to these terms. They are short, and written to be read.') }}</p>

    @php($sections = ['about' => [__('What this site is'), 'bus'], 'times' => [__('Bus times are estimates'), 'clock'], 'fares' => [__('Fares'), 'calculator'], 'complaints' => [__('Complaints and Ally'), 'chat'], 'staff' => [__('Staff accounts'), 'check-circle'], 'changes' => [__('Changes'), 'refresh'], 'contact' => [__('Questions'), 'mail']])
    <nav class="privacy-toc" aria-label="{{ __('On this page') }}">
        @foreach ($sections as $id => [$label])<a href="#{{ $id }}">{{ $label }}</a>@endforeach
    </nav>

    <div class="privacy-sections">
        <section class="privacy-section" id="about">
            <h2><x-ui.icon name="bus" />{{ __('What this site is') }}</h2>
            <p>{{ __('ByahengPabama shows where Pabama buses are between CDO Agora Terminal and Kibawe, about when they reach your stop, and how much the fare is. It is free to use and needs no account.') }}</p>
            <p>{{ __('It was made as a capstone project by students of STI College Valencia, together with Pabama Corporation.') }}</p>
        </section>

        <section class="privacy-section" id="times">
            <h2><x-ui.icon name="clock" />{{ __('Bus times are estimates') }}</h2>
            <p>{{ __('Bus positions come from Line Inspectors who report each bus at their checkpoint. Arrival times are worked out from those reports and the usual travel time, so traffic, weather, breakdowns or a missed report can make a bus earlier or later than shown.') }}</p>
            <p>{{ __('Please come to your stop a few minutes early. Pabama and the site\'s makers are not responsible for a missed bus or a late arrival.') }}</p>
        </section>

        <section class="privacy-section" id="fares">
            <h2><x-ui.icon name="calculator" />{{ __('Fares') }}</h2>
            <p>{{ __('Fares follow the schedule Pabama posts, which follows the rates approved by the LTFRB. If the fare on the bus is different from the site, the fare on the bus and the official schedule apply.') }}</p>
        </section>

        <section class="privacy-section" id="complaints">
            <h2><x-ui.icon name="chat" />{{ __('Complaints and Ally') }}</h2>
            <ul>
                <li>{{ __('Send only complaints that are true and about a real trip.') }}</li>
                <li>{{ __('No insults, threats, or other people\'s personal details.') }}</li>
                <li>{{ __('Ally gives information to help you. For emergencies, call the emergency numbers in the footer.') }}</li>
            </ul>
            <p>{{ __('Complaints that break these rules may be closed without a reply.') }}</p>
        </section>

        <section class="privacy-section" id="staff">
            <h2><x-ui.icon name="check-circle" />{{ __('Staff accounts') }}</h2>
            <p>{{ __('Admin and Line Inspector accounts are for Pabama staff only. Keep your password to yourself, report buses only as you see them, and log out on shared phones. Pabama may turn off an account that is misused.') }}</p>
        </section>

        <section class="privacy-section" id="changes">
            <h2><x-ui.icon name="refresh" />{{ __('Changes') }}</h2>
            <p>{{ __('We may change the site or these terms. The date at the bottom shows the last change.') }}</p>
        </section>

        <section class="privacy-section" id="contact">
            <h2><x-ui.icon name="mail" />{{ __('Questions') }}</h2>
            <p>{!! __('For questions about these terms, ask Ally or contact Pabama through the details in the footer. How we handle personal data is in the :link.', ['link' => '<a href="'.route('privacy').'">'.e(__('Data Privacy Notice')).'</a>']) !!}</p>
        </section>
    </div>
    <p class="muted mt-5">{{ __('Last updated: :date', ['date' => \Illuminate\Support\Carbon::parse('2026-12-03')->translatedFormat('F j, Y')]) }}</p>
</x-layouts.public>
