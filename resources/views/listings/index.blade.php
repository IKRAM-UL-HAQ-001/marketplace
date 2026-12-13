@extends('layouts.app')

@php
    $heading = $activeCategory?->name
        ?? (filled($filters['q'] ?? null) ? __('listings.results_for', ['q' => $filters['q']]) : __('listings.all'));
    $filtered = filled($filters['q'] ?? null) || filled($filters['city'] ?? null) || isset($filters['min']) || isset($filters['max']) || filled($filters['condition'] ?? null) || $sort !== 'new';
    $query = collect($filters)->except(['page', 'category'])->filter(fn ($v) => $v !== null && $v !== '')->all();
@endphp

@section('title', $activeCategory ? $activeCategory->name.' — '.__('listings.buy_in_az') : __('listings.browse_title'))
@section('description', $activeCategory ? __('listings.category_description', ['category' => $activeCategory->name]) : t('site.meta_description'))
@if($filtered || $page > 1)@section('noindex', '1')@endif
@if($activeCategory)@section('canonical', route('categories.show', $activeCategory->slug))@endif

@section('content')
<section class="browse">
    <header class="browse__head">
        <div class="wrap wrap--wide">
            <nav class="crumbs" aria-label="{{ __('site.breadcrumb') }}"><a href="{{ route('home') }}">{{ __('site.nav.home') }}</a><x-glyph name="chev-right"/>@if($activeCategory)<a href="{{ route('listings.index') }}">{{ __('site.nav.browse') }}</a><x-glyph name="chev-right"/><span class="crumbs__here" aria-current="page">{{ $activeCategory->name }}</span>@else<span class="crumbs__here" aria-current="page">{{ __('site.nav.browse') }}</span>@endif</nav>
            <h1 class="display browse__title">{{ $heading }}</h1>
        </div>
        <div class="chips" role="list">
            <a role="listitem" href="{{ route('listings.index', $query) }}" @class(['chip', 'is-on' => ! $activeCategory])><x-glyph name="grid"/>{{ __('listings.all_short') }}</a>
            @foreach($categories as $cat)
                <a role="listitem" href="{{ route('categories.show', ['category' => $cat->slug] + $query) }}" @class(['chip', 'is-on' => $activeCategory?->id === $cat->id])><x-art :name="$cat->icon" :palette="['nar','sea','sun','leaf','flame','plum','sky'][$loop->index % 7]"/>{{ $cat->name }}</a>
            @endforeach
        </div>
    </header>

    <form class="filters" method="get" action="{{ $activeCategory ? route('categories.show', $activeCategory->slug) : route('listings.index') }}">
        <label class="filters__q"><x-glyph name="search"/><span class="sr">{{ __('site.search') }}</span><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('site.search_placeholder') }}" maxlength="120"></label>
        <details class="filters__more" open>
            <summary><x-glyph name="sliders"/>{{ __('listings.filters') }}<x-glyph name="chev-down"/></summary>
            <div class="filters__grid">
        <label><span>{{ __('site.city') }}</span>
                <select name="city"><option value="">{{ __('home.hero.city_all') }}</option>@foreach($cities as $c)<option value="{{ $c->slug }}" @selected($activeCity?->id === $c->id)>{{ $c->name }}</option>@endforeach</select></label>
            <label><span>{{ __('listings.price_from') }}</span><input type="number" name="min" min="0" step="1" inputmode="numeric" value="{{ $filters['min'] ?? '' }}" placeholder="0"></label>
            <label><span>{{ __('listings.price_to') }}</span><input type="number" name="max" min="0" step="1" inputmode="numeric" value="{{ $filters['max'] ?? '' }}" placeholder="∞"></label>
            <label><span>{{ __('listings.condition') }}</span>
                <select name="condition"><option value="">{{ __('listings.any') }}</option>@foreach(config('marketplace.conditions') as $c)<option value="{{ $c }}" @selected(($filters['condition'] ?? '') === $c)>{{ __('listings.conditions.'.$c) }}</option>@endforeach</select></label>
            <label><span>{{ __('listings.sort') }}</span>
                <select name="sort">@foreach(['new', 'price_asc', 'price_desc', 'popular'] as $s)<option value="{{ $s }}" @selected($sort === $s)>{{ __('listings.sorts.'.$s) }}</option>@endforeach</select></label>
            <button class="btn btn--primary btn--sm" type="submit"><x-glyph name="sliders"/>{{ __('listings.apply') }}</button>
            @if($filtered)<a class="filters__reset" href="{{ $activeCategory ? route('categories.show', $activeCategory->slug) : route('listings.index') }}">{{ __('listings.reset') }}</a>@endif
            </div>
        </details>
    </form>

    <div class="wrap wrap--wide">
        @if($listings->isEmpty() && ! $wall)
            <div class="empty">
                <x-art name="tag" palette="sun"/>
                <h2 class="display">{{ __('listings.empty_title') }}</h2>
                <p>{{ __('listings.empty_text') }}</p>
                <div class="empty__actions">
                    <a class="btn btn--primary" href="{{ route('listings.index') }}">{{ __('listings.reset') }}</a>
                    <a class="btn btn--ghost" href="{{ route('register', ['as' => 'seller']) }}">{{ __('site.nav.sell') }}</a>
                </div>
            </div>
        @else
            <div class="mosaic">
                @foreach($listings as $listing)
                    <x-tile :listing="$listing" :saved="in_array($listing->id, $savedIds)"/>
                @endforeach
            </div>
        @endif

        @if($wall || $atGuestEnd)
            <aside class="wall">
                <div class="wall__ghost" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                <div class="wall__card">
                    <x-art name="phone" palette="sun"/>
                    <h2 class="display">{{ __('listings.wall_title') }}</h2>
                    <p>{{ __('listings.wall_text') }}</p>
                    <div class="wall__actions">
                        <a class="btn btn--primary btn--lg" href="{{ route('register') }}">{{ __('site.nav.register') }}<x-glyph name="arrow-right"/></a>
                        <a class="btn btn--ghost btn--lg" href="{{ route('login') }}">{{ __('site.nav.login') }}</a>
                    </div>
                </div>
            </aside>
        @elseif($listings->hasMorePages() || $listings->currentPage() > 1)
            <nav class="pager" aria-label="{{ __('listings.pages') }}">
                @if($listings->currentPage() > 1)<a class="btn btn--ghost" rel="prev" href="{{ $listings->previousPageUrl() }}"><x-glyph name="chev-left"/>{{ __('listings.prev') }}</a>@endif
                <span>{{ __('listings.page', ['n' => $listings->currentPage()]) }}</span>
                @if($listings->hasMorePages())<a class="btn btn--primary" rel="next" href="{{ $listings->nextPageUrl() }}">{{ __('listings.next') }}<x-glyph name="chev-right"/></a>@endif
            </nav>
        @endif
    </div>
</section>
@endsection
