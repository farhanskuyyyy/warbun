@extends('layouts.app')
@section('title', __('Edit access'))
@section('header', __('Edit access'))

@section('content')
    <x-record-form :action="route('users.update', $staff)" :back="route('users.index')" method="PUT">
        <div class="management-user-details">
            <strong>{{ $staff->name }}</strong>
            <p class="record-hint">{{ $staff->email }}</p>
        </div>

        @include('management.user-role-field', [
            'selectedRole' => old('role', $staff->roles->count() === 1 ? $staff->roles->first()->name : null),
        ])

        @if($canDisable)
            <label class="record-check">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $staff->is_active))>
                {{ __('Active') }}
            </label>
            <p class="record-hint">{{ __('Inactive users cannot access the workspace.') }}</p>
        @else
            <input type="hidden" name="is_active" value="{{ (int) $staff->is_active }}">
            <x-record-status :label="$staff->is_active ? __('Active') : __('Inactive')" :tone="$staff->is_active ? 'active' : 'muted'" />
        @endif
    </x-record-form>
@endsection
