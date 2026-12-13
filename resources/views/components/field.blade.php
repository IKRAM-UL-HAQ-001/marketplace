@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'prefix' => null])
<div {{ $attributes->only('class')->class(['field', 'has-error' => $errors->has($name)]) }}>
    <label for="f-{{ $name }}">{{ $label }}@if($required)<abbr title="{{ __('site.required') }}">*</abbr>@endif</label>
    <div class="field__control">
        @if($prefix)<span class="field__prefix">{{ $prefix }}</span>@endif
        <input id="f-{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}"
               @if($required) required @endif
               @if($errors->has($name)) aria-invalid="true" aria-describedby="e-{{ $name }}" @endif
               {{ $attributes->except('class') }}>
        @if($type === 'password')
            <button type="button" class="field__toggle" data-toggle-password aria-label="{{ __('site.show_password') }}"><x-glyph name="eye"/></button>
        @endif
    </div>
    @if($hint)<small class="field__hint">{{ $hint }}</small>@endif
    @error($name)<p class="field__error" id="e-{{ $name }}" role="alert">{{ $message }}</p>@enderror
</div>
