@extends('layouts.app')

@section('title', __('home.meta_title'))
@section('description', t('home.meta_description'))
@section('canonical', url('/'.app()->getLocale()))

@section('content')
@php
    $heroItems = [
        ['sofa', 'sea', '320 ₼', '8%', '14%', '-8deg', '1'],
        ['bicycle', 'nar', '180 ₼', '52%', '4%', '6deg', '.92'],
        ['phone', 'sun', '450 ₼', '70%', '38%', '-5deg', '.78'],
        ['glass', 'flame', '25 ₼', '6%', '58%', '7deg', '.7'],
        ['lamp', 'leaf', '60 ₼', '40%', '60%', '-4deg', '.8'],
    ];
@endphp

{{-- HERO ------------------------------------------------------------- --}}
<section class="hero">
    <div class="hero__lattice" aria-hidden="true"></div>
    <div class="hero__copy">
        <p class="kicker"><x-glyph name="flame"/>{{ __('home.hero.kicker') }}</p>
        <h1 class="hero__title">
            <span>{{ __('home.hero.title_a') }}</span>
            <span>{{ __('home.hero.title_b') }}</span>
            <span class="hero__hl">{{ __('home.hero.title_c') }}<svg viewBox="0 0 300 18" preserveAspectRatio="none" aria-hidden="true"><path d="M3 12C40 3 70 16 110 8s70-6 100 2 60 1 87-5" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round"/></svg></span>
        </h1>
        <p class="hero__sub">{{ __('home.hero.sub') }}</p>

        <form class="finder" action="{{ route('listings.index') }}" role="search">
            <label class="finder__q">
                <x-glyph name="search"/>
                <span class="sr">{{ __('site.search') }}</span>
                <input type="search" name="q" placeholder="{{ __('home.hero.search_ph') }}" maxlength="120" autocomplete="off">
            </label>
            <label class="finder__city">
                <x-glyph name="pin"/>
                <span class="sr">{{ __('site.city') }}</span>
                <select name="city">
                    <option value="">{{ __('home.hero.city_all') }}</option>
                    @foreach($cities as $city)<option value="{{ $city->slug }}">{{ $city->name }}</option>@endforeach
                </select>
            </label>
            <button class="btn btn--sun" type="submit">{{ __('home.hero.search') }}<x-glyph name="arrow-right"/></button>
        </form>

        <div class="hero__row">
            <a class="hero__sell" href="{{ route('register', ['as' => 'seller']) }}">{{ __('home.hero.sell_cta') }}<x-glyph name="arrow-up-right"/></a>
            @if(($stats['listings'] ?? 0) >= 1)
                <span class="live"><i></i>{{ __('home.hero.live', ['count' => $stats['listings']]) }}</span>
            @endif
        </div>
    </div>

    <div class="collage" aria-hidden="true">
        <x-star class="collage__star"/>
        @foreach($heroItems as $i => [$art, $pal, $price, $x, $y, $rot, $scale])
            <div class="sticker" style="--x:{{ $x }};--y:{{ $y }};--rot:{{ $rot }};--s:{{ $scale }};--d:{{ $i * 0.6 }}s">
                <x-art :name="$art" :palette="$pal"/>
                <span class="tag">{{ $price }}</span>
            </div>
        @endforeach
    </div>

    <div class="hero__cats" role="list">
        @foreach($categories as $cat)
            <a role="listitem" href="{{ route('categories.show', $cat->slug) }}"><x-art :name="$cat->icon" :palette="['nar','sea','sun','leaf','flame','plum','sky'][$loop->index % 7]"/><span>{{ $cat->name }}</span></a>
        @endforeach
    </div>
</section>

