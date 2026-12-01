<?php

namespace App\Services\UserManagement;

use App\Contracts\UserManagement\CustomerAssignmentInterface;
use App\Contracts\UserManagement\PackageSubscriptionInterface;
use App\Exceptions\UserManagement\CustomerQuotaExceededException;
use App\Exceptions\UserManagement\NoActivePackageException;
use App\Models\User;

class CustomerAssignmentService implements CustomerAssignmentInterface
{
    public function __construct(
        private readonly PackageSubscriptionInterface $packageService
    ) {}

    public function syncUserCustomers(User $user, array $customerIds, ?User $actor = null): void
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $customerIds)));

        $this->assertQuotaAvailable($user, count($uniqueIds));

        $syncPayload = [];
        foreach ($uniqueIds as $customerId) {
            $syncPayload[$customerId] = ['assigned_by' => $actor?->id];
        }

        $user->customers()->sync($syncPayload);
    }

    public function attachCustomer(User $user, int $customerId, ?User $actor = null): void
    {
        if ($user->customers()->where('customers.id', $customerId)->exists()) {
            return;
        }

        $currentCount = $user->customers()->count();
        $this->assertQuotaAvailable($user, $currentCount + 1);

        $user->customers()->attach($customerId, [
            'assigned_by' => $actor?->id,
        ]);
    }

    public function canAssignCount(User $user, int $targetTotalCount): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $subscription = $this->packageService->getActiveSubscription($user);
        if (!$subscription) {
            return false;
        }

        if ($subscription->max_customers_snapshot === null) {
            return true;
        }

        return $targetTotalCount <= $subscription->max_customers_snapshot;
    }

    private function assertQuotaAvailable(User $user, int $targetTotalCount): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $subscription = $this->packageService->getActiveSubscription($user);
        if (!$subscription) {
            throw new NoActivePackageException(
                "امکان تخصیص مشترک وجود ندارد؛ کاربر «{$user->name}» فاقد پکیج فعال است."
            );
        }

        $maxAllowed = $subscription->max_customers_snapshot;
        if ($maxAllowed !== null && $targetTotalCount > $maxAllowed) {
            throw new CustomerQuotaExceededException(
                $maxAllowed,
                $targetTotalCount,
                $subscription->package->name ?? 'فعلی'
            );
        }
    }
}
