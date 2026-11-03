<?php

namespace App\Services\Bill;

use App\Models\OfficialBill;


class Consum
{
    /**
     * Create a new class instance.
     */
    protected  $rate;
    protected $consum;
    protected $year;
    protected $month;
    public function __construct($rate , $consum , $year=0, $month=0)
    {
        $this->consum=$consum;
        $this->rate=$rate;
        $this->year=$year;
        $this->month=$month;
        //
    }
    public function getConsum()
    {
        if($this->year==0 and $this->month==0 and isset($this->consum))
        {
            return $this->consum;
        }

    }

    public function avgInPeriods()
    {
        $period=[];
        $hours=$this->rate->periodsHours();
        $dayCount=$this->rate->dayCount() ;
        $fridayCount=$this->rate->fridaysCount() ;
        $period['mid']=round(($this->consum->mid)/($dayCount*$hours['mid']*1000),2);
        $period['peak']=round(($this->consum->peak)/(($dayCount-$fridayCount)*$hours['peak']*1000),2);
        $period['low']=round(($this->consum->low)/($dayCount*$hours['low']*1000),2);
        $period['friday']=round(($this->consum->friday)/($fridayCount*$hours['peak']*1000),2);

        return $period;

    }
    public function avgTotal()
    {
        return $this->consum->averageMWhPerHour($this->rate->dayCount());
    }
    public function officialBills(): HasMany
    {
        return $this->hasMany(OfficialBill::class, 'consumption_id');
    }

    /**
     * صورتحساب رسمی برق/انرژی
     */
    public function officialEnergyBill(): HasOne
    {
        return $this->hasOne(OfficialBill::class, 'consumption_id')
            ->where('bill_type', 'energy');
    }

    /**
     * صورتحساب رسمی ترانزیت
     */
    public function officialTransitBill(): HasOne
    {
        return $this->hasOne(OfficialBill::class, 'consumption_id')
            ->where('bill_type', 'transit');
    }

}
