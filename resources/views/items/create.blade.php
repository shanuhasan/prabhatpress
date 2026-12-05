@extends('layouts.app')
@section('title', 'New Item')
@section('items', 'active')
@section('content')
    @include('items.partials.form')
@endsection
