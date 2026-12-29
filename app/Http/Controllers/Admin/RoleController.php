<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->orderBy('id')->get()->map(fn ($r) => [
            'id'          => $r->id,
            'name'        => $r->name,
            'permissions' => $r->permissions->pluck('name')->values()->all(),
            'users_count' => $r->users()->count(),
        ]);

        $permissions = Permission::orderBy('name')->pluck('name')->values()->all();

        return Inertia::render('Admin/Roles/Index', [
            'roles'       => $roles,
            'permissions' => $permissions,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:80', 'unique:roles,name'],
            'permissions' => ['array'],
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        if (!empty($data['permissions'])) {
            $role->syncPermissions($data['permissions']);
        }

        return back()->with('success', "Role \"{$role->name}\" created successfully.");
    }

    public function updatePermissions(Request $request, Role $role)
    {
        if ($role->name === 'Super Admin') {
            return back()->with('error', 'Super Admin permissions are permanently locked.');
        }

        $data = $request->validate([
            'permissions' => ['array'],
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        $role->syncPermissions($data['permissions'] ?? []);

        return back()->with('success', "Permissions updated for \"{$role->name}\".");
    }

    public function destroy(Role $role)
    {
        if (in_array($role->name, ['Super Admin', 'Student', 'Parent'], true)) {
            return back()->with('error', 'Core system roles cannot be deleted.');
        }

        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return back()->with('success', 'Role deleted.');
    }
}
