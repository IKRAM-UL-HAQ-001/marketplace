@props(['listing', 'saved' => null])
@php
    $isSold = $listing->status === 'sold';
    $price = (float) $listing->price === 0.0 ? __('listings.free') : money($listing->price);
@endphp
<article {{ $attributes->class(['tile', 'tile--sold' => $isSold]) }} style="--r: {{ $listing->coverRatio() }}">
    <a class="tile__media" href="{{ $listing->url() }}" tabindex="-1" aria-hidden="true">
        @if($listing->thumbUrl())
            <img src="{{ $listing->thumbUrl() }}" alt="" loading="lazy" decoding="async" width="{{ $listing->cover_width ?: 600 }}" height="{{ $listing->cover_height ?: 600 }}">
        @else
            <span class="tile__empty"><x-glyph name="image"/></span>
        @endif
        <span class="tag">{{ $price }}</span>
        @if($isSold)<span class="tile__sold">{{ __('listings.sold') }}</span>@endif
    </a>
    <div class="tile__body">
        <h3 class="tile__title"><a href="{{ $listing->url() }}">{{ $listing->title }}</a></h3>
        <p class="tile__meta">
            <span>{{ $listing->city?->name ?? '' }}</span>
            <span aria-hidden="true">·</span>
            <time datetime="{{ $listing->published_at?->toIso8601String() }}">{{ $listing->published_at?->diffForHumans(short: true, parts: 1) }}</time>
        </p>
    </div>
    @auth
        <form class="tile__save" method="post" action="{{ route('listings.save', $listing) }}" data-save>
            @csrf
            <button type="submit" aria-pressed="{{ $saved ? 'true' : 'false' }}" aria-label="{{ __('listings.save') }}"><x-glyph name="heart" :fill="(bool) $saved"/></button>
        </form>
    @else
        <a class="tile__save" href="{{ route('login', ['next' => $listing->url()]) }}" aria-label="{{ __('listings.save') }}"><span><x-glyph name="heart"/></span></a>
    @endauth
</article>
