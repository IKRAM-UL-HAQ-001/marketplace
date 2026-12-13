@php
    $locale = app()->getLocale();
    // Inline @section values arrive HTML-escaped; decode once so {{ }} escapes exactly once.
    $pageTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES);
    $fullTitle = $pageTitle !== '' ? $pageTitle.' — '.brand() : brand().' — '.__('site.tagline');
    $description = html_entity_decode(trim($__env->yieldContent('description')), ENT_QUOTES) ?: t('site.meta_description');
    $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
    $ogImage = trim($__env->yieldContent('og_image')) ?: url('/images/og.png');
    // Same page in another language: swap the /az or /en segment of the canonical URL.
    $altUrl = fn (string $l) => preg_replace('#/(az|en)(?=/|$)#', '/'.$l, $canonical, 1);
    $isLanding = request()->routeIs('home') && ! auth()->check();
    $consentAnswered = \App\Support\Consent::answered(request());
@endphp
<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical }}">
    @hasSection('noindex')<meta name="robots" content="noindex, nofollow">@endif
    @foreach(config('marketplace.locales') as $alt)
        <link rel="alternate" hreflang="{{ $alt }}" href="{{ $altUrl($alt) }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $altUrl(config('marketplace.default_locale')) }}">

    <meta property="og:site_name" content="{{ brand() }}">
    <meta property="og:type" content="{{ trim($__env->yieldContent('og_type')) ?: 'website' }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:locale" content="{{ $locale === 'az' ? 'az_AZ' : 'en_US' }}">
    <meta name="twitter:card" content="summary_large_image">

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ config('brand.theme_color') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ brand() }}">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="@yield('body_class') {{ $isLanding ? 'is-landing' : '' }}">
<a class="skip" href="#main">{{ __('site.skip') }}</a>

<header class="top" data-top>
    <div class="top__bar">
        <a class="top__brand" href="{{ route('home') }}" aria-label="{{ brand() }}"><x-logo/></a>

        @unless(request()->routeIs('home') && ! auth()->check())
            <form class="top__search" action="{{ route('listings.index') }}" role="search">
                <x-glyph name="search"/>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('site.search_placeholder') }}" aria-label="{{ __('site.search') }}" maxlength="120" autocomplete="off">
            </form>
        @endunless

        <nav class="top__nav" aria-label="{{ __('site.nav.main') }}">
            <a href="{{ route('listings.index') }}" @class(['is-active' => request()->routeIs('listings.*', 'categories.*')])>{{ __('site.nav.browse') }}</a>
            <a href="{{ route('pages.about') }}" @class(['is-active' => request()->routeIs('pages.about')])>{{ __('site.nav.about') }}</a>
            <a href="{{ route('pages.safety') }}" @class(['is-active' => request()->routeIs('pages.safety')])>{{ __('site.nav.safety') }}</a>
        </nav>

        <div class="top__end">
            <div class="lang" role="group" aria-label="{{ __('site.language') }}">
                @foreach(config('marketplace.locales') as $l)
                    <a href="{{ locale_url($l) }}" hreflang="{{ $l }}" lang="{{ $l }}" @class(['is-on' => $l === $locale]) @if($l === $locale) aria-current="true" @endif>{{ strtoupper($l) }}</a>
                @endforeach
            </div>

            @auth
                <a class="btn btn--sell btn--sm" href="{{ auth()->user()->isSeller() ? route('seller.listings.create') : route('account.edit') }}"><x-glyph name="plus"/><span>{{ __('site.nav.sell') }}</span></a>
                <details class="usermenu">
                    <summary aria-label="{{ __('site.nav.account') }}"><span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span></summary>
                    <div class="usermenu__panel">
                        <p class="usermenu__name">{{ auth()->user()->name }}</p>
                        @if(auth()->user()->isSeller())<a href="{{ route('dashboard') }}"><x-glyph name="chart"/>{{ __('site.nav.dashboard') }}</a>@endif
                        <a href="{{ route('saved') }}"><x-glyph name="heart"/>{{ __('site.nav.saved') }}</a>
                        <a href="{{ route('account.edit') }}"><x-glyph name="user"/>{{ __('site.nav.account') }}</a>
                        @if(auth()->user()->is_admin)<a href="/admin"><x-glyph name="shield"/>{{ __('site.nav.admin') }}</a>@endif
                        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit"><x-glyph name="logout"/>{{ __('site.nav.logout') }}</button></form>
                    </div>
                </details>
            @else
                <a class="top__link" href="{{ route('login') }}">{{ __('site.nav.login') }}</a>
                <a class="btn btn--sell btn--sm" href="{{ route('register', ['as' => 'seller']) }}"><x-glyph name="plus"/><span>{{ __('site.nav.sell') }}</span></a>
            @endauth
        </div>
    </div>
</header>

@if(session('status') || session('notice'))
    <div class="toast" role="status" data-toast>
        <x-glyph name="{{ session('notice') ? 'alert' : 'check' }}"/>
        <span>{{ __('flash.'.(session('status') ?? session('notice'))) }}</span>
        <button type="button" aria-label="{{ __('site.close') }}" data-toast-close><x-glyph name="x"/></button>
    </div>
