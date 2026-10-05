<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficialBillItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'official_bill_id',
        'key_name',
        'title',
        'category',
        'amount',
        'unit',
    ];

    protected $casts = [
        'amount' => 'decimal:3',
    ];

    public function officialBill(): BelongsTo
    {
        return $this->belongsTo(OfficialBill::class);
    }
}
