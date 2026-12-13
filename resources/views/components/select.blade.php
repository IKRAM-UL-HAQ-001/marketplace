@props(['name', 'label', 'required' => false, 'hint' => null])
<div {{ $attributes->only('class')->class(['field', 'has-error' => $errors->has($name)]) }}>
    <label for="f-{{ $name }}">{{ $label }}@if($required)<abbr title="{{ __('site.required') }}">*</abbr>@endif</label>
    <div class="field__control field__control--select">
        <select id="f-{{ $name }}" name="{{ $name }}" @if($required) required @endif @if($errors->has($name)) aria-invalid="true" aria-describedby="e-{{ $name }}" @endif {{ $attributes->except('class') }}>{{ $slot }}</select>
        <x-glyph name="chev-down"/>
    </div>
    @if($hint)<small class="field__hint">{{ $hint }}</small>@endif
    @error($name)<p class="field__error" id="e-{{ $name }}" role="alert">{{ $message }}</p>@enderror
</div>
