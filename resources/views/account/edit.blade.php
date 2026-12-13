@extends('layouts.app')
@section('title', __('account.title'))
@section('noindex', '1')
@section('content')
<section class="acct">
    <header class="acct__head">
        <span class="avatar avatar--xl">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
        <div>
            <h1 class="display">{{ $user->name }}</h1>
            <p class="muted">{{ $user->isSeller() ? __('account.role_seller') : __('account.role_buyer') }} · {{ __('listings.member_since', ['year' => $user->created_at->format('Y')]) }}</p>
        </div>
    </header>

    <div class="acct__grid">
        <form class="form" method="post" action="{{ route('account.update') }}" novalidate>
            @csrf @method('PUT')
            <h2>{{ __('account.profile') }}</h2>
            <x-field name="name" :label="__('auth.name')" :value="$user->name" required autocomplete="name"/>
            <x-field name="email" type="email" :label="__('auth.email')" :value="$user->email" required autocomplete="email"/>
            <x-field name="phone" type="tel" :label="__('auth.phone')" :value="$user->phone ? \App\Support\PhoneNumber::format($user->phone) : null" :required="$user->isSeller()" autocomplete="tel" inputmode="tel" placeholder="050 123 45 67"/>
            <div class="split">
                <x-select name="city_id" :label="__('site.city')">
                    <option value="">—</option>
                    @foreach($cities as $c)<option value="{{ $c->id }}" @selected((int) old('city_id', $user->city_id) === $c->id)>{{ $c->name }}</option>@endforeach
                </x-select>
                <x-field name="district" :label="__('seller.district')" :value="$user->district" maxlength="120"/>
            </div>
            <x-field name="address" :label="__('seller.address')" :value="$user->address" maxlength="255" autocomplete="street-address"/>
            <button class="btn btn--primary" type="submit">{{ __('seller.save') }}</button>
        </form>

        <div class="acct__side">
            @unless($user->isSeller())
                <section class="acct__sell">
                    <x-art name="tag" palette="sun"/>
                    <h2>{{ __('account.become_seller') }}</h2>
                    <p>{{ __('account.become_seller_text') }}</p>
                    <form method="post" action="{{ route('account.seller') }}">@csrf<button class="btn btn--primary" type="submit">{{ __('account.enable_selling') }}<x-glyph name="arrow-right"/></button></form>
                </section>
            @endunless

            <form class="form" method="post" action="{{ route('account.password') }}" novalidate>
                @csrf @method('PUT')
                <h2>{{ __('account.password') }}</h2>
                <x-field name="current_password" type="password" :label="__('account.current_password')" required autocomplete="current-password"/>
                <x-field name="password" type="password" :label="__('auth.new_password')" required autocomplete="new-password" :hint="__('auth.password_hint')"/>
                <x-field name="password_confirmation" type="password" :label="__('auth.password_confirm')" required autocomplete="new-password"/>
                <button class="btn btn--ghost" type="submit">{{ __('account.change_password') }}</button>
            </form>

            @unless($user->is_admin)
            <form class="form danger" method="post" action="{{ route('account.destroy') }}" data-confirm="{{ __('account.confirm_delete') }}" novalidate>
                @csrf @method('DELETE')
                <h2>{{ __('account.delete') }}</h2>
                <p class="muted">{{ __('account.delete_text') }}</p>
                <x-field name="password" type="password" :label="__('auth.password')" required autocomplete="current-password"/>
                <button class="btn btn--danger" type="submit"><x-glyph name="trash"/>{{ __('account.delete_cta') }}</button>
            </form>
            @endunless
        </div>
    </div>
</section>
@endsection
