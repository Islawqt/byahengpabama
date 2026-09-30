@props(['tone' => 'info', 'title' => null]) {{-- info | ok | warn | danger --}}
@php
    $icon = ['ok' => 'check-circle', 'warn' => 'alert', 'danger' => 'alert'][$tone] ?? 'info';
@endphp
<div {{ $attributes->merge(['class' => 'alert alert-'.$tone]) }}>
    <x-ui.icon :name="$icon" />
    <div class="alert-body">
        @if ($title)<p class="alert-title">{{ $title }}</p>@endif
        <div>{{ $slot }}</div>
    </div>
</div>
