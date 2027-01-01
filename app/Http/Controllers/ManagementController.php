<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\CmsTable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ManagementController extends Controller
{
    public function users(Request $request)
    {
        $users = CmsTable::paginate(
            User::with('roles')->when($request->search, fn ($q) => $q->where('name', 'like', '%'.$request->search.'%'))->orderBy('name'),
            20,
            ['name', 'email', null, 'is_active'],
            ['name', 'email', 'roles.name'],
        );
        $actor = $request->user();
        $roles = $actor->can('permissions.assign') ? $this->assignableRoles() : collect();
        $canCreate = $roles->isNotEmpty() && $actor->can('users.create');
        $canEdit = $roles->isNotEmpty() && $actor->can('users.update');
        $editableRoles = $actor->can('roles.update') ? $roles->whereNotIn('name', ['owner', 'super-admin']) : collect();
        $assignableIds = $roles->pluck('id')->all();

        return CmsTable::view('management.users', compact('users', 'canCreate', 'canEdit', 'editableRoles', 'assignableIds'));
    }

    public function createUser()
    {
        abort_unless(auth()->user()->can('permissions.assign'), 403);

        return view('management.user-create', ['roles' => $this->assignableRoles()]);
    }

    public function storeUser(Request $request)
    {
        $v = $request->validate(['name' => 'required|string|max:255', 'email' => 'required|email|unique:users,email', 'password' => 'required|string|min:12', 'role' => 'required|exists:roles,name']);
        abort_unless(auth()->user()->can('permissions.assign'), 403);
        $this->authorizeRole(Role::findByName($v['role']));
        DB::transaction(function () use ($v) {
            $user = User::create($v);
            $user->assignRole($v['role']);
            AuditLog::log('user.created', $user, null, $user->only(['name', 'email']));
        });

        return redirect()->route('users.index')->with('success', __('Staff created'));
    }

    public function editUser(User $user)
    {
        $this->authorizeUserUpdate($user);

        return view('management.user-edit', [
            'staff' => $user,
            'roles' => $this->assignableRoles(),
            'canDisable' => auth()->user()->can('users.disable'),
        ]);
    }

    public function updateUser(Request $request, User $user)
    {
        $v = $request->validate(['role' => 'required|exists:roles,name', 'is_active' => 'required|boolean']);
        $this->authorizeUserUpdate($user);
        if ($user->is_active !== $request->boolean('is_active')) {
            abort_unless(auth()->user()->can('users.disable'), 403);
        }
        $this->authorizeRole(Role::findByName($v['role']));
        DB::transaction(function () use ($v, $user) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            $old = $user->only(['is_active']);
            $old['roles'] = $user->getRoleNames()->all();
            $user->syncRoles([$v['role']]);
            $user->update(['is_active' => $v['is_active']]);
            AuditLog::log('user.permissions_updated', $user, $old, ['is_active' => $user->is_active, 'role' => $v['role']]);
        });

        return redirect()->route('users.index')->with('success', __('Staff updated'));
    }

    public function editRole(Role $role)
    {
        $this->authorizeRoleUpdate($role);
        $groups = Permission::orderBy('name')->get()
            ->filter(fn ($permission) => auth()->user()->can($permission->name))
            ->groupBy(fn ($permission) => Str::before($permission->name, '.'));

        return view('management.role-edit', compact('role', 'groups'));
    }

    public function role(Request $request, Role $role)
    {
        $v = $request->validate(['permissions' => 'sometimes|array', 'permissions.*' => 'required|distinct|exists:permissions,name']);
        $this->authorizeRoleUpdate($role);
        foreach ($v['permissions'] ?? [] as $permission) {
            abort_unless(auth()->user()->can($permission), 403);
        }
        DB::transaction(function () use ($role, $v) {
            $old = $role->permissions->pluck('name')->all();
            $role->syncPermissions($v['permissions'] ?? []);
            AuditLog::log('role.updated', $role, ['permissions' => $old], $v);
        });

        return redirect(route('users.index').'#role-permissions')->with('success', __('Role permissions updated'));
    }

    private function assignableRoles(): Collection
    {
        return Role::with('permissions')->orderBy('name')->get()
            ->filter(fn (Role $role) => $this->canManageRole($role));
    }

    private function authorizeUserUpdate(User $user): void
    {
        abort_unless(auth()->user()->can('permissions.assign'), 403);
        abort_if($user->id === auth()->id(), 422);
        foreach ($user->roles as $currentRole) {
            $this->authorizeRole($currentRole);
        }
    }

    private function authorizeRoleUpdate(Role $role): void
    {
        abort_unless(auth()->user()->can('permissions.assign'), 403);
        abort_if(in_array($role->name, ['super-admin', 'owner'], true), 422);
        $this->authorizeRole($role);
    }

    private function authorizeRole(Role $role): void
    {
        abort_unless($this->canManageRole($role), 403);
    }

    private function canManageRole(Role $role): bool
    {
        $actor = auth()->user();
        if ($role->name === 'super-admin' && ! $actor->hasRole('super-admin') && ! $actor->hasRole('owner')) {
            return false;
        }

        return $role->permissions->every(fn ($permission) => $actor->can($permission->name));
    }

    public function settings()
    {
        $settings = DB::table('store_settings')->pluck('value', 'key');

        return view('management.settings', compact('settings'));
    }

    public function saveSettings(Request $request)
    {
        $v = $request->validate(['payment_promo_methods' => 'sometimes|nullable|string|max:100', 'payment_promo_bps' => 'sometimes|integer|min:0|max:10000', 'payment_promo_flat' => 'sometimes|decimal:0,2|min:0|max:1000000', 'payment_promo_cap' => 'sometimes|decimal:0,2|min:0|max:1000000', 'radius_enabled' => 'sometimes|boolean', 'store_latitude' => 'required_if:radius_enabled,1|nullable|numeric|between:-90,90', 'store_longitude' => 'required_if:radius_enabled,1|nullable|numeric|between:-180,180', 'qris_fee_bps' => 'sometimes|integer|min:0|max:10000', 'ewallet_fee' => 'sometimes|decimal:0,2|min:0|max:1000000', 'store_name' => 'required|string|max:120', 'debt_terms' => 'required|integer|min:1|max:365', 'shipping_cost' => 'required|decimal:0,2|min:0', 'store_contact' => 'nullable|string|max:200', 'payment_instructions' => 'nullable|string|max:2000']);
        $v += $request->validate([
            'store_email' => 'sometimes|nullable|email:rfc|max:150',
            'store_address' => 'sometimes|nullable|string|max:500',
            'store_hours' => 'sometimes|nullable|string|max:180',
        ]);
        foreach (array_filter(array_map('trim', explode(',', $v['payment_promo_methods'] ?? ''))) as $method) {
            if (! in_array($method, ['cash', 'transfer', 'ewallet', 'qr', 'online'], true)) {
                throw ValidationException::withMessages(['payment_promo_methods' => __('Choose a supported payment channel.')]);
            }
        }
        DB::transaction(function () use ($v) {
            $old = DB::table('store_settings')->pluck('value', 'key')->all();
            foreach ($v as $key => $value) {
                DB::table('store_settings')->updateOrInsert(['key' => $key], ['value' => (string) $value, 'created_at' => now(), 'updated_at' => now()]);
            }AuditLog::log('settings.updated', null, $old, $v);
        });

        return back()->with('success', __('Settings saved'));
    }
}
