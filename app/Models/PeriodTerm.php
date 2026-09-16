<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodTerm extends Model
{
    protected $fillable = [
        'period_id',
        'customer_group_id',
        'term_setting_id',
        'value'
    ];

    public function period()
    {
        return $this->belongsTo(Period::class);
    }

    public function customerGroup()
    {
        return $this->belongsTo(CustomerGroup::class);
    }

    public function termSetting()
    {
        return $this->belongsTo(TermSetting::class);
    }
}
