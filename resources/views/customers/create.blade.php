@extends('layouts.app')
@section('title', __('Create Customer'))
@section('header', __('Create Customer'))

@section('content')
    @include('customers.form')
@endsection
