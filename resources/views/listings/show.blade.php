@extends('layouts.app')

@php
    $images = $listing->images;
    $isFree = (float) $listing->price === 0.0;
    $price = $isFree ? __('listings.free') : money($listing->price);
    $sold = $listing->status === 'sold';
    $conditionSchema = ['new' => 'NewCondition', 'like_new' => 'UsedCondition', 'good' => 'UsedCondition', 'fair' => 'UsedCondition', 'for_parts' => 'DamagedCondition'][$listing->condition] ?? 'UsedCondition';
    $waText = rawurlencode(t('listings.whatsapp_text', ['title' => $listing->title, 'url' => $listing->url()]));
    $where = trim(($listing->address ? $listing->address.', ' : '').($listing->district ? $listing->district.', ' : '').($city?->name ?? ''), ', ');
@endphp

@section('title', $listing->title.' — '.$price)
@section('description', \App\Support\Text::excerpt($listing->description, 155))
@section('canonical', $listing->url())
@section('og_type', 'product')
@section('og_image', $listing->coverUrl() ?: url('/images/og.png'))
@if(! $listing->isLive())@section('noindex', '1')@endif

@push('head')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $listing->title,
    'description' => \App\Support\Text::excerpt($listing->description, 300),
    'image' => $images->map->url()->filter()->values()->all() ?: null,
    'category' => $category?->nameIn('en'),
    'itemCondition' => 'https://schema.org/'.$conditionSchema,
    'offers' => [
        '@type' => 'Offer', 'price' => number_format($listing->price, 2, '.', ''), 'priceCurrency' => $listing->currency,
        'availability' => $sold ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
        'url' => $listing->url(),
        'areaServed' => $city?->nameIn('en'),
    ],
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<article class="item">
    <div class="item__bar">
        <x-back :fallback="$category ? route('categories.show', $category->slug) : route('listings.index')"/>
        <nav class="crumbs" aria-label="{{ __('site.breadcrumb') }}">
            <a href="{{ route('home') }}">{{ __('site.nav.home') }}</a>
            @if($category)<x-glyph name="chev-right"/><a href="{{ route('categories.show', $category->slug) }}">{{ $category->name }}</a>@endif
            <x-glyph name="chev-right"/><span class="crumbs__here" aria-current="page">{{ $listing->title }}</span>
        </nav>
    </div>
    <div class="item__stage">
        <div class="gallery" data-gallery>
            <div class="gallery__track" tabindex="0" aria-label="{{ __('listings.photos') }}">
                @forelse($images as $img)
                    <figure class="gallery__slide" style="--img: url('{{ $img->thumbUrl() }}')"><img src="{{ $img->url() }}" alt="{{ $listing->title }} — {{ $loop->iteration }}/{{ $images->count() }}" width="{{ $img->width }}" height="{{ $img->height }}" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif></figure>
                @empty
                    <figure class="gallery__slide gallery__slide--empty"><x-glyph name="image"/></figure>
                @endforelse
            </div>
            @if($images->count() > 1)
                <button class="gallery__nav gallery__nav--prev" type="button" data-gallery-prev aria-label="{{ __('listings.prev') }}"><x-glyph name="chev-left"/></button>
                <button class="gallery__nav gallery__nav--next" type="button" data-gallery-next aria-label="{{ __('listings.next') }}"><x-glyph name="chev-right"/></button>
                <span class="gallery__count" data-gallery-count>1 / {{ $images->count() }}</span>
            @endif
            @if($images->isNotEmpty())<button class="gallery__zoom" type="button" data-gallery-zoom aria-label="{{ __('listings.enlarge') }}" title="{{ __('listings.enlarge') }}"><x-glyph name="expand"/></button>@endif
            @if($sold)<span class="gallery__sold">{{ __('listings.sold') }}</span>@endif
        </div>
        @if($images->count() > 1)
            <div class="gallery__thumbs" data-gallery-thumbs>
                @foreach($images as $img)<button type="button" data-gallery-go="{{ $loop->index }}" aria-label="{{ $loop->iteration }}"><img src="{{ $img->thumbUrl() }}" alt="" loading="lazy"></button>@endforeach
            </div>
        @endif
    </div>

    <div class="item__info">
        @if($isOwner)
            <p class="notice notice--own"><x-glyph name="user"/>{{ __('listings.your_listing') }}<a href="{{ route('seller.listings.edit', $listing) }}">{{ __('listings.edit') }}</a></p>
        @endif
        @if($sold)<p class="notice"><x-glyph name="check"/>{{ __('listings.sold_notice') }}</p>@endif
        @if(! $listing->isLive() && ! $sold)<p class="notice"><x-glyph name="alert"/>{{ __('listings.status_notice.'.$listing->status) }}</p>@endif

        <div class="item__price"><span class="tag tag--xl">{{ $price }}</span>@if($listing->is_negotiable && ! $isFree)<span class="pill pill--sun">{{ __('listings.negotiable') }}</span>@endif</div>
        <h1 class="item__title display">{{ $listing->title }}</h1>

        <ul class="facts">
            <li><x-glyph name="sparkle"/>{{ __('listings.conditions.'.$listing->condition) }}</li>
            <li><x-glyph name="pin"/>{{ $city?->name }}@if($listing->district), {{ $listing->district }}@endif</li>
            <li><x-glyph name="clock"/>{{ $listing->published_at?->diffForHumans() }}</li>
            <li><x-glyph name="eye"/>{{ __('listings.views_count', ['count' => $listing->view_count]) }}</li>
        </ul>

        <div class="item__desc">{!! nl2br(e($listing->description)) !!}</div>

        <div class="item__actions">
            @auth
                @if(! $isOwner && $listing->isLive())
                    <form method="post" action="{{ route('listings.save', $listing) }}" data-save>@csrf
                        <button class="btn btn--ghost btn--sm" type="submit" aria-pressed="{{ $saved ? 'true' : 'false' }}"><x-glyph name="heart" :fill="$saved"/><span class="btn-label" data-on="{{ __('listings.saved') }}" data-off="{{ __('listings.save') }}">{{ $saved ? __('listings.saved') : __('listings.save') }}</span></button>
                    </form>
                @endif
            @endauth
            <button class="btn btn--ghost btn--sm" type="button" data-share data-title="{{ $listing->title }}" data-url="{{ $listing->url() }}" data-copied="{{ __('listings.link_copied') }}"><x-glyph name="share"/>{{ __('listings.share') }}</button>
            @unless($isOwner)<a class="btn btn--ghost btn--sm" href="{{ route('complaint', ['listing' => $listing->id]) }}"><x-glyph name="alert"/>{{ __('listings.report') }}</a>@endunless
        </div>

        {{-- Seller + contact. Contact details are only ever rendered for signed-in members. --}}
        <section class="seller" aria-labelledby="seller-h">
            <h2 id="seller-h" class="sr">{{ __('listings.seller') }}</h2>
            <div class="seller__who">
                <span class="avatar avatar--lg">{{ mb_strtoupper(mb_substr($listing->contact_name ?: '?', 0, 1)) }}</span>
                <div>
                    <strong>{{ $listing->contact_name }}</strong>
                    <small>{{ __('listings.member_since', ['year' => $listing->seller?->created_at?->format('Y')]) }} · {{ __('listings.active_listings', ['count' => $sellerActive]) }}</small>
                </div>
            </div>

            @if($showContact && ! $isOwner)
                <div class="contact" data-contact data-endpoint="{{ route('listings.contact', $listing) }}">
                    <a class="contact__phone" href="tel:{{ $listing->contact_phone }}" data-channel="call"><x-glyph name="phone"/><span>{{ \App\Support\PhoneNumber::format($listing->contact_phone) }}</span></a>
                    <div class="contact__row">
                        <a class="btn btn--primary" href="tel:{{ $listing->contact_phone }}" data-channel="call"><x-glyph name="phone"/>{{ __('listings.call') }}</a>
                        @if($listing->has_whatsapp)<a class="btn btn--wa" href="https://wa.me/{{ \App\Support\PhoneNumber::whatsappDigits($listing->contact_phone) }}?text={{ $waText }}" target="_blank" rel="noopener" data-channel="whatsapp"><x-glyph name="whatsapp"/>WhatsApp</a>@endif
                        @if($listing->contact_email)<a class="btn btn--ghost" href="mailto:{{ $listing->contact_email }}?subject={{ rawurlencode($listing->title) }}" data-channel="email"><x-glyph name="mail"/>{{ __('listings.email') }}</a>@endif
                    </div>
                    @if($where)
                        <p class="contact__where"><x-glyph name="pin"/><span>{{ $where }}</span><a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($where.', Azerbaijan') }}" target="_blank" rel="noopener">{{ __('listings.open_map') }}<x-glyph name="arrow-up-right"/></a></p>
                    @endif
                    <p class="contact__tip"><x-glyph name="shield"/>{{ __('listings.safety_tip') }} <a href="{{ route('pages.safety') }}">{{ __('listings.safety_link') }}</a></p>
                </div>
            @elseif(! $isOwner && $listing->isLive())
                <div class="lock">
                    <p class="lock__fake" aria-hidden="true"><x-glyph name="lock"/>+994 •• ••• •• ••</p>
                    <p class="lock__fake lock__fake--addr" aria-hidden="true"><x-glyph name="pin"/>•••••• •••, ••••</p>
                    <h2 class="lock__title">{{ __('listings.lock_title') }}</h2>
                    <p class="lock__text">{{ __('listings.lock_text') }}</p>
                    <div class="lock__actions">
                        <a class="btn btn--primary btn--lg" href="{{ route('register', ['next' => $listing->url()]) }}">{{ __('listings.lock_cta') }}<x-glyph name="arrow-right"/></a>
                        <a class="btn btn--ghost btn--lg" href="{{ route('login', ['next' => $listing->url()]) }}">{{ __('site.nav.login') }}</a>
                    </div>
                </div>
            @endif
        </section>
    </div>
</article>

@if($images->isNotEmpty())
<dialog class="lightbox" data-lightbox aria-label="{{ __('listings.photos') }}">
    <button class="lightbox__close" type="button" data-lightbox-close aria-label="{{ __('site.close') }}"><x-glyph name="x"/></button>
    <div class="lightbox__stage"><img alt="" data-lightbox-img></div>
    @if($images->count() > 1)
        <button class="lightbox__nav lightbox__nav--prev" type="button" data-lightbox-prev aria-label="{{ __('listings.prev') }}"><x-glyph name="chev-left"/></button>
        <button class="lightbox__nav lightbox__nav--next" type="button" data-lightbox-next aria-label="{{ __('listings.next') }}"><x-glyph name="chev-right"/></button>
    @endif
    <span class="lightbox__count" data-lightbox-count></span>
</dialog>
@endif

@if($similar->isNotEmpty())
<section class="band band--paper">
    <div class="wrap wrap--wide">
        <header class="band__head"><h2 class="display">{{ __('listings.similar') }}</h2></header>
        <div class="mosaic mosaic--tight">
            @foreach($similar as $item)<x-tile :listing="$item" :saved="in_array($item->id, $savedIds)"/>@endforeach
        </div>
    </div>
</section>
@endif
@endsection
