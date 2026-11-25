{{-- Kuya Kondi, the Pabama Helper: a rule-based chat helper (no AI). The button is
     all that loads with the page; resources/js/helper.js is fetched on the first tap. --}}
@php
    $helperText = [
        'title' => __('Kuya Kondi'),
        'bot' => __('A bot helper by Pabama'),
        'lang' => app()->getLocale(),
        'about' => __('I\'m Kuya Kondi, Pabama\'s helper bot, not a real person. I can tell you when the next bus reaches your stop, how much your fare is, and the latest announcements and contacts. I can also take a complaint and give you a ticket number.'),
        'thanks' => __('You\'re welcome! Ingat sa byahe.'),
        'howAreYou' => __('I\'m good, thanks for asking! How can I help with your trip?'),
        'offTopic' => __('Sorry, I can only help with Pabama buses, fares, announcements and complaints.'),
        'logo' => asset('images/pabama-logo-small.svg'),
        // Voice input: speak a question (where the browser can).
        'speech' => ['en' => 'en-PH', 'fil' => 'fil-PH', 'ceb' => 'fil-PH'][app()->getLocale()] ?? 'en-PH',
        'speak' => __('Speak your question'),
        'listening' => __('Listening…'),
        'noMic' => __('I could not hear you. Check that the microphone is allowed, then try again.'),
        'hello' => __('Hi! I\'m Kuya Kondi, Pabama\'s helper. What do you need?'),
        'placeholder' => __('Type a question…'),
        'send' => __('Send'),
        'close' => __('Close'),
        'home' => __('Show all topics'),
        'typing' => __('Kuya Kondi is typing'),
        'all' => __('All topics'),
        'more' => __('Anything else?'),
        'notGot' => __('Sorry, I did not get that. Pick a topic below.'),
        // The four big tiles: [title, what it does]
        'tiles' => [
            'bus' => [__('Next bus'), __('When it reaches my stop')],
            'fare' => [__('Fare'), __('How much my trip costs')],
            'news' => [__('Announcements'), __('Latest from Pabama')],
            'complaint' => [__('Complaint'), __('Report a problem, get a ticket')],
        ],
        'topics' => [
            'lost' => __('Lost item'),
            'discount' => __('Discounts'),
            'contact' => __('Contacts'),
            'ticket' => __('Check my ticket'),
            'urgent' => __('Emergency'),
        ],
        'anotherStop' => __('Another stop'),
        'anotherTrip' => __('Another trip'),
        'waiting' => __('Where are you waiting?'),
        'direction' => __('Which way are you going?'),
        'goingTo' => __('Going to :stop'),
        'checking' => __('Checking the latest reports…'),
        'busesTo' => __('Buses coming to :stop'),
        'noBuses' => __('No buses on their way to :stop yet. They appear once a Line Inspector reports them.'),
        'track' => __('See them on Track a bus'),
        'getOn' => __('Where will you get on?'),
        'getOff' => __('Where will you get off?'),
        'same' => __('Pick a different stop to get off.'),
        'fareFor' => __(':from to :to'),
        'classes' => ['ordinary' => __('Ordinary bus'), 'aircon' => __('Aircon bus')],
        'discountLabel' => __('Student, senior or PWD'),
        'fullMatrix' => __('See the full fare matrix'),
        'latest' => __('Here are the latest posts:'),
        'noPosts' => __('No announcements right now'),
        'allPosts' => __('All announcements'),
        'lostText' => __('Call our hotline and tell us the bus number, your trip and the time you rode. The bus number is painted on the front and sides of the bus, and shown here while you track it.'),
        'labels' => ['hotline' => __('Hotline'), 'email' => __('Email'), 'hours' => __('Hours'), 'address' => __('Office')],
        'discountText' => __('Students, senior citizens and PWDs get 20% off the fare. Show your valid ID to the conductor.'),
        'whatHappened' => __('What happened?'),
        'categories' => [
            'overcharging' => __('Overcharging'),
            'staff' => __('Rude driver or conductor'),
            'driving' => __('Reckless driving'),
            'no_stop' => __('Bus did not stop'),
            'other' => __('Something else'),
        ],
        'busNumber' => __('What is the bus number? (optional)'),
        'when' => __('When did it happen? (optional)'),
        'details' => __('Tell us what happened.'),
        'tooShort' => __('Please write a little more.'),
        'contact' => __('How can Pabama reach you? Phone or email (optional). It is used only to reply to this complaint.'),
        'skip' => __('Skip'),
        'sent' => __('Complaint sent'),
        'ticketLabel' => __('Ticket number'),
        'keep' => __('Keep this number to check the status.'),
        'failed' => __('Sorry, it could not be sent right now. Please call the hotline.'),
        'askTicket' => __('Type your ticket number (like BP-1127-0042).'),
        'ticketStatus' => __('Ticket :ticket: :status (filed :time).'),
        'noTicket' => __('No ticket with that number. Check it and try again.'),
        'urgentText' => __('If anyone is hurt or in danger, call 911 now. You can also call the Pabama hotline.'),
        'call911' => __('Call 911'),
        'callHotline' => __('Call the Pabama hotline'),
        'offline' => __('No connection right now. We\'ll keep trying.'),
    ];
@endphp
<div class="helper" data-helper
     data-info="{{ route('helper.info') }}" data-buses="{{ route('helper.buses') }}"
     data-complaints="{{ route('helper.complaints.store') }}" data-ticket="{{ url('helper/complaints') }}" data-understand="{{ route('helper.understand') }}"
     data-fares="{{ route('fares') }}" data-csrf="{{ csrf_token() }}">
    <script type="application/json" data-helper-text>{!! json_encode($helperText, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <button type="button" class="helper-fab" data-helper-open aria-expanded="false" aria-label="{{ __('Ask Pabama Helper') }}" title="{{ __('Ask Pabama Helper') }}" hidden>
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v8a2.5 2.5 0 0 1-2.5 2.5H10l-4.5 4v-4h0A1.5 1.5 0 0 1 4 14.5Z"/><path d="M8.5 9.5h.01M12 9.5h.01M15.5 9.5h.01"/></svg>
        <span class="helper-fab-label">{{ __('Helper') }}</span>
    </button>
</div>
