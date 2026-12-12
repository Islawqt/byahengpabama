@props(['count' => 0])
{{-- The admin bell: new complaints and lost item reports, and overdue ones (admin-updates.js). --}}
<button type="button" class="updates-bell" data-updates-bell aria-haspopup="dialog" aria-expanded="false" aria-controls="updates-panel"
        aria-label="Updates{{ $count ? ', '.$count.' need attention' : '' }}" title="Updates">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" /><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
    </svg>
    <span class="updates-count" data-updates-count @if (! $count) hidden @endif>{{ $count }}</span>
</button>
