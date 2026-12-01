<?php

namespace App\Contracts\UserManagement;

use App\Models\User;

interface CustomerAssignmentInterface
{
    /**
     * همگام‌سازی لیست مشترکین کاربر با کنترل سقف مجاز پکیج
     * @param array<int> $customerIds
     */
    public function syncUserCustomers(User $user, array $customerIds, ?User $actor = null): void;

    /**
     * افزودن تکی یک مشترک به کاربر با کنترل سقف مجاز پکیج
     */
    public function attachCustomer(User $user, int $customerId, ?User $actor = null): void;

    /**
     * بررسی ظرفیت پذیرش تعداد مشخصی مشترک
     */
    public function canAssignCount(User $user, int $targetTotalCount): bool;
}
