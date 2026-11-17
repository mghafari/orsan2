<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = [
        'name',
        'address',

        'contracted_demand',
        'voltage_level',
        'meter_number',
        'bill_identifier',
        'payment_identifier',
        'billing_structure_type'
    ];

    // رابطه جدید با گروه‌های مشترکین
    public function groups()
    {
        return $this->belongsToMany(CustomerGroup::class, 'customer_customer_group');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'customer_user');
    }

    public function customerGroups()
    {
        return $this->belongsToMany(CustomerGroup::class, 'customer_customer_group');
    }
    public function consumptions()
    {
        return $this->hasMany(Consumption::class, 'customer_id');
    }
}
