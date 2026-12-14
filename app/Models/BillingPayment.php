<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingPayment extends Model
{
    protected $fillable = [
        'customer_id',
        'account_type',
        'payment_method',
        'allocation_mode',
        'payment_date',
        'effective_date',
        'amount',
        'tracking_code',
        'description',
    ];

    protected $casts = [
        'payment_date'   => 'date',
        'effective_date' => 'date',
        'amount'         => 'decimal:4',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(BillingPaymentAllocation::class);
    }
}
