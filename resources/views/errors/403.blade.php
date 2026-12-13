@extends('layouts.app')
@section('title', __('errors.403.title'))
@section('noindex', '1')
@section('content')
@include('errors._body', ['code' => 403])
@endsection
