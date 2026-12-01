<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPackage extends Model
{
    public const STATUS_ACTIVE  = 'active';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';

    protected $fillable = [
        'user_id',
        'package_id',
        'starts_at',
        'expires_at',
        'max_customers_snapshot',
        'status',
        'assigned_by',
        'notes',
    ];

    protected $casts = [
        'starts_at'              => 'datetime',
        'expires_at'             => 'datetime',
        'max_customers_snapshot' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function scopeCurrentlyValid(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where('starts_at', '<=', now())
            ->where('expires_at', '>=', now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast() || $this->status === self::STATUS_EXPIRED;
    }

    public function remainingDays(): int
    {
        if ($this->isExpired()) {
            return 0;
        }
        return max(0, (int) now()->startOfDay()->diffInDays($this->expires_at->startOfDay(), false));
    }
}
