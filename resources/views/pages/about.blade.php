@extends('layouts.app')
@section('title', t('pages.about.title'))
@section('description', t('pages.about.meta'))
@section('content')
<article class="doc doc--about">
    <header class="doc__hero">
        <div class="doc__lattice" aria-hidden="true"></div>
        <div class="wrap">
            <p class="kicker"><x-glyph name="flame"/>{{ __('pages.about.kicker') }}</p>
            <h1 class="display">{{ t('pages.about.title') }}</h1>
            <p class="doc__lead">{{ t('pages.about.lead') }}</p>
        </div>
    </header>

    <section class="wrap about__why">
        <h2 class="display">{{ t('pages.about.why_title') }}</h2>
        <div class="about__why-grid">
            @foreach(__('pages.about.why') as $i => $item)
                <div><x-art :name="['sofa','phone','car','book'][$i % 4]" :palette="['nar','sea','sun','leaf'][$i % 4]"/><h3>{{ $item[0] }}</h3><p>{{ $item[1] }}</p></div>
            @endforeach
        </div>
    </section>

    <section class="wrap about__principles">
        <h2 class="display">{{ __('pages.about.principles_title') }}</h2>
        <ol>
            @foreach(__('pages.about.principles') as $i => $p)
                <li><span>{{ sprintf('%02d', $i + 1) }}</span><div><h3>{{ $p[0] }}</h3><p>{{ t_str($p[1]) }}</p></div></li>
            @endforeach
        </ol>
    </section>

    <section class="finale finale--short">
        <x-star class="finale__star"/>
        <div class="wrap finale__wrap">
            <h2 class="display">{{ __('pages.about.cta') }}</h2>
            <div class="finale__actions">
                <a class="btn btn--sun btn--lg" href="{{ route('register', ['as' => 'seller']) }}">{{ __('home.finale.sell') }}<x-glyph name="arrow-right"/></a>
                <a class="btn btn--ghost-light btn--lg" href="{{ route('contact') }}">{{ __('site.nav.contact') }}</a>
            </div>
        </div>
    </section>
</article>
@endsection
