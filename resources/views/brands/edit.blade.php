@extends('layouts.app')
@section('title', isset($brand) ? __('Edit Brand') : __('Create Brand'))
@section('header', isset($brand) ? __('Edit Brand') : __('Create Brand'))

@section('content')
    @include('master-data.form', [
        'resource' => 'brands',
        'record' => $brand ?? null,
        'hasDescription' => true,
        'extraField' => ['name' => 'code', 'label' => 'Code', 'length' => 50],
    ])
@endsection
