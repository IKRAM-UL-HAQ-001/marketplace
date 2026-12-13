@extends('layouts.app')
@section('title', __('auth.forgot_title'))
@section('noindex', '1')
@section('content')
<x-auth-shell :title="__('auth.forgot_title')" :sub="__('auth.forgot_sub')" art="lamp" palette="leaf">
    @if(session('status'))<p class="notice"><x-glyph name="check"/>{{ __('flash.'.session('status')) }}</p>@endif
    <form method="post" action="{{ route('password.email') }}" class="form" novalidate>
        @csrf
        <x-field name="email" type="email" :label="__('auth.email')" required autocomplete="email" autofocus/>
        <button class="btn btn--primary btn--lg btn--block" type="submit">{{ __('auth.send_link') }}<x-glyph name="arrow-right"/></button>
    </form>
    <p class="auth__alt"><a href="{{ route('login') }}">{{ __('auth.back_login') }}</a></p>
</x-auth-shell>
@endsection
