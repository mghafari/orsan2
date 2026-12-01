<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasRoles;

    protected $fillable = [
        'name',
        'mobile',
        'email',
        'is_active',
        'sms_send_at',
        'sms_code',
    ];

    protected $hidden = [
        'remember_token',
    ];

    protected $casts = [
        'is_active'   => 'boolean',
        'sms_send_at' => 'datetime',
    ];

    /**
     * کش موقت شناسه‌های مشترکین مجاز در طول یک درخواست (Request)
     */
    protected ?array $cachedAccessibleCustomerIds = null;
    protected bool $hasResolvedAccessibleCustomerIds = false;

    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'customer_user');
    }

    public function packages(): HasMany
    {
        return $this->hasMany(UserPackage::class)->latest('starts_at');
    }

    public function activePackage(): HasOne
    {
        return $this->hasOne(UserPackage::class)
            ->where('status', UserPackage::STATUS_ACTIVE)
            ->where('starts_at', '<=', now())
            ->where('expires_at', '>=', now())
            ->latest('expires_at');
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPER_ADMIN);
    }

    public function isManager(): bool
    {
        return $this->hasRole(Role::MANAGER);
    }

    /**
     * بررسی اینکه آیا کاربر به تمامی مشترکین سیستم دسترسی کامل دارد یا خیر
     */
    public function hasFullCustomerAccess(): bool
    {
        return $this->isSuperAdmin()
            || $this->can('customers.view_all')
            || $this->can('consumptions.view_all');
    }

    /**
     * دریافت آرایه شناسه مشترکین زیرمجموعه کاربر
     * خروجی null به معنای دسترسی نامحدود به تمام مشترکین است
     */
    public function accessibleCustomerIds(): ?array
    {
        if ($this->hasFullCustomerAccess()) {
            return null;
        }

        if (!$this->hasResolvedAccessibleCustomerIds) {
            $this->cachedAccessibleCustomerIds = $this->customers()
                ->pluck('customers.id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $this->hasResolvedAccessibleCustomerIds = true;
        }

        return $this->cachedAccessibleCustomerIds;
    }

    /**
     * کوئری پایه مشترکین قابل مشاهده برای کاربر جاری
     */
    public function accessibleCustomersQuery(): Builder
    {
        $ids = $this->accessibleCustomerIds();

        if ($ids === null) {
            return Customer::query();
        }

        return Customer::query()->whereIn('id', $ids);
    }

    /**
     * بررسی مجوز دسترسی کاربر به یک مشترک خاص
     */
    public function canAccessCustomer(int|Customer $customer): bool
    {
        $ids = $this->accessibleCustomerIds();

        if ($ids === null) {
            return true;
        }

        $customerId = $customer instanceof Customer ? (int) $customer->id : (int) $customer;

        return in_array($customerId, $ids, true);
    }
}
