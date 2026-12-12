<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Consumption extends Model
{
    use SoftDeletes;
    // تعریف ساختار صدور صورتحساب
    public const STRUCTURE_SEPARATE = 1; // دو قبض مجزا (انرژی و ترانزیت)
    public const STRUCTURE_UNIFIED  = 2; // قبض واحد تجمیعی

    protected $fillable = [
        'customer_id',
        'period_id',
        'user_id',
        'billing_structure_type',
        'all_mid_use',
        'all_pik_use',
        'all_low_use',
        'all_friday_use',
        'reactive_use',
        'contract_power',
        'use_power',
        'debt',
        'adjustment',
        'adjustment_type',
        'energy_bill_file',
        'transit_bill_file',
        'official_bill_data',
        'transit_debt',
        'transit_adjustment',
        'is_locked',
        'apply_abuse_penalty'
    ];

    protected $casts = [
        'all_mid_use'        => 'decimal:3',
        'all_pik_use'        => 'decimal:3',
        'all_low_use'        => 'decimal:3',
        'all_friday_use'     => 'decimal:3',
        'reactive_use'       => 'decimal:3',
        'contract_power'     => 'decimal:3',
        'use_power'          => 'decimal:3',
        'debt'               => 'decimal:0',
        'transit_debt' => 'decimal:0',
        'transit_adjustment' => 'decimal:0',
        'adjustment'         => 'decimal:0',
        'adjustment_type'    => 'boolean',
        'is_locked'          => 'boolean',

            'apply_abuse_penalty' => 'boolean',


        'official_bill_data' => 'array', // تبدیل خودکار جیسون به آرایه PHP
    ];

    /* ---------------------------------------------------------
     * متدهای کمکی برای دسترسی سریع به اقلام رسمی
     * --------------------------------------------------------- */

    public function getOfficialEnergyBillAttribute(): array
    {
        return $this->official_bill_data['energy_bill'] ?? [];
    }

    public function getOfficialTransitBillAttribute(): array
    {
        return $this->official_bill_data['transit_bill'] ?? [];
    }

    /* ---------------------------------------------------------
     * روابط (Relationships)
     * --------------------------------------------------------- */

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function extraItems(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ConsumptionExtraItem::class);
    }

    public function period()
    {
        return $this->belongsTo(Period::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }
    public function isUnifiedBill(): bool
    {
        $type = $this->billing_structure_type ?? $this->customer?->billing_structure_type ?? 1;
        return (int) $type === 2;
    }
}
