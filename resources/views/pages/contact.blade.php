@extends('layouts.app')

@php $isComplaint = $type === 'complaint'; @endphp
@section('title', $isComplaint ? __('contact.complaint_title') : __('contact.title'))
@section('description', $isComplaint ? __('contact.complaint_sub') : __('contact.sub'))

@section('content')
<section class="contact-page">
    <div class="contact-page__side">
        <div class="contact-page__lattice" aria-hidden="true"></div>
        <x-art :name="$isComplaint ? 'tag' : 'phone'" :palette="$isComplaint ? 'sun' : 'sea'" class="contact-page__art"/>
        <h2 class="display">{{ __('contact.reach_us') }}</h2>
        <ul>
            <li><x-glyph name="mail"/><a href="mailto:{{ config('brand.support_email') }}">{{ config('brand.support_email') }}</a></li>
            @if(config('brand.phone'))<li><x-glyph name="phone"/><a href="tel:{{ config('brand.phone') }}">{{ config('brand.phone') }}</a></li>@endif
            <li><x-glyph name="pin"/>{{ config('brand.legal_address') }}</li>
            <li><x-glyph name="clock"/>{{ __('contact.reply_time') }}</li>
        </ul>
        <p class="contact-page__switch">
            @if($isComplaint)<a href="{{ route('contact') }}">{{ __('contact.just_question') }}<x-glyph name="arrow-right"/></a>
            @else<a href="{{ route('complaint') }}">{{ __('contact.want_complain') }}<x-glyph name="arrow-right"/></a>@endif
        </p>
    </div>

    <div class="contact-page__main">
        <div class="contact-page__box">
            <h1 class="display">{{ $isComplaint ? __('contact.complaint_title') : __('contact.title') }}</h1>
            <p class="muted">{{ $isComplaint ? __('contact.complaint_sub') : __('contact.sub') }}</p>

            @if(session('status') === 'message_sent')
                <p class="notice"><x-glyph name="check"/>{{ __('flash.message_sent') }}</p>
            @endif

            <form class="form" method="post" action="{{ route($type.'.store') }}" novalidate>
                @csrf
                <div class="hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                @if($isComplaint)
                    @if($listing)
                        <input type="hidden" name="listing" value="{{ $listing->id }}">
                        <p class="refbox"><x-glyph name="tag"/><span>{{ __('contact.about_listing') }}: <a href="{{ $listing->url() }}" target="_blank">{{ $listing->title }}</a></span></p>
                    @else
                        <x-field name="listing" type="number" min="1" :label="__('contact.listing_id')" :value="request('listing')" :hint="__('contact.listing_id_hint')"/>
                    @endif
                    <fieldset class="reasons">
                        <legend>{{ __('contact.reason') }}<abbr title="{{ __('site.required') }}">*</abbr></legend>
                        @foreach($reasons as $reason)
                            <label><input type="radio" name="subject" value="{{ $reason }}" @checked(old('subject') === $reason)><span>{{ __('contact.reasons.'.$reason) }}</span></label>
                        @endforeach
                        @error('subject')<p class="field__error" role="alert">{{ $message }}</p>@enderror
                    </fieldset>
                @else
                    <x-field name="subject" :label="__('contact.subject')" maxlength="160"/>
                @endif

                <div class="split">
                    <x-field name="name" :label="__('auth.name')" :value="auth()->user()?->name" required autocomplete="name"/>
                    <x-field name="email" type="email" :label="__('auth.email')" :value="auth()->user()?->email" required autocomplete="email"/>
                </div>
                <x-field name="phone" type="tel" :label="__('contact.phone_optional')" :value="auth()->user()?->phone" autocomplete="tel" inputmode="tel" placeholder="050 123 45 67"/>
                <x-textarea name="message" :label="__('contact.message')" required rows="6" maxlength="4000"/>
                <button class="btn btn--primary btn--lg" type="submit">{{ __('contact.send') }}<x-glyph name="arrow-right"/></button>
            </form>
        </div>
    </div>
</section>
@endsection
