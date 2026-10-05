<?php

namespace App\Services\Bill;

use App\ValueObjects\ConsumData;

class DifferenceCalculator
{
    public function __construct(
        protected Rate $rate,
        protected ConsumData $consum,
        protected PurchasesBag $purchases
    ) {}

    /**
     * میزان مصرف مشمول مابه‌التفاوت پس از کسر خریدهای معاف
     * (تجدیدپذیر، بدون‌قطع و گواهی صرفه‌جویی)
     */
    public function amount(): array
    {
        $exemptions = $this->purchases->exemptFromDifference();

        return [
            'mid'    => max($this->consum->mid    - $exemptions['mid'], 0),
            'peak'   => max($this->consum->peak   - $exemptions['peak'], 0),
            'low'    => max($this->consum->low    - $exemptions['low'], 0),
            'friday' => max($this->consum->friday - $exemptions['friday'], 0),
        ];
    }

    /**
     * کل مصرف کنتور بدون کسر هیچ‌یک از خریدها (جهت محاسبه پایه عوارض)
     */
    public function amountWithoutPurchases(): array
    {
        return [
            'mid'    => $this->consum->mid,
            'peak'   => $this->consum->peak,
            'low'    => $this->consum->low,
            'friday' => $this->consum->friday,
        ];
    }

    /**
     * مبلغ مابه‌التفاوت هر بازه زمانی (ریال)
     */
    public function price(): array
    {
        $rate   = $this->rate->differnceRate();
        $amount = $this->amount();

        return [
            'mid'    => $rate['mid']    * $amount['mid'],
            'peak'   => $rate['peak']   * $amount['peak'],
            'low'    => $rate['low']    * $amount['low'],
            'friday' => $rate['friday'] * $amount['friday'],
        ];
    }

    /**
     * مبلغ مابه‌التفاوت بدون کسر خریدها (ریال)
     */
    public function priceWithoutPurchases(): array
    {
        $rate   = $this->rate->differnceRate();
        $amount = $this->amountWithoutPurchases();

        return [
            'mid'    => $rate['mid']    * $amount['mid'],
            'peak'   => $rate['peak']   * $amount['peak'],
            'low'    => $rate['low']    * $amount['low'],
            'friday' => $rate['friday'] * $amount['friday'],
        ];
    }

    public function totalPrice(): float
    {
        return array_sum($this->price());
    }

    public function totalPriceWithoutPurchases(): float
    {
        return array_sum($this->priceWithoutPurchases());
    }
}
