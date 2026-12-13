@extends('layouts.app')
@php $doc = __('legal.privacy'); @endphp
@section('title', $doc['title'])
@section('description', \App\Support\Text::excerpt(t_str($doc['intro']), 155))
@section('content')
@include('pages._legal', ['doc' => $doc, 'current' => 'privacy'])
@endsection
