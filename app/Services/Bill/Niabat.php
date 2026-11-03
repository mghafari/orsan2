<?php

namespace App\Services\Bill;

use App\ValueObjects\ConsumData; // <--- این خط باید اضافه شود

class Niabat
{
    public function __construct(
        protected Rate $rate,
        protected ConsumData $consum,
        protected PurchasesBag $purchases
    ) {}

    public function amount(): array
    {
        $deductions = $this->purchases->forNiabatDeduction();


        return [
            'mid'    => max($this->consum->mid    - $deductions['mid'], 0),
            'peak'   => max($this->consum->peak   - $deductions['peak'], 0),
            'low'    => max($this->consum->low    - $deductions['low'], 0),
            'friday' => max($this->consum->friday - $deductions['friday'], 0),
        ];
    }

    public function price(): array
    {
        $amounts = $this->amount();
        $rates   = $this->rate->niabatRate();

        return [
            'mid'    => $amounts['mid']    * $rates['mid'],
            'peak'   => $amounts['peak']   * $rates['peak'],
            'low'    => $amounts['low']    * $rates['low'],
            'friday' => $amounts['friday'] * $rates['peak'],
        ];
    }

    public function totalPrice(): float
    {
        return array_sum($this->price());
    }

    public function priceWithoutPurchases(): array
    {
        $rates  = $this->rate->niabatRate();
        $factor = (100 - $this->rate->made16Percent()) / 100;

        return [
            'mid'    => $this->consum->mid    * $factor * $rates['mid'],
            'peak'   => $this->consum->peak   * $factor * $rates['peak'],
            'low'    => $this->consum->low    * $factor * $rates['low'],
            'friday' => $this->consum->friday * $factor * $rates['peak'],
        ];
    }
}
