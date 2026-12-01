<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
        'duration_days',
        'max_customers',
        'is_active',
    ];

    protected $casts = [
        'duration_days' => 'integer',
        'max_customers' => 'integer',
        'is_active'     => 'boolean',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserPackage::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isUnlimitedCustomers(): bool
    {
        return $this->max_customers === null;
    }
}
