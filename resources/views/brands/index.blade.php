@extends('layouts.app')
@section('title', __('Brands'))
@section('header', __('Brands'))

@section('content')
    @include('master-data.list', [
        'records' => $brands,
        'resource' => 'brands',
        'label' => __('Brands'),
        'createLabel' => __('Add Brand'),
        'empty' => __('No brands found'),
        'columns' => ['code' => 'Code'],
    ])
@endsection
