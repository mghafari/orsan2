<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'address',
        'tariff_id', // جایگزین type_id شد
        'contracted_demand',
        'voltage_level',
        'meter_number',
        'bill_identifier',
        'payment_identifier',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'customer_user');
    }

    // ارتباط با مدل تعرفه (Tariff)
    public function tariff()
    {
        return $this->belongsTo(Tariff::class);
    }
}
