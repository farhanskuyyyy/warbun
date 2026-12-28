@extends('layouts.app')
@section('title', __('Users & Roles'))
@section('header', __('Users & Roles'))

@if($canCreate)
    @section('heading-actions')
        <a href="{{ route('users.create') }}" class="button-primary record-heading-action">{{ __('Create staff') }}</a>
    @endsection
@endif

@section('content')
<div class="record-register">
    <div class="record-table-frame">
        <x-cms-table :records="$users" class="record-table" :aria-label="__('Users & Roles')">
            <thead>
                <tr>
                    <th scope="col">{{ __('Name') }}</th>
                    <th scope="col">{{ __('Email') }}</th>
                    <th scope="col" data-dt-order="disable">{{ __('Role') }}</th>
                    <th scope="col">{{ __('Status') }}</th>
                    @if($canEdit)
                        <th scope="col" data-dt-order="disable" class="record-action-cell">{{ __('Actions') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($users as $staff)
                    <tr>
                        <td class="record-name">{{ $staff->name }}</td>
                        <td>{{ $staff->email }}</td>
                        <td>{{ $staff->getRoleNames()->join(', ') ?: '—' }}</td>
                        <td><x-record-status :label="$staff->is_active ? __('Active') : __('Inactive')" :tone="$staff->is_active ? 'active' : 'muted'" /></td>
                        @if($canEdit)
                            <td class="record-action-cell">
                                <div class="record-row-actions">
                                    @if($staff->id === auth()->id())
                                        <span class="record-status">{{ __('Your account') }}</span>
                                    @elseif($staff->roles->every(fn ($role) => in_array($role->id, $assignableIds, true)))
                                        <x-crud-action action="edit" :href="route('users.edit', $staff)" :label="__('Edit access')" />
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canEdit ? 5 : 4 }}" class="record-empty">{{ __('No users found') }}</td></tr>
                @endforelse
            </tbody>
        </x-cms-table>
    </div>

    @if($editableRoles->isNotEmpty())
        <section id="role-permissions" class="record-section" aria-labelledby="role-permissions-heading">
            <h2 id="role-permissions-heading">{{ __('Role permissions') }}</h2>
            <ul class="management-role-list">
                @foreach($editableRoles as $role)
                    <li>
                        <div>
                            <strong>{{ $role->name }}</strong>
                            <div class="record-hint">{{ __(':count permissions', ['count' => $role->permissions->count()]) }}</div>
                        </div>
                        <a href="{{ route('roles.edit', $role) }}" class="record-link">{{ __('Edit permissions') }}</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
@endsection
