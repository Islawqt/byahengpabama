@props(['status'])
{{-- A bus status from App\Services\BusPosition, with its tone and label. --}}
<x-ui.badge :tone="\App\Services\BusPosition::toneFor($status)" {{ $attributes }}>{{ \App\Services\BusPosition::labelFor($status) }}</x-ui.badge>
