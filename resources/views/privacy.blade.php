<x-layouts.public :title="__('Data Privacy')" :document-title="__('Data Privacy Notice').' · ByahengPabama'" width="narrow" :description="__('What ByahengPabama collects, why, and your rights under the Data Privacy Act of 2012.')">
    <h1 class="text-3xl">{{ __('Data Privacy') }}</h1>
    <p class="lede mt-2">{{ __('ByahengPabama follows the Data Privacy Act of 2012 (Republic Act No. 10173).') }}</p>

    <div class="post-body mt-5">
        <h2>{{ __('Passengers') }}</h2>
        <p>{{ __('You don\'t need an account to track buses, check fares or read the news. We don\'t ask for your name or number.') }}</p>
        <p>{{ __('If you tap "Use my location", your phone works out which stop you are at or between, by itself. Your exact location is never sent to our server: only the stop, and roughly how far you are along the road to the next one, the same as picking a stop from the list. Your phone asks your permission first, and you can say no.') }} {{ __('The map shows where you are on your own phone only.') }}</p>
        <p>{{ __('When you choose a trip, we count it without any name or device ID (only the direction, the stops and the time), to see which stops are busiest. Your theme, language and bus type are saved on your own phone, not on our server.') }}</p>
        <p>{{ __('Pages you open are saved on your own phone, so they open quickly and work with weak signal. Bus times refresh as soon as there is signal.') }} {{ __('The Android app is this website opened in Chrome, with its own icon. It collects nothing more than the website does.') }}</p>

        <p>{{ __('If you file a complaint through Ally, the chat helper, we keep what you write and the contact number or email you choose to give, so Pabama can look into it and reply. Only Pabama admins can see complaints.') }}</p>
        @php($ai = app(\App\Services\HelperAi::class)->enabled())
        @if ($ai)
            <p>{{ __('If you type a question the chat helper does not understand, it sends only that question to Groq, an AI service, to work out what you are asking. No name, number or location goes with it, and complaint details and contact numbers are never sent.') }} {{ __('Groq is a company in the United States, so that question is processed outside the Philippines.') }}</p>
        @endif
        <p>{{ __('The chat conversation is saved on your own phone for one day, so it is still there when you come back. What you type for a complaint is not saved there.') }}</p>
        <p>{{ __('If you use the chat\'s microphone, your phone\'s browser turns your voice into text. Some browsers do this through their maker, such as Google or Apple.') }}</p>

        <h2>{{ __('Staff') }}</h2>
        <p>{{ __('For admins and Line Inspectors we keep the name, email and password (scrambled, never readable) needed to log in, and each bus report with who filed it and when. These are used only to run the bus tracking and are kept while the account is active.') }}</p>

        <p>{{ __('Staff sign-ins (also failed ones) and admin changes to accounts and complaints are recorded with the IP address, for security.') }}</p>

        <h2>{{ __('Cookies and visit records') }}</h2>
        <p>{{ __('Every visit gets a session cookie, which keeps the pages working (and staff signed in), and an XSRF-TOKEN cookie, which blocks forged forms. The session record on our server holds your IP address and browser type, and is deleted after it expires (two hours without activity).') }}</p>
        <p>{{ __('The bus_type and bp_lang cookies remember your bus type and language. Staff who tick "Keep me logged in" also get a remember-me cookie.') }}</p>
        <p>{{ __('Like every website, our web host, Namecheap, keeps access logs (IP address, page and time) for a short time to run and protect the server.') }}</p>

        <h2>{{ __('Who sees the data') }}</h2>
        <p>{{ __('Only Pabama Corporation\'s admins can see complaints, staff accounts and reports. We never sell data, and the site uses no ads or tracking from other companies.') }}</p>
        <p>{{ __('Data leaves this site only in these cases: the company that hosts the server stores it for us, and, when the chat\'s AI is turned on, unclear chat questions go to Groq as described above.') }}</p>

        <h2>{{ __('Why we use it') }}</h2>
        <ul>
            <li>{{ __('Trip counts and chat questions: to run and improve bus information for passengers (legitimate interest, Section 12(f) of the Data Privacy Act).') }}</li>
            <li>{{ __('Complaints: because you choose to send one (consent, Section 12(a)). Giving a contact number or email is optional.') }}</li>
            <li>{{ __('Staff accounts and bus reports: needed for staff to do their work for Pabama (Section 12(b)).') }}</li>
        </ul>

        <h2>{{ __('How long we keep it') }}</h2>
        <ul>
            <li>{{ __('Complaints: deleted one year after they are filed.') }}</li>
            <li>{{ __('Trip counts: kept only as totals with no personal details.') }}</li>
            <li>{{ __('Chat questions sorted by AI: the answer is remembered on our server for one day.') }}</li>
            <li>{{ __('Staff accounts and their bus reports: while the account is active.') }}</li>
            <li>{{ __('Sign-in and admin activity records: one year.') }}</li>
        </ul>

        <h2>{{ __('Your rights') }}</h2>
        <p>{{ __('You can ask what data we have about you, ask us to correct or delete it, or object to how it is used. Contact our Data Protection Officer:') }}</p>
        @php($settings = app(\App\Support\Settings::class))
        <p><strong>{{ $settings->get('privacy.officer') }}</strong>@if ($dpo = $settings->real('privacy.contact')) · <strong>{{ $dpo }}</strong>@endif</p>
        @if ($email = $settings->real('company.email'))
            <p>{{ __('Or contact Pabama Corporation:') }} <strong>{{ $email }}</strong></p>
        @endif
        <p class="field-hint">{{ __('You may also contact the National Privacy Commission at privacy.gov.ph.') }}</p>
    </div>
</x-layouts.public>
