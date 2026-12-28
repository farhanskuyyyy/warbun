@extends('layouts.app')
@section('title', __('Product Types'))
@section('header', __('Product Types'))

@section('content')
    @include('master-data.list', [
        'records' => $productTypes,
        'resource' => 'product-types',
        'label' => __('Product Types'),
        'createLabel' => __('Add Product Type'),
        'empty' => __('No product types found'),
        'columns' => ['slug' => 'Slug'],
    ])
@endsection
