<?php

namespace App\Services\Bill;

use App\Models\OfficialBill;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Consum
{
    protected $rate;
    protected $consum;
    protected $year;
    protected $month;

    public function __construct($rate, $consum, $year = 0, $month = 0)
    {
        $this->consum = $consum;
        $this->rate   = $rate;
        $this->year   = $year;
        $this->month  = $month;
    }

    public function getConsum()
    {
        if ($this->year == 0 && $this->month == 0 && isset($this->consum)) {
            return $this->consum;
        }

        return $this->consum;
    }

    public function avgInPeriods(): array
    {
        $period      = [];
        $hours       = $this->rate->periodsHours();
        $dayCount    = (float) $this->rate->dayCount();
        $fridayCount = (float) $this->rate->fridaysCount();

        $midHours    = $dayCount * ($hours['mid'] ?? 0) * 1000;
        $peakHours   = ($dayCount - $fridayCount) * ($hours['peak'] ?? 0) * 1000;
        $lowHours    = $dayCount * ($hours['low'] ?? 0) * 1000;
        $fridayHours = $fridayCount * ($hours['peak'] ?? 0) * 1000;

        $period['mid']    = $midHours > 0 ? round(($this->consum->mid ?? 0) / $midHours, 2) : 0;
        $period['peak']   = $peakHours > 0 ? round(($this->consum->peak ?? 0) / $peakHours, 2) : 0;
        $period['low']    = $lowHours > 0 ? round(($this->consum->low ?? 0) / $lowHours, 2) : 0;
        $period['friday'] = $fridayHours > 0 ? round(($this->consum->friday ?? 0) / $fridayHours, 2) : 0;

        return $period;
    }

    public function avgTotal()
    {
        if (method_exists($this->consum, 'averageMWhPerHour')) {
            return $this->consum->averageMWhPerHour($this->rate->dayCount());
        }

        return 0;
    }

    /**
     * ارجاع به رابطه تمام قبوض رسمی در مدل اصلی
     */
    public function officialBills()
    {
        return method_exists($this->consum, 'officialBills')
            ? $this->consum->officialBills()
            : OfficialBill::where('consumption_id', $this->consum?->id ?? 0);
    }

    /**
     * ارجاع به صورتحساب رسمی انرژی در مدل اصلی
     */
    public function officialEnergyBill()
    {
        return method_exists($this->consum, 'officialEnergyBill')
            ? $this->consum->officialEnergyBill()
            : OfficialBill::where('consumption_id', $this->consum?->id ?? 0)->where('bill_type', 'energy');
    }

    /**
     * ارجاع به صورتحساب رسمی ترانزیت در مدل اصلی
     */
    public function officialTransitBill()
    {
        return method_exists($this->consum, 'officialTransitBill')
            ? $this->consum->officialTransitBill()
            : OfficialBill::where('consumption_id', $this->consum?->id ?? 0)->where('bill_type', 'transit');
    }

    /**
     * ارجاع پراپرتی‌های تعریف‌نشده به مدل اصلی مصرف
     */
    public function __get(string $name)
    {
        return $this->consum?->{$name} ?? null;
    }
}
