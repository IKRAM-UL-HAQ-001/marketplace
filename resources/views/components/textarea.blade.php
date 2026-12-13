@props(['name', 'label', 'value' => null, 'required' => false, 'hint' => null, 'rows' => 5])
<div {{ $attributes->only('class')->class(['field', 'has-error' => $errors->has($name)]) }}>
    <label for="f-{{ $name }}">{{ $label }}@if($required)<abbr title="{{ __('site.required') }}">*</abbr>@endif</label>
    <div class="field__control">
        <textarea id="f-{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" @if($required) required @endif @if($errors->has($name)) aria-invalid="true" aria-describedby="e-{{ $name }}" @endif {{ $attributes->except('class') }}>{{ old($name, $value) }}</textarea>
    </div>
    @if($hint)<small class="field__hint">{{ $hint }}</small>@endif
    @error($name)<p class="field__error" id="e-{{ $name }}" role="alert">{{ $message }}</p>@enderror
</div>
