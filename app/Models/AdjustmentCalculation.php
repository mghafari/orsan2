<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdjustmentCalculation extends Model
{
    protected $fillable = [
        'customer_id',
        'account_type',
        'period_code',
        'period_start_date',
        'period_end_date',
        'divisor_used',
        'calculated_adjustment',
        'adjustment_duties',
        'adjustment_vat',
        'official_bill_adjustment',
        'discrepancy_amount',
        'next_bill_overdue_eligible',
        'next_bill_unmatured_eligible',
        'next_bill_non_eligible',
        'next_bill_total_carried_forward',
        'calculation_steps',
    ];

    protected $casts = [
        'period_start_date'               => 'date',
        'period_end_date'                 => 'date',
        'divisor_used'                    => 'integer',
        'calculated_adjustment'           => 'decimal:0',
        'adjustment_duties'               => 'decimal:0',
        'adjustment_vat'                  => 'decimal:0',
        'official_bill_adjustment'        => 'decimal:0',
        'discrepancy_amount'              => 'decimal:0',
        'next_bill_overdue_eligible'      => 'decimal:4',
        'next_bill_unmatured_eligible'    => 'decimal:4',
        'next_bill_non_eligible'          => 'decimal:4',
        'next_bill_total_carried_forward' => 'decimal:0',
        'calculation_steps'               => 'array',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
