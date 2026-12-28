@extends('layouts.app')
@section('title', __('Edit Customer'))
@section('header', __('Edit Customer'))

@section('content')
    @include('customers.form')
@endsection
