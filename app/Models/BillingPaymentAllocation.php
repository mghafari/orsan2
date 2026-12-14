<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingPaymentAllocation extends Model
{
    protected $fillable = [
        'billing_payment_id',
        'billing_ledger_entry_id',
        'allocated_to_eligible',
        'allocated_to_non_eligible',
        'allocation_ratio',
    ];

    protected $casts = [
        'allocated_to_eligible'     => 'decimal:4',
        'allocated_to_non_eligible' => 'decimal:4',
        'allocation_ratio'          => 'decimal:12',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(BillingPayment::class, 'billing_payment_id');
    }

    public function ledgerEntry(): BelongsTo
    {
        return $this->belongsTo(BillingLedgerEntry::class, 'billing_ledger_entry_id');
    }
}
