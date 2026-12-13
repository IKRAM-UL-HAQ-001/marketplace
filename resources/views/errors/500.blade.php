@extends('layouts.app')
@section('title', __('errors.500.title'))
@section('noindex', '1')
@section('content')
@include('errors._body', ['code' => 500])
@endsection
