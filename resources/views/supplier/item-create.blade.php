@extends('layouts.app')
@section('title', 'New Item')
@section('supplier', 'active')
@section('content')
    @include('supplier.partials.item-form')
@endsection
