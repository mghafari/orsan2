<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\UserManagement\PermissionManagerInterface;
use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RolePermissionController extends Controller
{
    public function __construct(
        private readonly PermissionManagerInterface $permissionManager
    ) {}

    public function index()
    {
        Gate::authorize('roles.manage');

        $roles            = Role::with('permissions')->get();
        $permissionGroups = Permission::all()->groupBy('group_title');

        return view('admin.roles.index', compact('roles', 'permissionGroups'));
    }

    public function update(Request $request, Role $role)
    {
        Gate::authorize('roles.manage');

        if ($role->name === Role::SUPER_ADMIN) {
            return back()->with('info', 'نقش مدیر ارشد به صورت پیش‌فرض دارای دسترسی کامل به تمام بخش‌ها است.');
        }

        $data = $request->validate([
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => [Rule::exists('permissions', 'id')->whereNot('name', 'login_attempts.view')],
        ]);

        $this->permissionManager->syncRolePermissions($role, $data['permissions'] ?? []);

        return back()->with('success', "سطوح دسترسی نقش «{$role->title}» با موفقیت ذخیره شد.");
    }
}
