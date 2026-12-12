@props(['updates'])
{{-- The list behind the bell. Computers: drops down from the top-right corner.
     Phones: slides up from the bottom. Filled and kept fresh by admin-updates.js;
     the first list comes with the page, so it opens at once. --}}
<div class="updates-scrim" data-updates-close hidden></div>
<section class="updates-panel" id="updates-panel" role="dialog" aria-modal="false" aria-labelledby="updates-h" data-updates-panel
         data-url="{{ route('admin.updates') }}" data-seen-url="{{ route('admin.updates.seen') }}" data-csrf="{{ csrf_token() }}" hidden>
    <span class="updates-grab" aria-hidden="true"></span>
    <header class="updates-head">
        <h2 id="updates-h">Updates</h2>
        <button type="button" class="updates-link" data-updates-seen>Mark all as seen</button>
    </header>
    <div class="updates-tabs" role="tablist" aria-label="Show">
        <button type="button" role="tab" aria-selected="true" data-updates-tab="all">All <i data-updates-n="all"></i></button>
        <button type="button" role="tab" aria-selected="false" data-updates-tab="complaint">Complaints <i data-updates-n="complaint"></i></button>
        <button type="button" role="tab" aria-selected="false" data-updates-tab="lost">Lost items <i data-updates-n="lost"></i></button>
    </div>
    <div class="updates-list" data-updates-list></div>
    <footer class="updates-foot">
        <a href="{{ route('admin.complaints.index') }}">All complaints</a>
        <a href="{{ route('admin.lost.index') }}">All lost items</a>
    </footer>
    <script type="application/json" data-updates-data>{!! json_encode($updates, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
</section>
<div class="updates-toast" data-updates-toast role="status" aria-live="polite" hidden></div>
