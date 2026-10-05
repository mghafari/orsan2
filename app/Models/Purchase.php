<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Purchase extends Model
{
    protected $fillable = [
        'consumption_id',
        'type',
        'all_usage',
        'rate',
        'peak_usage',
        'peak_rate',
        'mid_usage',
        'mid_rate',
        'low_usage',
        'low_rate',
        'friday_usage',
        'friday_rate',
    ];

    const TYPE_BILATERAL  =1;
    const TYPE_BOURSE     = 2;
    const TYPE_GREEN_BOURSE = 3;
    const TYPE_GREEN_GENERATE = 4;
    const TYPE_DONT_CUTTOFF = 5;
    const TYPE_ENERGY_SAVING_CERTIFICATE = 6;



    const TYPE_TITLE = [
        self::TYPE_BILATERAL     => 'خرید دوجانبه',
        self::TYPE_BOURSE      => 'خرید بورس ',
        self::TYPE_GREEN_BOURSE  => 'خرید بورس سبز',
        self::TYPE_GREEN_GENERATE  =>  'تولید برق سبز',
        self::TYPE_DONT_CUTTOFF  => 'خرید برق قطع نشو',
        self::TYPE_ENERGY_SAVING_CERTIFICATE   => 'خرید گواهی صرفه جویی'
    ];


    public function consumption()
    {
        return $this->belongsTo(Consumption::class);
    }
}
