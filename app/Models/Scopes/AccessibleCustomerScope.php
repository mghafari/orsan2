<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class AccessibleCustomerScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        // ۱. مرتب‌سازی پیش‌فرض بر اساس نام (در صورتی که کوئری مرتب‌سازی دیگری نداشته باشد)
        if (empty($builder->getQuery()->orders)) {
            $builder->orderBy('name');
        }

        // ۲. در دستورات کنسول، Seederها و صف‌ها (Queue) محدودیت کاربر اعمال نشود
        if (app()->runningInConsole()) {
            return;
        }

        /** @var User|null $user */
        $user = auth()->user();

        // اگر کاربری لاگین نباشد، هیچ رکوردی برگردانده نشود
        if (!$user) {
            $builder->whereRaw('1 = 0');
            return;
        }

        // مدیر ارشد به تمام مشترکین دسترسی کامل دارد
        if ($user->isSuperAdmin()) {
            return;
        }

        // فیلتر مشترکین اختصاص‌داده‌شده به کاربر
        $builder->whereHas('users', function (Builder $query) use ($user) {
            $query->where('users.id', $user->id);
        });
    }
}
