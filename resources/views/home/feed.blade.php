@extends('layouts.app')
@section('title', __('home.meta_title'))
@section('canonical', url('/'.app()->getLocale()))
@section('content')
<section class="feed">
    <header class="feed__head">
        <div class="wrap">
            <p class="kicker kicker--ink">{{ __('seller.hello', ['name' => auth()->user()->firstName()]) }}</p>
            <h1 class="display">{{ __('home.feed.title') }}</h1>
            <form class="finder finder--ink" action="{{ route('listings.index') }}" role="search">
                <label class="finder__q"><x-glyph name="search"/><span class="sr">{{ __('site.search') }}</span><input type="search" name="q" placeholder="{{ __('home.hero.search_ph') }}" maxlength="120" autocomplete="off"></label>
                <button class="btn btn--primary" type="submit">{{ __('home.hero.search') }}<x-glyph name="arrow-right"/></button>
            </form>
        </div>
        <div class="chips" role="list">
            @foreach($categories as $cat)
                <a role="listitem" class="chip" href="{{ route('categories.show', $cat->slug) }}"><x-art :name="$cat->icon" :palette="['nar','sea','sun','leaf','flame','plum','sky'][$loop->index % 7]"/>{{ $cat->name }}</a>
            @endforeach
        </div>
    </header>

    @if($recommended['items']->isNotEmpty())
    <div class="wrap wrap--wide feed__block">
        <header class="band__head">
            <h2 class="display">{{ $recommended['reason'] === 'trending' ? __('home.feed.trending') : __('home.for_you.title') }}</h2>
            @if($recommended['reason'] === 'viewed')<p class="muted">{{ __('home.for_you.viewed', ['category' => $recommended['label']]) }}</p>
            @elseif($recommended['reason'] === 'searched')<p class="muted">{{ __('home.for_you.searched') }}</p>@endif
        </header>
        <div class="mosaic">@foreach($recommended['items']->take(8) as $item)<x-tile :listing="$item" :saved="in_array($item->id, $savedIds)"/>@endforeach</div>
    </div>
    @endif

    <div class="wrap wrap--wide feed__block">
        <header class="band__head"><h2 class="display">{{ __('home.feed.latest') }}</h2><a class="link-arrow" href="{{ route('listings.index') }}">{{ __('home.belt.all') }}<x-glyph name="arrow-right"/></a></header>
        @if($latest->isEmpty())
            <div class="empty"><x-art name="tag" palette="sun"/><h2 class="display">{{ __('listings.empty_title') }}</h2></div>
        @else
            <div class="mosaic">@foreach($latest as $item)<x-tile :listing="$item" :saved="in_array($item->id, $savedIds)"/>@endforeach</div>
        @endif
    </div>
</section>
@endsection
