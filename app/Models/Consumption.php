<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Consumption extends Model
{
    use SoftDeletes; // فعال‌سازی حذف نرم (Soft Deletes)

    // فیلدهایی که اجازه مقداردهی انبوه (Mass Assignment) را دارند
    protected $fillable = [
        'customer_id',
        'period_id',
        'user_id',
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
        'is_locked'
    ];

    // تعیین نوع فیلدها برای تبدیل خودکار (Casting)
    protected $casts = [
        'all_mid_use' => 'decimal:3',
        'all_pik_use' => 'decimal:3',
        'all_low_use' => 'decimal:3',
        'all_friday_use' => 'decimal:3',
        'reactive_use' => 'decimal:3',
        'contract_power' => 'decimal:3',
        'use_power' => 'decimal:3',
        'debt' => 'decimal:0',
        'adjustment' => 'decimal:0',
        'adjustment_type' => 'boolean',
        'is_locked' => 'boolean',
    ];

    /* ---------------------------------------------------------
     * روابط (Relationships)
     * --------------------------------------------------------- */

    /**
     * ارتباط با مشتری (کارخانه)
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * ارتباط با دوره صورتحساب
     */
    public function period()
    {
        return $this->belongsTo(Period::class);
    }

    /**
     * کاربری که این مصرف را ثبت کرده است
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * خریدهای خارج از شبکه مرتبط با این مصرف
     */
    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }
}
