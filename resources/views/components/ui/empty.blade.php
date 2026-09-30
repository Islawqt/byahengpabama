@props(['title', 'icon' => 'info'])
<div {{ $attributes->merge(['class' => 'empty']) }}>
    <x-ui.icon :name="$icon" />
    <p class="empty-title">{{ $title }}</p>
    @if (trim($slot))<div class="empty-body">{{ $slot }}</div>@endif
    @isset($actions)<div class="empty-actions">{{ $actions }}</div>@endisset
</div>
