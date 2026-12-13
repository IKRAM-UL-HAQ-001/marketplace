@props(['word' => true, 'mono' => false])
@php
    // Eight-pointed star (two overlapping squares) with a round hole, like a price-tag eyelet.
    $R = 19; $r = $R * 0.7654; $pts = [];
    for ($k = 0; $k < 16; $k++) {
        $rad = $k % 2 === 0 ? $R : $r;
        $a = deg2rad(-90 + $k * 22.5);
        $pts[] = round(20 + $rad * cos($a), 2).' '.round(20 + $rad * sin($a), 2);
    }
    $star = 'M'.implode('L', $pts).'Z';
    $hole = 'M20 15.4a4.6 4.6 0 1 0 0 9.2a4.6 4.6 0 1 0 0-9.2z';
@endphp
<span {{ $attributes->merge(['class' => 'logo'.($mono ? ' logo--mono' : '')]) }}>
    <svg class="logo__mark" viewBox="0 0 40 40" aria-hidden="true" focusable="false"><path d="{{ $star }}{{ $hole }}" fill="currentColor" fill-rule="evenodd"/></svg>
    @if($word)<span class="logo__word">{{ brand() }}</span>@endif
</span>
