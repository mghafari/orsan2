<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = [
        'name',
        'mobile',
        'sms_send_at',
        'sms_code',
    ];

    protected $hidden = [
        'remember_token',
    ];

    protected $casts = [
        'sms_send_at' => 'datetime',
    ];

    public function customers()
    {
        return $this->belongsToMany(Customer::class, 'customer_user');
    }
}
