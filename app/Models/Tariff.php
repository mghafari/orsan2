<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tariff extends Model
{
    protected $fillable = [
        'code',
        'name',
        'eca_coefficient',
    ];

    // ارتباط با مشترکین (یک تعرفه می‌تواند متعلق به چندین مشترک باشد)
    public function customers()
    {
        return $this->hasMany(Customer::class);
    }
}
