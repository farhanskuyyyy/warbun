@extends('layouts.app')
@section('title', isset($category) ? __('Edit Category') : __('Create Category'))
@section('header', isset($category) ? __('Edit Category') : __('Create Category'))

@section('content')
    @include('master-data.form', [
        'resource' => 'categories',
        'record' => $category ?? null,
        'hasDescription' => true,
    ])
@endsection
