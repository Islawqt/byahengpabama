@props(['tone' => 'neutral']) {{-- ok | warn | info | neutral | danger | brand --}}
<span {{ $attributes->merge(['class' => 'badge badge-'.$tone]) }}>{{ $slot }}</span>
