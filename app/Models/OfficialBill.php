<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfficialBill extends Model
{
    use HasFactory;

    protected $fillable = [
        'consumption_id',
        'customer_id',
        'period_id',
        'bill_serial',
        'file_path',
        'total_amount',
        'raw_ai_payload',
    ];

    protected $casts = [
        'total_amount' => 'decimal:0',
        'raw_ai_payload' => 'array',
    ];

    public function consumption(): BelongsTo
    {
        return $this->belongsTo(Consumption::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OfficialBillItem::class);
    }
}
