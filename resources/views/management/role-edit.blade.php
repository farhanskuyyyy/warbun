@extends('layouts.app')
@section('title', __('Role permissions'))
@section('header', __('Edit permissions for :role', ['role' => $role->name]))

@section('content')
    @php($selectedPermissions = (array) old('permissions', $role->permissions->pluck('name')->all()))

    <x-record-form :action="route('roles.update', $role)" :back="route('users.index').'#role-permissions'"
        method="PUT" :submit="__('Save permissions')" class="management-permissions">
        <label class="field" data-permission-filter hidden>
            {{ __('Find permission') }}
            <input type="search" autocomplete="off" aria-controls="permission-groups">
        </label>
        <p class="record-hint" data-permissions-empty role="status" hidden>{{ __('No matching permissions') }}</p>
        <div id="permission-groups" class="management-permission-groups">
            @foreach($groups as $group => $permissions)
                <fieldset class="record-fieldset" data-permission-group>
                    <legend>{{ __(match ($group) {
                        'pos' => 'POS / Cashier',
                        'debt' => 'Debt / Accounts Receivable',
                        default => ucfirst($group),
                    }) }}</legend>
                    <div>
                        @foreach($permissions as $permission)
                            <label class="record-check" data-permission-option>
                                <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked(in_array($permission->name, $selectedPermissions, true))>
                                <span>
                                    {{ __(\Illuminate\Support\Str::headline(\Illuminate\Support\Str::after($permission->name, '.'))) }}
                                    <small class="record-hint">{{ $permission->name }}</small>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>
    </x-record-form>
@endsection

@push('scripts')
    <script>
        const permissionFilter = document.querySelector('[data-permission-filter]');
        const permissionInput = permissionFilter.querySelector('input');
        const permissionGroups = document.querySelectorAll('[data-permission-group]');
        const emptyPermissions = document.querySelector('[data-permissions-empty]');

        permissionFilter.hidden = false;
        permissionInput.addEventListener('keydown', event => {
            if (event.key === 'Enter') event.preventDefault();
        });
        permissionInput.addEventListener('input', () => {
            const query = permissionInput.value.trim().toLocaleLowerCase();
            let anyMatch = false;
            permissionGroups.forEach(group => {
                const groupMatches = group.querySelector('legend').textContent.toLocaleLowerCase().includes(query);
                let groupHasMatch = false;
                group.querySelectorAll('[data-permission-option]').forEach(option => {
                    option.hidden = !groupMatches && !option.textContent.toLocaleLowerCase().includes(query);
                    groupHasMatch ||= !option.hidden;
                });
                group.hidden = !groupHasMatch;
                anyMatch ||= groupHasMatch;
            });
            emptyPermissions.hidden = anyMatch;
        });
    </script>
@endpush
