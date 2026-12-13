@extends('layouts.app')
@section('title', __('errors.429.title'))
@section('noindex', '1')
@section('content')
@include('errors._body', ['code' => 429])
@endsection
