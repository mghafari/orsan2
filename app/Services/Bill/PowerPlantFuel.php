<?php

namespace App\Services\Bill;

use App\ValueObjects\ConsumData;

class PowerPlantFuel
{
    public function __construct(
        protected Rate $rate,
        protected ConsumData $consum,
        protected PurchasesBag $purchases
    ) {}

    public function totalPrice(): float
    {
        $exemptKWh = $this->purchases->exemptFromFuel();


        $billableKWh = max(0, $this->consum->total() - $exemptKWh);


        return $billableKWh * $this->rate->powerPlantFuel();
    }
}
