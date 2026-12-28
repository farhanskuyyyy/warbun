@extends('layouts.app')
@section('title', __('Units'))
@section('header', __('Units'))

@section('content')
    @include('master-data.list', [
        'records' => $units,
        'resource' => 'units',
        'label' => __('Units'),
        'createLabel' => __('Add Unit'),
        'empty' => __('No units found'),
        'columns' => ['symbol' => 'Symbol'],
    ])
@endsection
