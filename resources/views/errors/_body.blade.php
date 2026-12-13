<section class="oops">
    <div class="oops__code" aria-hidden="true">{{ $code }}</div>
    <x-art name="{{ $code === 404 ? 'tag' : 'plug' }}" palette="{{ $code === 404 ? 'sun' : 'sea' }}" class="oops__art"/>
    <h1 class="display">{{ __('errors.'.$code.'.title') }}</h1>
    <p>{{ __('errors.'.$code.'.text') }}</p>
    <div class="oops__actions">
        <a class="btn btn--primary btn--lg" href="{{ route('home') }}">{{ __('errors.home') }}<x-glyph name="arrow-right"/></a>
        <a class="btn btn--ghost btn--lg" href="{{ route('listings.index') }}">{{ __('site.nav.browse') }}</a>
    </div>
</section>
