@extends('layouts.app')
@section('title', __('Suppliers'))
@section('header', __('Suppliers'))

@section('content')
    @include('master-data.list', [
        'records' => $suppliers,
        'resource' => 'suppliers',
        'label' => __('Suppliers'),
        'createLabel' => __('Add Supplier'),
        'empty' => __('No suppliers found'),
        'columns' => ['contact_person' => 'Contact', 'phone' => 'Phone'],
    ])
@endsection