{{-- LIVE BELT -------------------------------------------------------- --}}
@if($latest->count() >= 6)
<section class="belt" aria-label="{{ __('home.belt.title') }}">
    <h2 class="belt__title"><span class="live"><i></i></span>{{ __('home.belt.title') }}</h2>
    <div class="belt__viewport">
        <div class="belt__track">
            @foreach([0, 1] as $copy)
                <ul class="belt__set" @if($copy) aria-hidden="true" @endif>
                    @foreach($latest as $item)
                        <li>
                            <a href="{{ $item->url() }}" @if($copy) tabindex="-1" @endif>
                                <img src="{{ $item->thumbUrl() }}" alt="{{ $copy ? '' : $item->title }}" loading="lazy" width="{{ $item->cover_width ?: 600 }}" height="{{ $item->cover_height ?: 600 }}">
                                <span class="tag">{{ (float) $item->price === 0.0 ? __('listings.free') : money($item->price) }}</span>
                                <em>{{ $item->title }}</em>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>
    <a class="belt__all" href="{{ route('listings.index') }}">{{ __('home.belt.all') }}<x-glyph name="arrow-right"/></a>
</section>
@endif

{{-- PERSONAL STRIP (only when we know something about the visitor) ---- --}}
@if($recommended['reason'] !== 'trending' && $recommended['items']->count() >= 4)
<section class="band band--paper">
    <div class="wrap">
        <header class="band__head">
            <h2 class="display">{{ __('home.for_you.title') }}</h2>
            <p class="muted">{{ $recommended['reason'] === 'searched' ? __('home.for_you.searched') : __('home.for_you.viewed', ['category' => $recommended['label']]) }}</p>
        </header>
        <div class="mosaic">
            @foreach($recommended['items']->take(8) as $item)<x-tile :listing="$item"/>@endforeach
        </div>
    </div>
</section>
@endif

{{-- TODAY vs US ------------------------------------------------------ --}}
<section class="versus" id="why">
    <div class="wrap">
        <h2 class="display versus__title">{{ __('home.versus.title') }}</h2>
        <div class="versus__head" aria-hidden="true">
            <span class="versus__today">{{ __('home.versus.today') }}</span>
            <span class="versus__star"><x-star/></span>
            <span class="versus__us">{{ t('home.versus.us') }}</span>
        </div>
        <ol class="versus__list">
            @foreach(__('home.versus.rows') as $i => $row)
                <li>
                    <span class="versus__n" aria-hidden="true">{{ sprintf('%02d', $i + 1) }}</span>
                    <p class="versus__bad"><x-glyph name="x"/><span class="sr">{{ __('home.versus.today') }}: </span>{{ $row[0] }}</p>
                    <p class="versus__good"><x-glyph name="check"/><span class="sr">{{ t('home.versus.us') }}: </span>{{ $row[1] }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- HOW IT WORKS ----------------------------------------------------- --}}
<section class="how" id="how">
    <div class="wrap">
        <h2 class="display how__title">{{ __('home.how.title') }}</h2>
        <div class="how__tracks">
            @foreach(['sell' => ['camera', 'tag', 'phone'], 'buy' => ['search', 'user', 'phone']] as $track => $icons)
                <div class="track track--{{ $track }}">
                    <h3 class="track__name">{{ __('home.how.'.$track.'.name') }}</h3>
                    <ol>
                        @foreach($icons as $n => $icon)
                            <li>
                                <span class="track__no">{{ $n + 1 }}</span>
                                <span class="track__icon"><x-glyph :name="$icon"/></span>
                                <strong>{{ __('home.how.'.$track.'.steps.'.$n.'.t') }}</strong>
                                <span>{{ __('home.how.'.$track.'.steps.'.$n.'.d') }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- SCREENS ---------------------------------------------------------- --}}
<section class="screens">
    <div class="wrap screens__wrap">
        <div class="screens__copy">
            <h2 class="display">{{ __('home.screens.title') }}</h2>
            <p>{{ t('home.screens.sub') }}</p>
            <ul class="ticks">
                @foreach(__('home.screens.points') as $point)<li><x-glyph name="check"/>{{ $point }}</li>@endforeach
            </ul>
            <button type="button" class="btn btn--primary" data-install hidden><x-glyph name="download"/>{{ __('site.install') }}</button>
            <p class="screens__ios" data-ios-hint hidden>{{ __('site.install_ios') }}</p>
        </div>
        <div class="phones" aria-hidden="false">
            @foreach(['browse', 'detail', 'dashboard'] as $shot)
                <figure class="phone phone--{{ $shot }}">
                    <div class="phone__screen"><img src="/images/landing/{{ $shot }}-{{ app()->getLocale() }}.webp" alt="{{ __('home.screens.alt.'.$shot) }}" loading="lazy" width="390" height="780"></div>
                    <figcaption>{{ __('home.screens.cap.'.$shot) }}</figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>

