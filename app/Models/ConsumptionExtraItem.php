<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsumptionExtraItem extends Model
{
    protected $fillable = ['bill_type', 'title', 'amount', 'source_key'];
    protected $casts = ['amount' => 'integer'];
}
