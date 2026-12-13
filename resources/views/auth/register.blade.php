@extends('layouts.app')
@section('title', __('auth.register_title'))
@section('noindex', '1')
@section('content')
@php $selected = old('role', $role); @endphp
<x-auth-shell :title="__('auth.register_title')" :sub="__('auth.register_sub')" art="teddy" palette="nar">
    <form method="post" action="{{ route('register.store') }}" class="form" novalidate data-register>
        @csrf
        <fieldset class="roles">
            <legend class="sr">{{ __('auth.role') }}</legend>
            <label><input type="radio" name="role" value="buyer" @checked($selected === 'buyer')><span><x-glyph name="search"/><strong>{{ __('auth.role_buyer') }}</strong><small>{{ __('auth.role_buyer_sub') }}</small></span></label>
            <label><input type="radio" name="role" value="seller" @checked($selected === 'seller')><span><x-glyph name="tag"/><strong>{{ __('auth.role_seller') }}</strong><small>{{ __('auth.role_seller_sub') }}</small></span></label>
        </fieldset>

        <x-field name="name" :label="__('auth.name')" required autocomplete="name"/>
        <x-field name="email" type="email" :label="__('auth.email')" required autocomplete="email"/>
        <x-field name="phone" type="tel" :label="__('auth.phone')" autocomplete="tel" inputmode="tel" placeholder="050 123 45 67" :hint="__('auth.phone_hint')" data-phone/>
        <x-select name="city_id" :label="__('site.city')">
            <option value="">—</option>
            @foreach($cities as $c)<option value="{{ $c->id }}" @selected((int) old('city_id') === $c->id)>{{ $c->name }}</option>@endforeach
        </x-select>
        <x-field name="password" type="password" :label="__('auth.password')" required autocomplete="new-password" :hint="__('auth.password_hint')"/>
        <x-field name="password_confirmation" type="password" :label="__('auth.password_confirm')" required autocomplete="new-password"/>

        <label class="check check--terms @error('terms') has-error @enderror"><input type="checkbox" name="terms" value="1" @checked(old('terms'))><span>{!! __('auth.terms', ['terms' => '<a href="'.route('pages.terms').'" target="_blank">'.e(__('site.nav.terms')).'</a>', 'privacy' => '<a href="'.route('pages.privacy').'" target="_blank">'.e(__('site.nav.privacy')).'</a>']) !!}</span></label>
        @error('terms')<p class="field__error" role="alert">{{ $message }}</p>@enderror

        <button class="btn btn--primary btn--lg btn--block" type="submit">{{ __('site.nav.register') }}<x-glyph name="arrow-right"/></button>
    </form>
    <p class="auth__alt">{{ __('auth.have_account') }} <a href="{{ route('login') }}">{{ __('site.nav.login') }}</a></p>
</x-auth-shell>
@endsection
