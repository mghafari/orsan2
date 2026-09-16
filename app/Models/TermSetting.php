<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TermSetting extends Model
{
    protected $fillable = [
        'name',
        'key_name',
        'status'
    ];

    const ACTIVE_STATUS = 1;
    const DEACTIVE_STATUS = -1;

    const STATUS_TITLE = [
        self::ACTIVE_STATUS => 'فعال',
        self::DEACTIVE_STATUS => 'غیرفعال'
    ];

    public function periodTerms()
    {
        return $this->hasMany(PeriodTerm::class);
    }
}
