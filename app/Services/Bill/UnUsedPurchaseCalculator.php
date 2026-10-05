<?php

namespace App\Services\Bill;

use App\ValueObjects\ConsumData;

class UnUsedPurchaseCalculator
{
    public function __construct(
        protected Rate $rate,
        protected ConsumData $consum,
        protected PurchasesBag $purchases
    ) {}

    /**
     * مجموع انرژی خریداری‌شده در ۴ بازه به صورت داینامیک
     */
    public function totalPurchased(): array
    {
        return $this->purchases->totalByPeriod();
    }

    public function totalAllPurchased(): float
    {
        return $this->purchases->totalKWh();
    }

    /**
     * انرژی مازاد/استفاده‌نشده در هر بازه (kWh)
     */
    public function unUsed(): array
    {
        $purchased = $this->totalPurchased();

        return [
            'mid'    => max($purchased['mid'] - $this->consum->mid, 0),
            'peak'   => max($purchased['peak'] - $this->consum->peak, 0),
            'low'    => max($purchased['low'] - $this->consum->low, 0),
            'friday' => max($purchased['friday'] - $this->consum->friday, 0),
        ];
    }

    public function totalUnUsed(): float
    {
        return array_sum($this->unUsed());
    }

    /**
     * بهای انرژی استفاده‌نشده (بستانکاری با ضریب ۷۵٪ تابلوی اول بورس)
     */
    public function unUsedPrice(): array
    {
        $unused = $this->unUsed();
        $unUsedRates = $this->rate->unUsedRate();

        return [
            'mid'    => $unused['mid'] * $unUsedRates['mid'],
            'peak'   => $unused['peak'] * $unUsedRates['peak'],
            'low'    => $unused['low'] * $unUsedRates['low'],
            'friday' => $unused['friday'] * $unUsedRates['friday'],
        ];
    }

    public function totalUnUsedPrice(): float
    {
        return array_sum($this->unUsedPrice());
    }

    /**
     * انرژی استفاده‌شده و پوشش داده‌شده توسط خریدها (kWh)
     */
    public function used(): array
    {
        $purchased = $this->totalPurchased();

        return [
            'mid'    => min($this->consum->mid, $purchased['mid']),
            'peak'   => min($this->consum->peak, $purchased['peak']),
            'low'    => min($this->consum->low, $purchased['low']),
            'friday' => min($this->consum->friday, $purchased['friday']),
        ];
    }

    public function totalUsed(): float
    {
        return array_sum($this->used());
    }

    public function totalUsedPercent(): float
    {
        $totalPurchased = $this->totalAllPurchased();

        return $totalPurchased > 0 ? (($this->totalUsed() / $totalPurchased) * 100) : 0;
    }
}
