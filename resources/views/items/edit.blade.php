@extends('layouts.app')
@section('title', 'Edit Item')
@section('items', 'active')
@section('content')
    <section class="content-header">
        <div class="container-fluid my-2">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Edit Item</h1>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="{{ route('items.index') }}" class="btn btn-default">Back</a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @include('message')
            <div class="alert alert-info">
                Renaming an item only changes the master list. Orders already saved keep the name they were saved with.
            </div>
            <form action="{{ route('items.update', $item->id) }}" method="post">
                @csrf
                @include('items.partials.form')
                <div class="pb-5 pt-1">
                    <button type="submit" class="btn btn-success">Update</button>
                    <a href="{{ route('items.index') }}" class="btn btn-outline-dark ml-2">Cancel</a>
                </div>
            </form>
        </div>
    </section>
@endsection
