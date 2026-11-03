<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfficialBill extends Model
{
    use HasFactory;

    protected $table = 'official_bills';

    protected $fillable = [
        'consumption_id',
        'bill_type',
        'customer_id',
        'period_id',
        'bill_serial',
        'total_amount',
        'file_path',
        'raw_ai_payload',
    ];

    protected $casts = [
        'raw_ai_payload' => 'array',
        'total_amount'   => 'float',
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
        return $this->hasMany(OfficialBillItem::class, 'official_bill_id');
    }
}
