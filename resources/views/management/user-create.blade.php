@extends('layouts.app')
@section('title', __('Create staff'))
@section('header', __('Create staff'))

@section('content')
    @if($roles->isEmpty())
        <p class="record-hint">{{ __('There are no roles you can assign.') }}</p>
        <a href="{{ route('users.index') }}" class="record-link">{{ __('Back to users') }}</a>
    @else
        <x-record-form :action="route('users.store')" :back="route('users.index')" :submit="__('Create staff')">
            <label class="field">
                {{ __('Name') }}
                <input name="name" value="{{ old('name') }}" maxlength="255" required @error('name') aria-invalid="true" @enderror>
            </label>
            <label class="field">
                {{ __('Email') }}
                <input name="email" type="email" value="{{ old('email') }}" autocomplete="off" maxlength="255" required @error('email') aria-invalid="true" @enderror>
            </label>
            <div class="management-password">
                <x-password-field autocomplete="new-password" :minlength="12" />
                <p class="record-hint">{{ __('Use at least 12 characters.') }}</p>
            </div>
            @include('management.user-role-field', ['selectedRole' => old('role')])
        </x-record-form>
    @endif
@endsection
