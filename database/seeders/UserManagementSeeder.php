<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class UserManagementSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $superAdmin = Role::firstOrCreate(
            ['name' => Role::SUPER_ADMIN, 'guard_name' => 'web'],
            ['title' => 'کاربر مدیر ارشد', 'description' => 'دسترسی کامل به تمام بخش‌ها و تنظیمات پایه', 'is_system' => true]
        );

        $manager = Role::firstOrCreate(
            ['name' => Role::MANAGER, 'guard_name' => 'web'],
            ['title' => 'کاربر مدیر', 'description' => 'مدیریت مشترکین زیرمجموعه، مشاور خرید و گزارش‌های تحلیلی', 'is_system' => true]
        );

        $regularUser = Role::firstOrCreate(
            ['name' => Role::USER, 'guard_name' => 'web'],
            ['title' => 'کاربر عادی', 'description' => 'مشاهده و ثبت مصارف مشترکین تخصیص‌داده‌شده', 'is_system' => true]
        );

        $permissionsList = [
            ['group' => 'consumptions', 'group_title' => 'مصارف و خرید برق', 'name' => 'consumptions.view',    'title' => 'مشاهده لیست مصارف'],
            ['group' => 'consumptions', 'group_title' => 'مصارف و خرید برق', 'name' => 'consumptions.create',  'title' => 'ثبت و ویرایش مصرف جدید'],
            ['group' => 'consumptions', 'group_title' => 'مصارف و خرید برق', 'name' => 'consumptions.delete',  'title' => 'حذف رکورد مصرف'],
            ['group' => 'customers',    'group_title' => 'مشترکین صنعتی',     'name' => 'customers.view',       'title' => 'مشاهده مشترکین مجاز'],
            ['group' => 'customers',    'group_title' => 'مشترکین صنعتی',     'name' => 'customers.manage',     'title' => 'ایجاد و ویرایش مشترکین'],
            ['group' => 'reports',      'group_title' => 'گزارش‌ها و مشاور',  'name' => 'reports.bill',         'title' => 'صدور و مشاهده صورتحساب'],
            ['group' => 'reports',      'group_title' => 'گزارش‌ها و مشاور',  'name' => 'reports.periodic',     'title' => 'گزارش تحلیلی روند دوره‌ای'],
            ['group' => 'reports',      'group_title' => 'گزارش‌ها و مشاور',  'name' => 'procurement.access',   'title' => 'استفاده از مشاور خرید برق'],
            ['group' => 'tariffs',      'group_title' => 'تعرفه‌گذاری و پایه', 'name' => 'periods.manage',       'title' => 'مدیریت دوره‌ها و نرخ‌های تعرفه'],
            ['group' => 'tariffs',      'group_title' => 'تعرفه‌گذاری و پایه', 'name' => 'term_settings.manage', 'title' => 'تنظیمات پارامترها و فرمول‌ها'],
            ['group' => 'admin',        'group_title' => 'مدیریت کاربران',     'name' => 'users.manage',         'title' => 'مدیریت کاربران و تخصیص مشترک'],
            ['group' => 'admin',        'group_title' => 'مدیریت کاربران',     'name' => 'roles.manage',         'title' => 'تنظیم سطح دسترسی نقش‌ها'],
            ['group' => 'admin',        'group_title' => 'مدیریت کاربران',     'name' => 'packages.manage',      'title' => 'تعریف و تخصیص پکیج‌های نرم‌افزاری'],
        ];

        foreach ($permissionsList as $item) {
            Permission::firstOrCreate(
                ['name' => $item['name'], 'guard_name' => 'web'],
                $item
            );
        }

        $manager->syncPermissions(
            Permission::whereIn('group', ['consumptions', 'customers', 'reports'])->get()
        );

        $regularUser->syncPermissions(
            Permission::whereIn('name', ['consumptions.view', 'consumptions.create', 'customers.view', 'reports.bill'])->get()
        );

        Package::firstOrCreate(['code' => 'PKG-BASIC'], [
            'name' => 'پکیج پایه (۳ ماهه - حداکثر ۳ مشترک)', 'duration_days' => 90, 'max_customers' => 3, 'is_active' => true,
        ]);
        Package::firstOrCreate(['code' => 'PKG-PRO'], [
            'name' => 'پکیج حرفه‌ای (۱ ساله - حداکثر ۱۵ مشترک)', 'duration_days' => 365, 'max_customers' => 15, 'is_active' => true,
        ]);
        Package::firstOrCreate(['code' => 'PKG-UNLIMITED'], [
            'name' => 'پکیج سازمانی نامحدود (۱ ساله)', 'duration_days' => 365, 'max_customers' => null, 'is_active' => true,
        ]);
    }
}
