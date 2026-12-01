<?php

namespace App\Services\UserManagement;

use App\Contracts\UserManagement\PermissionManagerInterface;
use App\Models\Permission;
use App\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SpatiePermissionService implements PermissionManagerInterface
{
    public function syncRolePermissions(Role $role, array $permissionIds): void
    {
        $permissions = Permission::whereIn('id', $permissionIds)->get();
        $role->syncPermissions($permissions);
        $this->clearCache();
    }

    public function clearCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
