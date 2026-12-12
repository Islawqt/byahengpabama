<x-layouts.public :title="__('Data Privacy')" :document-title="__('Data Privacy Notice').' · ByahengPabama'" width="narrow" :description="__('What ByahengPabama collects, why, and your rights under the Data Privacy Act of 2012.')">
    <h1 class="text-3xl">{{ __('Data Privacy') }}</h1>
    <p class="lede mt-2">{{ __('ByahengPabama follows the Data Privacy Act of 2012 (Republic Act No. 10173).') }}</p>

    @php($choice = request()->cookie('bp_consent'))
    @php($sections = ['passengers' => [__('Passengers'), 'bus'], 'trip-counts' => [__('Trip counts'), 'chart'], 'ally' => [__('Chat helper (Ally)'), 'chat'], 'lost' => [__('Lost items'), 'search'], 'staff' => [__('Staff'), 'check-circle'], 'cookies' => [__('Cookies and visit records'), 'info'], 'who' => [__('Who sees the data'), 'globe'], 'why' => [__('Why we use it'), 'help'], 'keep' => [__('How long we keep it'), 'clock'], 'rights' => [__('Your rights'), 'mail']])
    <nav class="privacy-toc" aria-label="{{ __('On this page') }}">
        @foreach ($sections as $id => [$label])<a href="#{{ $id }}">{{ $label }}</a>@endforeach
    </nav>

    <section class="privacy-short" aria-labelledby="short-h">
        <h2 id="short-h">{{ __('In short') }}</h2>
        <ul>
            <li>{{ __('No account and no name are needed to track buses, check fares or read the news.') }}</li>
            <li>{{ __('Your exact location never leaves your phone.') }}</li>
            <li>{{ __('Trips are counted only if you say yes, and never with your name.') }}</li>
            <li>{{ __('No ads, and we never sell data.') }}</li>
        </ul>
    </section>

    <div class="privacy-sections">
        <section class="privacy-section" id="passengers">
            <h2><x-ui.icon name="bus" />{{ __('Passengers') }}</h2>
            <p>{{ __('You don\'t need an account to track buses, check fares or read the news. We don\'t ask for your name or number.') }}</p>
            <p>{{ __('If you tap "Use my location", your phone works out which stop you are at or between, by itself. Your exact location is never sent to our server: only the stop, and roughly how far you are along the road to the next one, the same as picking a stop from the list. Your phone asks your permission first, and you can say no.') }} {{ __('The map shows where you are on your own phone only.') }}</p>
            <p>{{ __('Your theme, language and bus type are saved on your own phone, not on our server.') }}</p>
            <p>{{ __('Pages you open are saved on your own phone, so they open quickly and work with weak signal. Bus times refresh as soon as there is signal.') }} {{ __('The Android app is this website opened in Chrome, with its own icon. It collects nothing more than the website does.') }}</p>
        </section>

        <section class="privacy-section" id="trip-counts">
            <h2><x-ui.icon name="chart" />{{ __('Trip counts') }}</h2>
            <p>{{ __('If you accept on the notice at the bottom of the page, each trip you choose is counted without any name or device ID (only the direction, the stops and the time), to see which stops are busiest. If you decline, or don\'t answer, nothing is counted.') }}</p>
            {{-- Shows the answer on this phone and one button to change it. --}}
            <p class="privacy-choice" data-consent-state="{{ $choice === 'yes' ? 'yes' : ($choice === 'no' ? 'no' : 'none') }}">
                <span>{{ __('Your choice on this phone:') }}</span>
                <strong data-consent-now data-yes="{{ __('Accepted') }}" data-no="{{ __('Declined') }}">{{ $choice === 'yes' ? __('Accepted') : ($choice === 'no' ? __('Declined') : __('Not answered yet')) }}</strong>
                <button type="button" class="btn btn-secondary btn-sm" data-consent-answer="no" data-show-when="yes">{{ __('Stop counting my trips') }}</button>
                <button type="button" class="btn btn-primary btn-sm" data-consent-answer="yes" data-show-when="no none">{{ __('Allow counting') }}</button>
            </p>
        </section>

        <section class="privacy-section" id="ally">
            <h2><x-ui.icon name="chat" />{{ __('Chat helper (Ally)') }}</h2>
            <p>{{ __('If you file a complaint through Ally, the chat helper, we keep what you write and the contact number or email you choose to give, so Pabama can look into it and reply. Only Pabama admins can see complaints.') }}</p>
            @php($ai = app(\App\Services\HelperAi::class)->enabled())
            @if ($ai)
                <p>{{ __('If you type a question the chat helper does not understand, it sends only that question to Groq, an AI service, to work out what you are asking. No name, number or location goes with it, and complaint details and contact numbers are never sent.') }} {{ __('Groq is a company in the United States, so that question is processed outside the Philippines.') }}</p>
            @endif
            <p>{{ __('The chat conversation is saved on your own phone for one day, so it is still there when you come back. What you type for a complaint is not saved there.') }}</p>
            <p>{{ __('If you use the chat\'s microphone, your phone\'s browser turns your voice into text. Some browsers do this through their maker, such as Google or Apple.') }}</p>
        </section>

        <section class="privacy-section" id="lost">
            <h2><x-ui.icon name="search" />{{ __('Lost items') }}</h2>
            <p>{{ __('If you report a lost item, we keep what you lost, your trip, your description and the phone number or email you give, so Pabama staff can look for it and contact you. Only Pabama admins can see lost item reports.') }}</p>
            <p>{{ __('Your phone number or email is used only to contact you about your item. The whole report, with your contact details, is deleted 90 days after you send it.') }}</p>
        </section>

        <section class="privacy-section" id="staff">
            <h2><x-ui.icon name="check-circle" />{{ __('Staff') }}</h2>
            <p>{{ __('For admins and Line Inspectors we keep the name, email and password (scrambled, never readable) needed to log in, and each bus report with who filed it and when. These are used only to run the bus tracking and are kept while the account is active.') }}</p>
            <p>{{ __('Staff sign-ins (also failed ones) and admin changes to accounts and complaints are recorded with the IP address, for security.') }}</p>
        </section>

        <section class="privacy-section" id="cookies">
            <h2><x-ui.icon name="info" />{{ __('Cookies and visit records') }}</h2>
            <p>{{ __('Every visit gets a session cookie, which keeps the pages working (and staff signed in), and an XSRF-TOKEN cookie, which blocks forged forms. The session record on our server holds your IP address and browser type, and is deleted after it expires (two hours without activity).') }}</p>
            <p>{{ __('The bus_type and bp_lang cookies remember your bus type and language. Staff who tick "Keep me logged in" also get a remember-me cookie.') }} {{ __('The bp_consent cookie remembers your answer about trip counts for a year.') }}</p>
            <p>{{ __('Like every website, our web host, Namecheap, keeps access logs (IP address, page and time) for a short time to run and protect the server.') }}</p>
        </section>

        <section class="privacy-section" id="who">
            <h2><x-ui.icon name="globe" />{{ __('Who sees the data') }}</h2>
            <p>{{ __('Only Pabama Corporation\'s admins can see complaints, lost item reports, staff accounts and reports. We never sell data, and the site uses no ads or tracking from other companies.') }}</p>
            <p>{{ __('To fix a complaint or find a lost item, an admin may forward its details to Pabama\'s HR or maintenance staff. Your phone number or email is not included; staff reply through the admin.') }}</p>
            <p>{{ __('Data leaves this site only in these cases: the company that hosts the server stores it for us, and, when the chat\'s AI is turned on, unclear chat questions go to Groq as described above.') }}</p>
        </section>

        <section class="privacy-section" id="why">
            <h2><x-ui.icon name="help" />{{ __('Why we use it') }}</h2>
            <ul>
                <li>{{ __('Trip counts: only if you accept (consent, Section 12(a) of the Data Privacy Act).') }}</li>
                <li>{{ __('Chat questions: to run and improve bus information for passengers (legitimate interest, Section 12(f)).') }}</li>
                <li>{{ __('Complaints: because you choose to send one (consent, Section 12(a)). Giving a contact number or email is optional.') }}</li>
                <li>{{ __('Lost item reports: because you choose to send one (consent, Section 12(a)). A phone number or email is needed so staff can return your item.') }}</li>
                <li>{{ __('Staff accounts and bus reports: needed for staff to do their work for Pabama (Section 12(b)).') }}</li>
            </ul>
        </section>

        <section class="privacy-section" id="keep">
            <h2><x-ui.icon name="clock" />{{ __('How long we keep it') }}</h2>
            <ul>
                <li>{{ __('Complaints: deleted one year after they are filed.') }}</li>
                <li>{{ __('Lost item reports, with the phone number or email: deleted 90 days after they are sent.') }}</li>
                <li>{{ __('Trip counts: kept only as totals with no personal details.') }}</li>
                <li>{{ __('Chat questions sorted by AI: the answer is remembered on our server for one day.') }}</li>
                <li>{{ __('Staff accounts and their bus reports: while the account is active.') }}</li>
                <li>{{ __('Sign-in and admin activity records: one year.') }}</li>
            </ul>
        </section>

        <section class="privacy-section" id="rights">
            <h2><x-ui.icon name="mail" />{{ __('Your rights') }}</h2>
            <p>{{ __('You can ask what data we have about you, ask us to correct or delete it, or object to how it is used. Contact our Data Protection Officer:') }}</p>
            @php($settings = app(\App\Support\Settings::class))
            <p><strong>{{ $settings->get('privacy.officer') }}</strong>@if ($dpo = $settings->real('privacy.contact')) · <strong>{{ $dpo }}</strong>@endif</p>
            @if ($email = $settings->real('company.email'))
                <p>{{ __('Or contact Pabama Corporation:') }} <strong>{{ $email }}</strong></p>
            @endif
            <p class="field-hint">{{ __('You may also contact the National Privacy Commission at privacy.gov.ph.') }}</p>
        </section>
    </div>
</x-layouts.public>
