<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerGroup extends Model
{
    protected $fillable = [
        'name',
        'priority'
    ];

    // اضافه کردن رابطه چند-به-چند با مدل Customer
    public function customers()
    {
        return $this->belongsToMany(Customer::class, 'customer_customer_group');
    }
}
