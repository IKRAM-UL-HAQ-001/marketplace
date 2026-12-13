@extends('layouts.app')
@section('title', __('errors.404.title'))
@section('noindex', '1')
@section('content')
@include('errors._body', ['code' => 404])
@endsection
