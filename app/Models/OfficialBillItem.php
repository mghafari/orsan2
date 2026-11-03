<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficialBillItem extends Model
{
    use HasFactory;

    protected $table = 'official_bill_items';

    protected $fillable = [
        'official_bill_id',
        'key_name',
        'title',
        'amount',
        'description',
    ];

    protected $casts = [
        'amount' => 'float',
    ];

    public function officialBill(): BelongsTo
    {
        return $this->belongsTo(OfficialBill::class, 'official_bill_id');
    }
}
