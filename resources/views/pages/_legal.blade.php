<article class="doc doc--legal">
    <header class="doc__hero doc__hero--ink">
        <div class="doc__lattice" aria-hidden="true"></div>
        <div class="wrap">
            <h1 class="display">{{ $doc['title'] }}</h1>
            <p class="doc__meta">{{ __('legal.updated') }}: {{ __('legal.updated_date') }} · {{ config('brand.legal_name') }}</p>
        </div>
    </header>

    <div class="wrap legal">
        <nav class="legal__toc" aria-label="{{ __('legal.contents') }}">
            <p>{{ __('legal.contents') }}</p>
            <ol>@foreach($doc['sections'] as $i => $section)<li><a href="#s{{ $i + 1 }}">{{ t_str($section['h']) }}</a></li>@endforeach</ol>
            <div class="legal__switch">
                @foreach(['privacy', 'terms', 'cookies', 'compliance'] as $other)
                    @if($other !== $current)<a href="{{ route('pages.'.$other) }}">{{ __('site.nav.'.$other) }}<x-glyph name="arrow-right"/></a>@endif
                @endforeach
            </div>
        </nav>

        <div class="legal__body">
            <p class="legal__intro">{{ t_str($doc['intro']) }}</p>
            @foreach($doc['sections'] as $i => $section)
                <section id="s{{ $i + 1 }}">
                    <h2><span>{{ $i + 1 }}</span>{{ t_str($section['h']) }}</h2>
                    @foreach($section['p'] ?? [] as $paragraph)<p>{!! nl2br(e(t_str(str_replace(
                        [':legal_name', ':legal_address', ':email'],
                        [config('brand.legal_name'), config('brand.legal_address'), config('brand.support_email')],
                        $paragraph,
                    )))) !!}</p>@endforeach
                    @if(! empty($section['li']))<ul>@foreach($section['li'] as $item)<li>{{ t_str($item) }}</li>@endforeach</ul>@endif
                </section>
            @endforeach
            <p class="legal__contact">{{ __('legal.questions') }} <a href="mailto:{{ config('brand.support_email') }}">{{ config('brand.support_email') }}</a> · <a href="{{ route('contact') }}">{{ __('site.nav.contact') }}</a></p>
        </div>
    </div>
</article>
