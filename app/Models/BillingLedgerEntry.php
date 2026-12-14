<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BillingLedgerEntry extends Model
{
    protected $fillable = [
        'customer_id',
        'official_bill_id',
        'account_type',
        'entry_type',
        'period_code',
        'period_start_date',
        'period_end_date',
        'issue_date',
        'due_date',
        'eligible_from_date',
        'initial_eligible_amount',
        'initial_non_eligible_amount',
        'remaining_eligible_amount',
        'remaining_non_eligible_amount',
        'status',
        'description',
    ];

    protected $casts = [
        'period_start_date'             => 'date',
        'period_end_date'               => 'date',
        'issue_date'                    => 'date',
        'due_date'                      => 'date',
        'eligible_from_date'            => 'date',
        'initial_eligible_amount'       => 'decimal:4',
        'initial_non_eligible_amount'   => 'decimal:4',
        'remaining_eligible_amount'     => 'decimal:4',
        'remaining_non_eligible_amount' => 'decimal:4',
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
