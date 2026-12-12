@php($s = app(\App\Support\Settings::class))
{{-- One sheet for every Forward button (admin-updates.js). Phones: slides up; computers: a centred card. --}}
<div class="fwd-scrim" data-forward-close hidden></div>
<section class="fwd-sheet" role="dialog" aria-modal="true" aria-labelledby="fwd-h" data-forward-sheet hidden
         data-log="{{ route('admin.forward') }}" data-csrf="{{ csrf_token() }}" data-settings="{{ route('admin.settings') }}#forwarding-hr-and-mechanic"
         data-hr-email="{{ $s->get('forward.hr_email') }}" data-hr-phone="{{ $s->get('forward.hr_phone') }}"
         data-mechanic-email="{{ $s->get('forward.mechanic_email') }}" data-mechanic-phone="{{ $s->get('forward.mechanic_phone') }}">
    <span class="updates-grab" aria-hidden="true"></span>
    <header class="fwd-head">
        <h2 id="fwd-h">Forward</h2>
        <button type="button" class="fwd-x" data-forward-close aria-label="Close"><x-ui.icon name="x" /></button>
    </header>
    <p class="fwd-sub">Send this to the right team. It opens your own email, text or call app.</p>
    <div class="fwd-who" role="radiogroup" aria-label="Send to">
        <button type="button" role="radio" aria-checked="true" data-forward-who="hr">HR</button>
        <button type="button" role="radio" aria-checked="false" data-forward-who="mechanic">Mechanic</button>
    </div>
    <pre class="fwd-text" data-forward-text></pre>
    <div class="fwd-how">
        <a class="btn btn-primary" data-forward-via="email" href="#">Email</a>
        <a class="btn btn-secondary" data-forward-via="text" href="#">Text</a>
        <a class="btn btn-secondary" data-forward-via="call" href="#">Call</a>
    </div>
    <p class="fwd-missing" data-forward-missing hidden></p>
    <p class="fwd-note">The passenger's phone or email is not included.</p>
</section>
