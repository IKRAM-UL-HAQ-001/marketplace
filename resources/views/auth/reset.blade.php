@extends('layouts.app')
@section('title', __('auth.reset_title'))
@section('noindex', '1')
@section('content')
<x-auth-shell :title="__('auth.reset_title')" art="lamp" palette="leaf">
    <form method="post" action="{{ route('password.update') }}" class="form" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" type="email" :label="__('auth.email')" :value="$email" required autocomplete="email"/>
        <x-field name="password" type="password" :label="__('auth.new_password')" required autocomplete="new-password" :hint="__('auth.password_hint')"/>
        <x-field name="password_confirmation" type="password" :label="__('auth.password_confirm')" required autocomplete="new-password"/>
        <button class="btn btn--primary btn--lg btn--block" type="submit">{{ __('auth.reset_cta') }}<x-glyph name="arrow-right"/></button>
    </form>
</x-auth-shell>
@endsection
