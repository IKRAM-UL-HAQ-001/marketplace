@props(['holed' => false])
@php
    // Eight-pointed star: two overlapping squares.
    $R = 50; $r = $R * 0.7654; $pts = [];
    for ($k = 0; $k < 16; $k++) {
        $rad = $k % 2 === 0 ? $R : $r;
        $a = deg2rad(-90 + $k * 22.5);
        $pts[] = round(50 + $rad * cos($a), 2).' '.round(50 + $rad * sin($a), 2);
    }
    $d = 'M'.implode('L', $pts).'Z'.($holed ? 'M50 39a11 11 0 1 0 0 22a11 11 0 1 0 0-22z' : '');
@endphp
<svg {{ $attributes }} viewBox="0 0 100 100" aria-hidden="true" focusable="false"><path d="{{ $d }}" fill="currentColor" fill-rule="evenodd"/></svg>
