<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdjustmentRule extends Model
{
    protected $fillable = [
        'customer_id',
        'period_id',
        'period_code',
        'regime_type',
        'divisor',
        'is_taxable',
        'grace_months',
        'end_of_period_cutoff_days',
        'effective_from',
        'effective_to',
    ];

    protected $casts = [
        'divisor'                   => 'integer',
        'is_taxable'                => 'boolean',
        'grace_months'              => 'integer',
        'end_of_period_cutoff_days' => 'integer',
        'effective_from'            => 'date',
        'effective_to'              => 'date',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
