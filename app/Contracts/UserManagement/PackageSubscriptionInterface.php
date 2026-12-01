<?php

namespace App\Contracts\UserManagement;

use App\Models\Package;
use App\Models\User;
use App\Models\UserPackage;
use Carbon\Carbon;

interface PackageSubscriptionInterface
{
    public function assignPackage(
        User $user,
        Package $package,
        ?Carbon $startsAt = null,
        ?User $actor = null,
        ?string $notes = null
    ): UserPackage;

    public function getActiveSubscription(User $user): ?UserPackage;

    public function validateUserAccess(User $user): bool;

    public function expireOutdatedSubscriptions(?User $user = null): int;
}
