<?php

namespace App\Contracts\UserManagement;

use App\Models\Role;

interface PermissionManagerInterface
{
    /**
     * به‌روزرسانی داینامیک مجوزهای نقش و پاکسازی کش Spatie
     * @param array<int> $permissionIds
     */
    public function syncRolePermissions(Role $role, array $permissionIds): void;

    public function clearCache(): void;
}
