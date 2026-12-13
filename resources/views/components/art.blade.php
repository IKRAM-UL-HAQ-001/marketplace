@props(['name', 'palette' => 'nar'])
<svg {{ $attributes->merge(['class' => 'art']) }} viewBox="0 0 200 200" aria-hidden="true" focusable="false" stroke="#1B1612" stroke-width="4" stroke-linejoin="round" stroke-linecap="round">{!! \App\Support\Art::shapes(\App\Support\Art::forIcon($name), $palette) !!}</svg>
