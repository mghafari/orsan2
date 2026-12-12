<?php

namespace App\Services\Bill;

class TransitCalculator
{
    protected float $taxPercent;
    public float $transitRate;
    protected mixed $consumption;
    protected int $dayCount;

    public function __construct(mixed $rate, mixed $consumption)
    {
        $this->taxPercent   = (float) ($rate->rate['tax_percent'] ?? 10);
        $this->transitRate  = (float) $rate->transitRate();
        $this->consumption  = $consumption;
        $this->dayCount     = (int) $rate->dayCount();
    }

    /**
     * بهای خالص ترانزیت دوره جاری (ریال)
     */
    public function price(): float
    {
        return (float) ($this->rate() * $this->amountCalculate());
    }

    /**
     * مبنای محاسبه کیلووات مشمول ترانزیت
     */
    public function amountCalculate(): float
    {
        $contractPower = (float) ($this->consumption->contractPower ?? 0);
        $usePower      = (float) ($this->consumption->usePower ?? 0);

        if ($contractPower < 5000) {
            return $usePower;
        }

        return max($contractPower, $usePower);
    }

    /**
     * نرخ روزانه تعدیل‌شده ترانزیت بر حسب تعداد روزهای دوره
     */
    public function rate(): float
    {
        if ($this->dayCount !== 30 && $this->dayCount > 0) {
            return ($this->transitRate * $this->dayCount) / 30;
        }

        return $this->transitRate;
    }

    /**
     * مبلغ تعدیلات فاکتور ترانزیت (ریال)
     */
    public function adjustment(): float
    {
        return (float) ($this->consumption->transit_adjustment ?? 0);
    }

    /**
     * مالیات بر ارزش افزوده و عوارض ترانزیت (۱۰٪)
     * با احتساب شمول تعدیل در صورت فعال بودن adjustment_type
     */
    public function tax(): float
    {
        $base = $this->price();

        if ((int) ($this->consumption->adjustment_type ?? 0) === 1) {
            $base += $this->adjustment();

        }

        return round(($this->taxPercent / 100) * max(0, $base));
    }

    /**
     * کل مبلغ قابل پرداخت فاکتور ترانزیت (خالص + مالیات + تعدیلات + بدهی قبلی ترانزیت)
     */
    public function totalPrice(): float
    {
        $extras = $this->consumption instanceof \App\ValueObjects\ConsumData ? $this->consumption->extraTotal('transit') : 0;
        return (float) ($this->price() + $this->tax() + $this->adjustment() + ($this->consumption->transit_debt ?? 0) + $extras);
    }

    /**
     * درصد مالیات اعمال‌شده
     */
    public function taxPercent(): float
    {
        return $this->taxPercent;
    }
}
