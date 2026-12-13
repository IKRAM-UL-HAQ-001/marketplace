@props(['fallback'])
{{-- In-app back button. JS sends the visitor one step back in history (keeping filters and scroll
     position) when they came from this site; without JS, or after a direct visit, it links to $fallback. --}}
<a {{ $attributes->class('back') }} href="{{ $fallback }}" data-back><x-glyph name="arrow-left"/><span>{{ __('site.back') }}</span></a>
