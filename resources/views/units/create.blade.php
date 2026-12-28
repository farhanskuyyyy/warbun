@extends('layouts.app')
@section('title', isset($unit) ? __('Edit Unit') : __('Create Unit'))
@section('header', isset($unit) ? __('Edit Unit') : __('Create Unit'))

@section('content')
    @include('master-data.form', [
        'resource' => 'units',
        'record' => $unit ?? null,
        'extraField' => ['name' => 'symbol', 'label' => 'Symbol', 'length' => 20],
    ])
@endsection
