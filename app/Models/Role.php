<?php

namespace App\Models;

use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    public const SUPER_ADMIN = 'super_admin';
    public const MANAGER     = 'manager';
    public const USER        = 'user';

    protected $fillable = [
        'name',
        'guard_name',
        'title',
        'description',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];
}
