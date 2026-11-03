<?php

namespace App\Services\Bill;

use App\ValueObjects\ConsumData;

class Made16Calculator
{
    public function __construct(
        protected Rate $rate,
        protected ConsumData $consum,
        protected PurchasesBag $purchases
    ) {}

    public function calculatedAmount(): float
    {
        if ($this->consum->usePower < 1000) {
            return 0;
        }



        return max($this->amount() - $this->purchase(), 0);
    }

    public function amount(): float
    {
        if ($this->consum->usePower < 1000) {
            return 0;
        }

        return round(($this->consum->total() * ($this->rate->made16Percent() / 100)),2);
    }

    public function purchase(): float
    {
        return $this->purchases->renewable()->total();
    }

    public function totalPrice(): float
    {
        return $this->calculatedAmount() * $this->rate->renewableDiffRate();
    }

    public function renewablePriceWithoutPurchase(): float
    {
        return $this->amount() * $this->rate->renewableRate();
    }
}
