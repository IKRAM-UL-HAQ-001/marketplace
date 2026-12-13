@extends('layouts.app')
@section('title', __('account.saved_title'))
@section('noindex', '1')
@section('content')
<section class="browse">
    <header class="browse__head"><div class="wrap"><h1 class="display browse__title">{{ __('account.saved_title') }}</h1></div></header>
    <div class="wrap wrap--wide">
        @if($listings->isEmpty())
            <div class="empty">
                <x-art name="teddy" palette="nar"/>
                <h2 class="display">{{ __('account.saved_empty') }}</h2>
                <p>{{ __('account.saved_empty_text') }}</p>
                <a class="btn btn--primary" href="{{ route('listings.index') }}">{{ __('site.nav.browse') }}</a>
            </div>
        @else
            <div class="mosaic">@foreach($listings as $listing)<x-tile :listing="$listing" :saved="true"/>@endforeach</div>
        @endif
    </div>
</section>
@endsection
