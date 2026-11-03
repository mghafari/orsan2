<?php

namespace App\Services\Bill;

class TaxCalculator
{
    public function __construct(
        protected object $niabat,
        protected object $difference,
        protected object $renewable,
        protected object $powerPlantFuel,
        protected object $reactive,
        protected object $abuse,
        protected float|int $abonman,
        protected object $unUsedPurchase,
        protected object $consum
    ) {}

    public function totalPrice(): float
    {
        $adjustment = 0;
        if ((int) ($this->consum->adjustment_type ?? 0) === 1) {
            $adjustment = (float) ($this->consum->adjustment ?? 0);
        }

        $taxBase = $this->niabat->totalPrice()
            + $this->difference->totalPrice()
            + $this->renewable->totalPrice()
            + $this->powerPlantFuel->totalPrice()
            + $this->reactive->totalPrice()
            + $this->abuse->totalPrice()
            + $this->abonman
            + $adjustment
            - $this->unUsedPurchase->totalUnUsedPrice();

        return $taxBase / 10;
    }
}
