<?php

namespace App\Providers;

use App\Contracts\UserManagement\CustomerAssignmentInterface;
use App\Contracts\UserManagement\PackageSubscriptionInterface;
use App\Contracts\UserManagement\PermissionManagerInterface;
use App\Listeners\CheckUserPackageOnLogin;
use App\Models\Role;
use App\Models\User;
use App\Services\UserManagement\CustomerAssignmentService;
use App\Services\UserManagement\PackageSubscriptionService;
use App\Services\UserManagement\SpatiePermissionService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class UserManagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PermissionManagerInterface::class, SpatiePermissionService::class);
        $this->app->scoped(PackageSubscriptionInterface::class, PackageSubscriptionService::class);
        $this->app->scoped(CustomerAssignmentInterface::class, CustomerAssignmentService::class);
    }

    public function boot(): void
    {
        // بررسی پکیج هنگام ورود کاربر به سیستم
        Event::listen(Login::class, CheckUserPackageOnLogin::class);

        // مدیر ارشد به تمام مجوزهای سامانه دسترسی کامل دارد
        Gate::before(function (User $user, string $ability) {
            return $user->hasRole(Role::SUPER_ADMIN) ? true : null;
        });
    }
}
