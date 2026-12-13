@extends('layouts.app')
@section('title', __('pages.safety.title'))
@section('description', __('pages.safety.meta'))
@section('content')
<article class="doc doc--safety">
    <header class="doc__hero doc__hero--sea">
        <div class="doc__lattice" aria-hidden="true"></div>
        <div class="wrap">
            <p class="kicker"><x-glyph name="shield"/>{{ __('pages.safety.kicker') }}</p>
            <h1 class="display">{{ __('pages.safety.title') }}</h1>
            <p class="doc__lead">{{ __('pages.safety.lead') }}</p>
        </div>
    </header>

    <section class="wrap safety__cols">
        @foreach(['buyers' => 'search', 'sellers' => 'tag'] as $group => $icon)
            <div class="safety__col">
                <h2 class="display"><x-glyph :name="$icon"/>{{ __('pages.safety.'.$group.'_title') }}</h2>
                <ol>
                    @foreach(__('pages.safety.'.$group) as $i => $tip)
                        <li><span>{{ $i + 1 }}</span><div><strong>{{ $tip[0] }}</strong><p>{{ $tip[1] }}</p></div></li>
                    @endforeach
                </ol>
            </div>
        @endforeach
    </section>

    <section class="wrap safety__flags">
        <h2 class="display">{{ __('pages.safety.flags_title') }}</h2>
        <ul>
            @foreach(__('pages.safety.flags') as $flag)<li><x-glyph name="alert"/>{{ $flag }}</li>@endforeach
        </ul>
    </section>

    <section class="wrap safety__help">
        <div>
            <h2 class="display">{{ __('pages.safety.help_title') }}</h2>
            <p>{{ t_str(__('pages.safety.help_text')) }}</p>
        </div>
        <div class="safety__help-actions">
            <a class="btn btn--primary btn--lg" href="{{ route('complaint') }}"><x-glyph name="alert"/>{{ __('site.nav.complaint') }}</a>
            <p class="muted">{{ __('pages.safety.police') }}</p>
        </div>
    </section>
</article>
@endsection
