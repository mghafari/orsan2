<?php

namespace App\Services\Bill;

class Charge
{
    public function __construct(
        protected object $consumption,
        protected object $rate,
        protected object $niabat,
        protected object $difference,
        protected object $renewable,
        protected object $abuse,
        protected object $reactive,
        protected object $transit,
        protected object $powerPlantFuel
    ) {}

    public function totalPrice(): float
    {
        $niabat = $this->niabat->priceWithoutPurchases();

        // کسر سهم درصد ماده ۱۶ از مابه‌التفاوت بدون خرید
        $made16Percent = (int) $this->rate->made16Percent();
        $made16Factor = (100 - $made16Percent) / 100;
        $difference = $this->difference->totalPriceWithoutPurchases() * $made16Factor;

        $renewable = $this->renewable->renewablePriceWithoutPurchase();
        $reactive = $this->reactive->totalPrice();
        $abuse = $this->abuse->totalPrice();
        $transit = $this->transit->price();
        $powerPlantFuel = $this->powerPlantFuel->totalPrice();


        $adjustment = 0;
        if ((int) ($this->consumption->adjustment_type ?? 0) === 1) {
            $adjustment = (float) (($this->consumption->adjustment +$this->consumption->transit_adjustment) ?? 0);
        }


        $chargeBase = array_sum($niabat)
            + $difference
            + $renewable
            + $transit
            + $abuse
            + $reactive
            + $powerPlantFuel
            + $adjustment;

        return $chargeBase / 10;
    }
}
