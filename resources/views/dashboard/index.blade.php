@extends('layouts.app')

@section('title', __('seller.dashboard'))
@section('noindex', '1')

@php
    $labels = [now()->subDays(13)->isoFormat('D MMM'), now()->isoFormat('D MMM')];
@endphp

@section('content')
<section class="dash">
    <header class="dash__head">
        <div>
            <p class="kicker kicker--ink">{{ __('seller.hello', ['name' => auth()->user()->firstName()]) }}</p>
            <h1 class="display">{{ __('seller.dashboard') }}</h1>
        </div>
        <a class="btn btn--primary btn--lg" href="{{ route('seller.listings.create') }}"><x-glyph name="plus"/>{{ __('seller.new_listing') }}</a>
    </header>

    <div class="dash__top">
        <div class="dash__hero">
            <p class="dash__label">{{ __('seller.views_14d') }}</p>
            <p class="dash__big">{{ number_format($totals['views_14d'], 0, ',', ' ') }}</p>
            <x-sparkline :values="$series" :height="150"/>
            <p class="dash__axis"><span>{{ $labels[0] }}</span><span>{{ $labels[1] }}</span></p>
        </div>
        <dl class="dash__nums">
            <div><dt><x-glyph name="eye"/>{{ __('seller.total_views') }}</dt><dd>{{ number_format($totals['views'], 0, ',', ' ') }}</dd></div>
            <div><dt><x-glyph name="phone"/>{{ __('seller.contacts') }}</dt><dd>{{ number_format($totals['contacts'], 0, ',', ' ') }}</dd></div>
            <div><dt><x-glyph name="heart"/>{{ __('seller.saves') }}</dt><dd>{{ number_format($totals['saves'], 0, ',', ' ') }}</dd></div>
            <div><dt><x-glyph name="tag"/>{{ __('seller.live_listings') }}</dt><dd>{{ $totals['live'] }}</dd></div>
        </dl>
    </div>

    <div class="dash__list">
        <h2 class="display dash__sub">{{ __('seller.my_listings') }}</h2>

        @forelse($listings as $listing)
            @php $week = $weekViews[$listing->id] ?? 0; @endphp
            <article class="row row--{{ $listing->status }}">
                <a class="row__thumb" href="{{ $listing->url() }}">
                    @if($listing->thumbUrl())<img src="{{ $listing->thumbUrl() }}" alt="" loading="lazy" width="96" height="96">@else<x-glyph name="image"/>@endif
                </a>
                <div class="row__main">
                    <h3><a href="{{ $listing->url() }}">{{ $listing->title }}</a></h3>
                    <p class="row__meta">
                        <span class="state state--{{ $listing->status }}">{{ __('seller.status.'.$listing->status) }}</span>
                        <span>{{ (float) $listing->price === 0.0 ? __('listings.free') : money($listing->price) }}</span>
                        <span>{{ $listing->city?->name }}</span>
                        @if($listing->status === 'active' && $listing->expires_at)<span>{{ __('seller.expires_in', ['days' => $listing->daysLeft()]) }}</span>@endif
                    </p>
                    @if($listing->status === 'rejected' && $listing->rejection_reason)<p class="row__reason"><x-glyph name="alert"/>{{ $listing->rejection_reason }}</p>@endif
                </div>
                <dl class="row__stats">
                    <div><dt class="sr">{{ __('listings.views') }}</dt><dd><x-glyph name="eye"/>{{ number_format($listing->view_count, 0, ',', ' ') }}<small>+{{ $week }} / 7</small></dd></div>
                    <div><dt class="sr">{{ __('seller.contacts') }}</dt><dd><x-glyph name="phone"/>{{ $listing->contact_count }}</dd></div>
                    <div><dt class="sr">{{ __('seller.saves') }}</dt><dd><x-glyph name="heart"/>{{ $listing->save_count }}</dd></div>
                </dl>
                <div class="row__actions">
                    @if(in_array($listing->status, ['active', 'expired']))
                        <form method="post" action="{{ route('seller.listings.renew', $listing) }}">@csrf<button type="submit" title="{{ __('seller.renew') }}" aria-label="{{ __('seller.renew') }}"><x-glyph name="refresh"/></button></form>
                    @endif
                    @if($listing->status === 'active')
                        <form method="post" action="{{ route('seller.listings.sold', $listing) }}" data-confirm="{{ __('seller.confirm_sold') }}">@csrf<button type="submit" title="{{ __('seller.mark_sold') }}" aria-label="{{ __('seller.mark_sold') }}"><x-glyph name="check"/></button></form>
                    @endif
                    @unless(in_array($listing->status, ['sold', 'removed']))
                        <a href="{{ route('seller.listings.edit', $listing) }}" title="{{ __('listings.edit') }}" aria-label="{{ __('listings.edit') }}"><x-glyph name="edit"/></a>
                    @endunless
                    <form method="post" action="{{ route('seller.listings.destroy', $listing) }}" data-confirm="{{ __('seller.confirm_delete') }}">@csrf @method('DELETE')<button type="submit" class="is-danger" title="{{ __('seller.delete') }}" aria-label="{{ __('seller.delete') }}"><x-glyph name="trash"/></button></form>
                </div>
            </article>
        @empty
            <div class="empty">
                <x-art name="camera" palette="sea"/>
                <h2 class="display">{{ __('seller.empty_title') }}</h2>
                <p>{{ __('seller.empty_text') }}</p>
                <a class="btn btn--primary btn--lg" href="{{ route('seller.listings.create') }}"><x-glyph name="plus"/>{{ __('seller.new_listing') }}</a>
            </div>
        @endforelse
    </div>
</section>
@endsection
