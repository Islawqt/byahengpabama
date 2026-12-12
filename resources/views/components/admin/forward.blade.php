@props(['complaint' => null, 'lost' => null, 'to' => 'hr', 'kind' => null, 'id' => null, 'text' => null])
@php
    // Forward to HR (complaints, lost items) or the mechanic (bus problems), through
    // the admin's own email, text or call app (admin-updates.js). The passenger's
    // phone or email is never included: staff reply through the admin.
    if ($complaint) {
        $kind = 'complaint';
        $id = $complaint->id;
        $text = 'Complaint '.$complaint->ticket."\n"
            .$complaint->categoryLabel().($complaint->bus_number ? ' · Bus '.$complaint->bus_number : '')."\n"
            .'Filed '.$complaint->created_at->format('M j, g:i A').' · '.$complaint->statusLabel()
            .($complaint->when ? "\nWhen: ".$complaint->when : '')."\n"
            .'"'.$complaint->details.'"';
    } elseif ($lost) {
        $kind = 'lost';
        $id = $lost->id;
        $text = 'Lost item '.$lost->ticket."\n"
            .$lost->itemLabel().': '.$lost->description."\n"
            .trim(($lost->route?->directionLabel() ?? '').', '.mb_strtolower($lost->timeLabel()), ', ')
            .($lost->busLabel() ? ' · '.$lost->busLabel() : '')."\n"
            .'Please ask the crew to check the bus.';
    }
@endphp
<button type="button" {{ $attributes->merge(['class' => 'btn btn-secondary btn-sm fwd-btn']) }} data-forward data-to="{{ $to }}" data-kind="{{ $kind }}" data-id="{{ $id }}" data-text="{{ $text }}">
    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 5 6 6-6 6" /><path d="M21 11H9a6 6 0 0 0-6 6v2" /></svg><span>Forward</span>
</button>
