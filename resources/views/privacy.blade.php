<x-layouts.public :title="__('Data Privacy')" :document-title="__('Data Privacy Notice').' · ByahengPabama'" width="narrow" :description="__('What ByahengPabama collects, why, and your rights under the Data Privacy Act of 2012.')">
    <h1 class="text-3xl">{{ __('Data Privacy') }}</h1>
    <p class="lede mt-2">{{ __('ByahengPabama follows the Data Privacy Act of 2012 (Republic Act No. 10173).') }}</p>

    <div class="post-body mt-5">
        <h2>{{ __('Passengers') }}</h2>
        <p>{{ __('You don\'t need an account to track buses, check fares or read announcements. We don\'t ask for your name, number or location, and we don\'t use your phone\'s GPS.') }}</p>
        <p>{{ __('When you choose a trip, we count it without any name or device ID (only the direction, the stops and the time), to see which stops are busiest. Your theme, language and bus type are saved on your own phone, not on our server.') }}</p>

        <p>{{ __('If you file a complaint through Pabama Helper, we keep what you write and the contact number or email you choose to give, so Pabama can look into it and reply. Only Pabama admins can see complaints.') }}</p>
        @if (app(\App\Services\HelperAi::class)->enabled())
            <p>{{ __('If you type a question the chat helper does not understand, it sends only that question to Groq, an AI service, to work out what you are asking. No name, number or location goes with it, and complaint details and contact numbers are never sent.') }}</p>
        @endif
        <p>{{ __('The chat conversation is saved on your own phone for one day, so it is still there when you come back. What you type for a complaint is not saved there.') }}</p>
        <p>{{ __('If you use the chat\'s microphone, your phone\'s browser turns your voice into text. Some browsers do this through their maker, such as Google or Apple.') }}</p>

        <h2>{{ __('Staff') }}</h2>
        <p>{{ __('For admins and Line Inspectors we keep the name, email and password (scrambled, never readable) needed to log in, and each bus report with who filed it and when. These are used only to run the bus tracking and are kept while the account is active.') }}</p>

        <h2>{{ __('Who sees the data') }}</h2>
        <p>{{ __('Only Pabama Corporation\'s admins can see staff accounts and reports. We don\'t sell or share data with anyone, and the site uses no ads or tracking from other companies.') }}</p>

        <h2>{{ __('Your rights') }}</h2>
        <p>{{ __('You can ask what data we have about you, ask us to correct or delete it, or object to how it is used. Contact Pabama Corporation:') }}</p>
        <p><strong>{{ app(\App\Support\Settings::class)->get('company.email') }}</strong> · <strong>{{ app(\App\Support\Settings::class)->get('company.hotline') }}</strong></p>
        <p class="field-hint">{{ __('You may also contact the National Privacy Commission at privacy.gov.ph.') }}</p>
    </div>
</x-layouts.public>
