@extends('layouts.app')
@section('title', __('Categories'))
@section('header', __('Product Categories'))

@section('content')
    @include('master-data.list', [
        'records' => $categories,
        'resource' => 'categories',
        'label' => __('Product Categories'),
        'createLabel' => __('Add Category'),
        'empty' => __('No categories found'),
        'columns' => ['slug' => 'Slug', 'products_count' => 'Products'],
    ])
@endsection
