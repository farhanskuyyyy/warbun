<label class="field">
    {{ __('Role') }}
    <select name="role" required @error('role') aria-invalid="true" @enderror>
        <option value="">{{ __('Choose a role') }}</option>
        @foreach($roles as $role)
            <option value="{{ $role->name }}" @selected($selectedRole === $role->name)>{{ $role->name }}</option>
        @endforeach
    </select>
</label>
