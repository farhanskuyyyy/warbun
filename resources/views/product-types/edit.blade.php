@extends('layouts.app')
@section('title', isset($productType) ? __('Edit Product Type') : __('Create Product Type'))
@section('header', isset($productType) ? __('Edit Product Type') : __('Create Product Type'))

@section('content')
    @include('master-data.form', [
        'resource' => 'product-types',
        'record' => $productType ?? null,
        'hasDescription' => true,
    ])
@endsection