{{-- SELLERS ---------------------------------------------------------- --}}
<section class="sellers">
    <div class="wrap sellers__wrap">
        <div class="sellers__viz" aria-hidden="true">
            <span class="sellers__sample">{{ __('home.sellers.sample') }}</span>
            <div class="sellers__nums"><b>1 248</b><span><x-glyph name="eye"/>{{ __('listings.views') }}</span></div>
            <x-sparkline :values="[4, 9, 7, 14, 12, 22, 18, 31, 27, 44, 39, 58, 52, 71]" :height="140"/>
            <div class="sellers__chips"><span><x-glyph name="phone"/>38</span><span><x-glyph name="whatsapp"/>21</span><span><x-glyph name="heart"/>47</span></div>
        </div>
        <div class="sellers__copy">
            <h2 class="display">{{ __('home.sellers.title') }}</h2>
            <ul class="ticks ticks--light">
                @foreach(__('home.sellers.points') as $point)<li><x-glyph name="check"/>{{ $point }}</li>@endforeach
            </ul>
            <a class="btn btn--sun btn--lg" href="{{ route('register', ['as' => 'seller']) }}">{{ __('home.sellers.cta') }}<x-glyph name="arrow-right"/></a>
        </div>
    </div>
</section>

{{-- SAFETY ----------------------------------------------------------- --}}
<section class="safe">
    <div class="wrap">
        <h2 class="display">{{ __('home.safe.title') }}</h2>
        <ul class="safe__list">
            @foreach(['pin', 'lock', 'eye', 'alert'] as $i => $icon)
                <li><span><x-glyph :name="$icon"/></span><strong>{{ __('home.safe.items.'.$i) }}</strong></li>
            @endforeach
        </ul>
        <a class="link-arrow" href="{{ route('pages.safety') }}">{{ __('home.safe.more') }}<x-glyph name="arrow-right"/></a>
    </div>
</section>

{{-- CATEGORIES ------------------------------------------------------- --}}
<section class="cats">
    <div class="wrap">
        <h2 class="display">{{ __('home.cats.title') }}</h2>
        <div class="cats__grid">
            @foreach($categories as $cat)
                <a class="cat cat--{{ $loop->index % 7 }}" href="{{ route('categories.show', $cat->slug) }}">
                    <x-art :name="$cat->icon" :palette="['nar','sea','sun','leaf','flame','plum','sky'][$loop->index % 7]"/>
                    <strong>{{ $cat->name }}</strong>
                    @if($cat->listings_count > 0)<small>{{ $cat->listings_count }}</small>@endif
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- FAQ -------------------------------------------------------------- --}}
<section class="faq">
    <div class="wrap faq__wrap">
        <h2 class="display">{{ __('home.faq.title') }}</h2>
        <div class="faq__list">
            @foreach(__('home.faq.items') as $item)
                <details>
                    <summary>{{ $item[0] }}<x-glyph name="plus"/></summary>
                    <p>{{ t_str($item[1]) }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>

{{-- FINAL CTA -------------------------------------------------------- --}}
<section class="finale">
    <x-star class="finale__star"/>
    <div class="wrap finale__wrap">
        <h2 class="display">{{ __('home.finale.title') }}</h2>
        <div class="finale__actions">
            <a class="btn btn--sun btn--lg" href="{{ route('register', ['as' => 'seller']) }}">{{ __('home.finale.sell') }}<x-glyph name="arrow-right"/></a>
            <a class="btn btn--ghost-light btn--lg" href="{{ route('listings.index') }}">{{ __('home.finale.browse') }}</a>
        </div>
    </div>
</section>
@endsection
