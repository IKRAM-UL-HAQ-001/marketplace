@extends('layouts.app')

@php
    $editing = $listing->exists;
    $max = config('marketplace.max_images');
@endphp

@section('title', $editing ? __('seller.edit_title') : __('seller.new_title'))
@section('noindex', '1')

@section('content')
<form class="sellform" method="post" enctype="multipart/form-data" novalidate
      action="{{ $editing ? route('seller.listings.update', $listing) : route('seller.listings.store') }}" data-listing-form>
    @csrf
    @if($editing) @method('PUT') @endif

    <header class="sellform__head">
        <x-back :fallback="route('dashboard')" class="sellform__back"/>
        <h1 class="display">{{ $editing ? __('seller.edit_title') : __('seller.new_title') }}</h1>
        <p>{{ __('seller.form_sub') }}</p>
    </header>

    @if($errors->any())
        <div class="notice notice--error" role="alert"><x-glyph name="alert"/>{{ __('seller.fix_errors') }}</div>
    @endif

    <div class="sellform__grid">
        {{-- 1. Photos ---------------------------------------------------- --}}
        <section class="sellform__photos">
            <h2><span class="step">1</span>{{ __('seller.photos') }}</h2>

            @if($editing && $listing->images->isNotEmpty())
                <ul class="existing" data-existing>
                    @foreach($listing->images as $img)
                        <li>
                            <img src="{{ $img->thumbUrl() }}" alt="">
                            <label class="existing__cover"><input type="radio" name="cover_id" value="{{ $img->id }}" @checked($loop->first)><span>{{ __('seller.cover') }}</span></label>
                            <label class="existing__remove"><input type="checkbox" name="remove_images[]" value="{{ $img->id }}"><span><x-glyph name="trash"/>{{ __('seller.remove') }}</span></label>
                        </li>
                    @endforeach
                </ul>
            @endif

            <label class="drop" data-drop>
                <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-uploader data-max="{{ $max }}" data-existing-count="{{ $editing ? $listing->images->count() : 0 }}">
                <span class="drop__art"><x-glyph name="camera"/></span>
                <strong>{{ __('seller.drop_title') }}</strong>
                <small>{{ __('seller.drop_hint', ['max' => $max]) }}</small>
            </label>
            <ul class="previews" data-previews></ul>
            @error('images')<p class="field__error" role="alert">{{ $message }}</p>@enderror
            @foreach($errors->get('images.*') as $messages)<p class="field__error" role="alert">{{ $messages[0] }}</p>@endforeach
        </section>

        {{-- 2-4. Details ------------------------------------------------- --}}
        <div class="sellform__fields">
            <section>
                <h2><span class="step">2</span>{{ __('seller.what') }}</h2>
                <x-field name="title" :label="__('seller.title')" :value="$listing->title" required maxlength="120" :placeholder="__('seller.title_ph')"/>
                <div class="split">
                    <x-select name="category_id" :label="__('seller.category')" required>
                        <option value="">—</option>
                        @foreach($categories as $c)<option value="{{ $c->id }}" @selected((int) old('category_id', $listing->category_id) === $c->id)>{{ $c->name }}</option>@endforeach
                    </x-select>
                    <x-select name="city_id" :label="__('site.city')" required>
                        <option value="">—</option>
                        @foreach($cities as $c)<option value="{{ $c->id }}" @selected((int) old('city_id', $listing->city_id) === $c->id)>{{ $c->name }}</option>@endforeach
                    </x-select>
                </div>
                <fieldset class="conditions">
                    <legend>{{ __('listings.condition') }}<abbr title="{{ __('site.required') }}">*</abbr></legend>
                    @foreach(config('marketplace.conditions') as $c)
                        <label><input type="radio" name="condition" value="{{ $c }}" @checked(old('condition', $listing->condition) === $c)><span>{{ __('listings.conditions.'.$c) }}</span></label>
                    @endforeach
                    @error('condition')<p class="field__error" role="alert">{{ $message }}</p>@enderror
                </fieldset>
                <x-textarea name="description" :label="__('seller.description')" :value="$listing->description" required rows="6" maxlength="4000" :hint="__('seller.description_hint')"/>
            </section>

            <section>
                <h2><span class="step">3</span>{{ __('seller.price') }}</h2>
                <div class="split split--price">
                    <x-field name="price" type="text" inputmode="decimal" :label="__('seller.price_label')" :value="$listing->exists ? rtrim(rtrim(number_format($listing->price, 2, '.', ''), '0'), '.') : null" required prefix="₼" placeholder="0" :hint="__('seller.price_hint')"/>
                    <label class="switch"><input type="checkbox" name="is_negotiable" value="1" @checked(old('is_negotiable', $listing->is_negotiable))><span class="switch__ui"></span><span>{{ __('listings.negotiable') }}</span></label>
                </div>
            </section>

            <section>
                <h2><span class="step">4</span>{{ __('seller.contact') }}</h2>
                <p class="muted">{{ __('seller.contact_note') }}</p>
                <div class="split">
                    <x-field name="contact_name" :label="__('seller.contact_name')" :value="$listing->contact_name" required autocomplete="name"/>
                    <x-field name="contact_phone" type="tel" :label="__('seller.phone')" :value="$listing->contact_phone ? \App\Support\PhoneNumber::format($listing->contact_phone) : null" required autocomplete="tel" inputmode="tel" placeholder="050 123 45 67"/>
                </div>
                <label class="switch"><input type="checkbox" name="has_whatsapp" value="1" @checked(old('has_whatsapp', $listing->has_whatsapp))><span class="switch__ui"></span><span>{{ __('seller.has_whatsapp') }}</span></label>
                <div class="split">
                    <x-field name="contact_email" type="email" :label="__('seller.email')" :value="$listing->contact_email" autocomplete="email"/>
                    <x-field name="district" :label="__('seller.district')" :value="$listing->district" maxlength="120" :placeholder="__('seller.district_ph')"/>
                </div>
                <x-field name="address" :label="__('seller.address')" :value="$listing->address" maxlength="255" :hint="__('seller.address_hint')" autocomplete="street-address"/>
            </section>

            <div class="sellform__submit">
                <button class="btn btn--primary btn--lg" type="submit">{{ $editing ? __('seller.save') : __('seller.publish') }}<x-glyph name="arrow-right"/></button>
                <a class="btn btn--ghost btn--lg" href="{{ route('dashboard') }}">{{ __('site.cancel') }}</a>
            </div>
        </div>
    </div>
</form>
@endsection
