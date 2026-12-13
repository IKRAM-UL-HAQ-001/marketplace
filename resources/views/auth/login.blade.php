@extends('layouts.app')
@section('title', __('auth.login_title'))
@section('noindex', '1')
@section('content')
<x-auth-shell :title="__('auth.login_title')" :sub="__('auth.login_sub')" art="phone" palette="sea">
    @if(session('status'))<p class="notice"><x-glyph name="check"/>{{ __('flash.'.session('status')) }}</p>@endif
    <form method="post" action="{{ route('login.store') }}" class="form" novalidate>
        @csrf
        <x-field name="login" :label="__('auth.login_label')" required autocomplete="username" autofocus/>
        <x-field name="password" type="password" :label="__('auth.password')" required autocomplete="current-password"/>
        <div class="form__row">
            <label class="check"><input type="checkbox" name="remember" value="1"><span>{{ __('auth.remember') }}</span></label>
            <a href="{{ route('password.request') }}">{{ __('auth.forgot') }}</a>
        </div>
        <button class="btn btn--primary btn--lg btn--block" type="submit">{{ __('site.nav.login') }}<x-glyph name="arrow-right"/></button>
    </form>
    <p class="auth__alt">{{ __('auth.no_account') }} <a href="{{ route('register') }}">{{ __('site.nav.register') }}</a></p>
</x-auth-shell>
@endsection
