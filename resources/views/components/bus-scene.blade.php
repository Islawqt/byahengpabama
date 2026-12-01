@props(['scene' => '404'])
{{-- The little Pabama bus acting out what went wrong (error pages):
     404 flat tire · 403 road closed · 419 out of fuel · 429 red light ·
     500 engine trouble · 503 at the garage. Plain SVG + CSS (bus-scene.css);
     still when the phone asks for less motion. Decorative only. --}}
@php
    $x = ['403' => 40, '419' => 60, '429' => 60][$scene] ?? 95;
    $y = $scene === '503' ? 18 : 40;
@endphp
<svg {{ $attributes->merge(['class' => 'bus-scene bs-'.$scene]) }} viewBox="0 0 480 200" aria-hidden="true" focusable="false">
    <line class="bs-ground" x1="0" y1="181" x2="480" y2="181" />
    <g class="bs-grass"><path d="M30 181q4-14 8 0z"/><path d="M38 181q5-18 9 0z"/><path d="M430 181q4-12 8 0z"/><path d="M439 181q5-16 9 0z"/></g>

    @if ($scene === '503')
        <g class="bs-jack"><rect x="215" y="166" width="40" height="15" rx="2"/><rect x="226" y="150" width="18" height="18"/></g>
        @foreach ([40, 430] as $cx)
            <g class="bs-cone" transform="translate({{ $cx }},181)"><path d="M0 0L8-26L16 0z"/><rect x="3" y="-14" width="10" height="4" fill="#fff"/><rect x="-3" y="0" width="22" height="4"/></g>
        @endforeach
    @endif
    @if ($scene === '429')
        <g transform="translate(420,30)"><rect class="bs-pole" x="-4" y="40" width="8" height="112"/><rect x="-14" y="0" width="28" height="50" rx="7" fill="#1E1E1E"/><circle class="bs-red" cx="0" cy="13" r="8"/><circle class="bs-green" cx="0" cy="36" r="8"/></g>
    @endif
    @if ($scene === '403')
        <g transform="translate(360,40)"><rect class="bs-pole" x="0" y="86" width="12" height="56"/>
            <g class="bs-arm"><rect x="-120" y="88" width="126" height="10" rx="5" fill="#fff" stroke="#B00000" stroke-width="2"/>@for ($i = 0; $i < 5; $i++)<rect x="{{ -112 + $i * 24 }}" y="88" width="10" height="10" fill="#B00000"/>@endfor</g></g>
    @endif
    @if ($scene === '419')
        <g class="bs-gauge" transform="translate(410,46)"><path d="M-30 0a30 30 0 0 1 60 0" fill="none" stroke-width="7" stroke-linecap="round"/>
            <text x="-36" y="16" fill="#B00000">E</text><text x="28" y="16" fill="#0E8A4F">F</text>
            <g class="bs-needle"><line x1="0" y1="0" x2="0" y2="-24" stroke-width="3" stroke-linecap="round"/></g><circle r="4"/></g>
    @endif

    <g transform="translate({{ $x }},{{ $y }})">
        <g class="bs-bus">
            {{-- Body, roof and the white Pabama stripe. --}}
            <path d="M20 46a16 16 0 0 1 16-16h214a20 20 0 0 1 20 20v62a10 10 0 0 1-10 10H30a10 10 0 0 1-10-10z" fill="#B00000"/>
            <path d="M36 30h214a20 20 0 0 1 20 20v-2H20v-2a16 16 0 0 1 16-16z" fill="#8F0000"/>
            <rect x="20" y="92" width="250" height="7" fill="#FFFFFF"/>
            {{-- Windows, door, windshield, mirror, lights. --}}
            <rect x="32" y="52" width="36" height="30" rx="6" fill="#2A2A2A"/><rect x="74" y="52" width="36" height="30" rx="6" fill="#2A2A2A"/>
            <rect x="116" y="52" width="36" height="30" rx="6" fill="#2A2A2A"/><rect x="158" y="52" width="26" height="30" rx="6" fill="#2A2A2A"/>
            <rect x="190" y="52" width="24" height="62" rx="4" fill="#3B3B3B"/><line x1="202" y1="54" x2="202" y2="112" stroke="#2A2A2A" stroke-width="2"/>
            <path d="M222 52h30a12 12 0 0 1 12 12v18h-42z" fill="#3B4A55"/>
            <path d="M268 56h6v14h-6" fill="none" stroke="#2A2A2A" stroke-width="3" stroke-linecap="round"/>
            <rect x="256" y="102" width="12" height="8" rx="3" class="bs-lamp"/>
            <rect x="21" y="102" width="7" height="8" rx="2" fill="#FF8A80"/>
            <text x="145" y="113" class="bs-name">PABAMA</text>
            <g class="bs-hood"><rect x="236" y="86" width="34" height="34" rx="4" fill="#9A0000"/></g>
            {{-- Wheel arches and wheels. --}}
            <path d="M48 122a22 22 0 0 1 44 0M198 122a22 22 0 0 1 44 0" fill="#7A0000"/>
            <g class="bs-wheel bs-w1"><circle cx="70" cy="124" r="17" fill="#1E1E1E"/><circle cx="70" cy="124" r="7" fill="#BDBBB4"/><rect x="68" y="113" width="4" height="5" fill="#BDBBB4"/></g>
            <g class="bs-wheel bs-w2"><circle cx="220" cy="124" r="17" fill="#1E1E1E"/><circle cx="220" cy="124" r="7" fill="#BDBBB4"/><rect x="218" y="113" width="4" height="5" fill="#BDBBB4"/></g>
        </g>
    </g>

    @if ($scene === '404')
        <g class="bs-hiss"><path d="M0 0l12-6"/><path d="M2 8h14"/><path d="M0 16l12 6"/></g>
        <g class="bs-spare"><circle r="14" fill="#1E1E1E"/><circle r="6" fill="#BDBBB4"/><rect x="-2" y="-12" width="4" height="6" fill="#BDBBB4"/></g>
    @endif
    @if ($scene === '500')
        <g class="bs-warn" transform="translate(300,34)"><path d="M12 0L24 22H0z" fill="#F5B000"/><rect x="11" y="7" width="2.5" height="8" fill="#1E1E1E"/><rect x="11" y="17" width="2.5" height="2.5" fill="#1E1E1E"/></g>
        <circle class="bs-puff bs-s1" cx="352" cy="126" r="8"/><circle class="bs-puff bs-s2" cx="360" cy="126" r="10"/><circle class="bs-puff bs-s3" cx="346" cy="126" r="7"/>
    @endif
    @if ($scene === '503')
        <g transform="translate(240,6)"><g class="bs-sign"><line x1="0" y1="0" x2="0" y2="14" stroke-width="2"/><rect x="-40" y="14" width="80" height="26" rx="5"/><text x="0" y="32">{{ __('BACK SOON') }}</text></g></g>
    @endif
</svg>
