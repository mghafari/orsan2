<?php

namespace App\Listeners;

use App\Contracts\UserManagement\PackageSubscriptionInterface;
use App\Models\User;
use Illuminate\Auth\Events\Login;

class CheckUserPackageOnLogin
{
    public function __construct(
        private readonly PackageSubscriptionInterface $packageService
    ) {}

    public function handle(Login $event): void
    {
        $user = $event->user;
        if (!$user instanceof User) {
            return;
        }

        $this->packageService->expireOutdatedSubscriptions($user);

        if (!$this->packageService->validateUserAccess($user)) {
            session()->flash('warning', 'پکیج نرم‌افزاری شما فعال نیست یا اعتبار زمانی آن به پایان رسیده است.');
            return;
        }

        $activeSub = $this->packageService->getActiveSubscription($user);
        if ($activeSub && $activeSub->remainingDays() <= 7) {
            session()->flash('info', "تنها {$activeSub->remainingDays()} روز تا پایان اعتبار پکیج «{$activeSub->package->name}» باقی مانده است.");
        }
    }
}
