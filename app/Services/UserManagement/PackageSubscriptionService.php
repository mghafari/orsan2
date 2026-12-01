<?php

namespace App\Services\UserManagement;

use App\Contracts\UserManagement\PackageSubscriptionInterface;
use App\Models\Package;
use App\Models\User;
use App\Models\UserPackage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PackageSubscriptionService implements PackageSubscriptionInterface
{
    public function assignPackage(
        User $user,
        Package $package,
        ?Carbon $startsAt = null,
        ?User $actor = null,
        ?string $notes = null
    ): UserPackage {
        return DB::transaction(function () use ($user, $package, $startsAt, $actor, $notes) {
            // ابطال اشتراک‌های فعال قبلی تا کاربر همواره یک پکیج فعال داشته باشد
            UserPackage::where('user_id', $user->id)
                ->where('status', UserPackage::STATUS_ACTIVE)
                ->update(['status' => UserPackage::STATUS_REVOKED]);

            $start = ($startsAt ?? now())->copy()->startOfDay();
            $end   = $start->copy()->addDays($package->duration_days)->endOfDay();

            return UserPackage::create([
                'user_id'                => $user->id,
                'package_id'             => $package->id,
                'starts_at'              => $start,
                'expires_at'             => $end,
                'max_customers_snapshot' => $package->max_customers,
                'status'                 => UserPackage::STATUS_ACTIVE,
                'assigned_by'            => $actor?->id,
                'notes'                  => $notes,
            ]);
        });
    }

    public function getActiveSubscription(User $user): ?UserPackage
    {
        $this->expireOutdatedSubscriptions($user);

        return UserPackage::with('package')
            ->where('user_id', $user->id)
            ->currentlyValid()
            ->latest('expires_at')
            ->first();
    }

    public function validateUserAccess(User $user): bool
    {
        if (!$user->is_active) {
            return false;
        }

        // مدیر ارشد از محدودیت پکیج معاف است
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $this->getActiveSubscription($user) !== null;
    }

    public function expireOutdatedSubscriptions(?User $user = null): int
    {
        $query = UserPackage::where('status', UserPackage::STATUS_ACTIVE)
            ->where('expires_at', '<', now());

        if ($user) {
            $query->where('user_id', $user->id);
        }

        return $query->update(['status' => UserPackage::STATUS_EXPIRED]);
    }
}
