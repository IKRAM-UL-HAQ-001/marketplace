@props(['values' => [], 'height' => 120])
@php
    $values = array_values($values);
    $n = max(count($values), 2);
    $max = max(max($values ?: [0]), 1);
    $w = 400; $h = $height; $padX = 6; $padY = 14;
    $pts = [];
    foreach ($values as $i => $v) {
        $x = $padX + ($w - 2 * $padX) * ($i / ($n - 1));
        $y = $h - $padY - ($h - 2 * $padY) * ($v / $max);
        $pts[] = [round($x, 1), round($y, 1)];
    }
    $line = collect($pts)->map(fn ($p, $i) => ($i === 0 ? 'M' : 'L').$p[0].' '.$p[1])->implode(' ');
    $area = $line.' L'.end($pts)[0].' '.$h.' L'.$pts[0][0].' '.$h.' Z';
    $last = end($pts);
@endphp
<svg {{ $attributes->merge(['class' => 'spark']) }} viewBox="0 0 {{ $w }} {{ $h }}" preserveAspectRatio="none" role="img" aria-label="{{ implode(', ', $values) }}">
    <path d="{{ $area }}" class="spark__area"/>
    <path d="{{ $line }}" class="spark__line" vector-effect="non-scaling-stroke"/>
    <circle cx="{{ $last[0] }}" cy="{{ $last[1] }}" r="5" class="spark__dot"/>
</svg>
