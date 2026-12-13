@extends('layouts.app')
@section('title', __('errors.503.title'))
@section('noindex', '1')
@section('content')
@include('errors._body', ['code' => 503])
@endsection