@endif

<main id="main">
    @yield('content')
</main>

<footer class="foot">
    <div class="foot__pattern" aria-hidden="true"></div>
    <div class="foot__grid">
        <div class="foot__about">
            <x-logo class="foot__logo"/>
            <p>{{ t('site.footer.blurb') }}</p>
            <div class="lang lang--foot" role="group" aria-label="{{ __('site.language') }}">
                @foreach(config('marketplace.locales') as $l)
                    <a href="{{ locale_url($l) }}" hreflang="{{ $l }}" lang="{{ $l }}" @class(['is-on' => $l === $locale])>{{ config('marketplace.locale_names')[$l] }}</a>
                @endforeach
            </div>
            <button type="button" class="btn btn--light btn--sm" data-install hidden><x-glyph name="download"/>{{ __('site.install') }}</button>
        </div>
        <nav aria-label="{{ __('site.footer.explore') }}">
            <h2>{{ __('site.footer.explore') }}</h2>
            <a href="{{ route('listings.index') }}">{{ __('site.nav.browse') }}</a>
            <a href="{{ route('register', ['as' => 'seller']) }}">{{ __('site.nav.sell') }}</a>
            <a href="{{ route('pages.safety') }}">{{ __('site.nav.safety') }}</a>
            <a href="{{ route('pages.about') }}">{{ __('site.nav.about') }}</a>
        </nav>
        <nav aria-label="{{ __('site.footer.help') }}">
            <h2>{{ __('site.footer.help') }}</h2>
            <a href="{{ route('contact') }}">{{ __('site.nav.contact') }}</a>
            <a href="{{ route('complaint') }}">{{ __('site.nav.complaint') }}</a>
            <a href="mailto:{{ config('brand.support_email') }}">{{ config('brand.support_email') }}</a>
        </nav>
        <nav aria-label="{{ __('site.footer.legal') }}">
            <h2>{{ __('site.footer.legal') }}</h2>
            <a href="{{ route('pages.privacy') }}">{{ __('site.nav.privacy') }}</a>
            <a href="{{ route('pages.terms') }}">{{ __('site.nav.terms') }}</a>
            <a href="{{ route('pages.cookies') }}">{{ __('site.nav.cookies') }}</a>
            <a href="{{ route('pages.compliance') }}">{{ __('site.nav.compliance') }}</a>
        </nav>
    </div>
    <p class="foot__legal">© {{ date('Y') }} {{ config('brand.legal_name') }} · {{ __('site.footer.currency') }}</p>
    <div class="foot__word" aria-hidden="true">{{ brand() }}</div>
</footer>

<nav class="dock" aria-label="{{ __('site.nav.main') }}">
    <a href="{{ route('home') }}" @class(['is-active' => request()->routeIs('home')])><x-glyph name="home"/><span>{{ __('site.nav.home') }}</span></a>
    <a href="{{ route('listings.index') }}" @class(['is-active' => request()->routeIs('listings.*', 'categories.*')])><x-glyph name="search"/><span>{{ __('site.nav.browse') }}</span></a>
    <a class="dock__sell" href="{{ auth()->check() && auth()->user()->isSeller() ? route('seller.listings.create') : route('register', ['as' => 'seller']) }}" aria-label="{{ __('site.nav.sell') }}"><x-glyph name="plus"/></a>
    <a href="{{ auth()->check() ? route('saved') : route('login') }}" @class(['is-active' => request()->routeIs('saved')])><x-glyph name="heart"/><span>{{ __('site.nav.saved') }}</span></a>
    <a href="{{ auth()->check() ? (auth()->user()->isSeller() ? route('dashboard') : route('account.edit')) : route('login') }}" @class(['is-active' => request()->routeIs('dashboard', 'account.*', 'login')])><x-glyph name="user"/><span>{{ auth()->check() ? __('site.nav.me') : __('site.nav.login') }}</span></a>
</nav>

@unless($consentAnswered)
    <form class="consent" method="post" action="{{ route('consent') }}" aria-label="{{ __('site.cookies.title') }}">
        @csrf
        <p><strong>{{ __('site.cookies.title') }}</strong> {{ __('site.cookies.text') }} <a href="{{ route('pages.cookies') }}">{{ __('site.cookies.more') }}</a></p>
        <div class="consent__actions">
            <button class="btn btn--ghost btn--sm" name="choice" value="essential">{{ __('site.cookies.essential') }}</button>
            <button class="btn btn--primary btn--sm" name="choice" value="all">{{ __('site.cookies.accept') }}</button>
        </div>
    </form>
@endunless

<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        ['@type' => 'Organization', 'name' => brand(), 'legalName' => config('brand.legal_name'), 'url' => url('/'), 'email' => config('brand.support_email'), 'logo' => url('/icons/icon-512.png')],
        ['@type' => 'WebSite', 'name' => brand(), 'url' => url('/'.$locale), 'inLanguage' => $locale,
            'potentialAction' => ['@type' => 'SearchAction', 'target' => url('/'.$locale.'/listings').'?q={search_term_string}', 'query-input' => 'required name=search_term_string']],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
</body>
</html>
