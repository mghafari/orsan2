<?php

namespace App\Models;

use App\Models\Scopes\AccessibleCustomerScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'address',
        'contracted_demand',
        'voltage_level',
        'meter_number',
        'bill_identifier',
        'payment_identifier',
        'billing_structure_type',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope(new AccessibleCustomerScope());
    }

    // رابطه با گروه‌های مشترکین
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(CustomerGroup::class, 'customer_customer_group');
    }

    public function customerGroups(): BelongsToMany
    {
        return $this->belongsToMany(CustomerGroup::class, 'customer_customer_group');
    }

    public function consumptions(): HasMany
    {
        return $this->hasMany(Consumption::class, 'customer_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'customer_user')
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    /**
     * فیلتر مشترکین مجاز برای یک کاربر خاص (در صورت ارسال $user، فیلتر کاربر لاگین‌شده را دور می‌زند)
     * مثال: Customer::accessibleBy($targetUser)->get()
     */
    public function scopeAccessibleBy(Builder $query, ?User $user = null): Builder
    {
        $targetUser = $user ?? auth()->user();

        $query->withoutGlobalScope(AccessibleCustomerScope::class);

        if (!$targetUser) {
            return $query->whereRaw('1 = 0');
        }

        if ($targetUser->isSuperAdmin()) {
            return $query->orderBy('name');
        }

        return $query->whereHas('users', fn (Builder $q) => $q->where('users.id', $targetUser->id))
            ->orderBy('name');
    }

    /**
     * دریافت تمام مشترکین بدون محدودیت سطح دسترسی کاربر
     * مثال: Customer::withoutAccessFilter()->get()
     */
    public function scopeWithoutAccessFilter(Builder $query): Builder
    {
        return $query->withoutGlobalScope(AccessibleCustomerScope::class);
    }
}
