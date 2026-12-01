<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateSuperAdmin extends Command
{
    protected $signature = 'orsan:create-admin';
    protected $description = 'ایجاد کاربر مدیر ارشد و تخصیص نقش super_admin';

    public function handle(): int
    {
        $name     = $this->ask('نام و نام خانوادگی مدیر ارشد', 'مدیر ارشد سامانه');
        $email    = $this->ask('ایمیل (نام کاربری)', 'admin@orsan.ir');
        $mobile   = $this->ask('شماره موبایل (اختیاری)');




        $role = Role::firstOrCreate(
            ['name' => Role::SUPER_ADMIN, 'guard_name' => 'web'],
            [
                'title'       => 'کاربر مدیر ارشد',
                'description' => 'دسترسی کامل به تمام بخش‌ها و تنظیمات پایه',
                'is_system'   => true,
            ]
        );

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name'      => $name,
                'mobile'    => $mobile ?: null,

                'is_active' => true,
            ]
        );

        $user->syncRoles([$role]);

        $this->info("کاربر مدیر ارشد «{$user->name}» با ایمیل «{$user->email}» ایجاد شد و نقش super_admin به آن اختصاص یافت.");

        return self::SUCCESS;
    }
}
