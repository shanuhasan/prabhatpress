@extends('layouts.app')
@section('title', 'New Order')
@section('customers', 'active')
@section('content')
    @include('customer.partials.order-form')
@endsection
