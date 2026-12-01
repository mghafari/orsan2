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

    /**
     * میزان انرژی مصرف‌شده از محل خریدهای معاف از سوخت نیروگاهی (kWh)
     */
    public function exemptKWh(): float
    {
        return $this->purchases->exemptFromFuel($this->consum);
    }

    /**
     * میزان انرژی مشمول دریافت هزینه سوخت نیروگاهی (kWh)
     */
    public function billableKWh(): float
    {
        return max(0.0, $this->consum->total() - $this->exemptKWh());
    }

    /**
     * مبلغ نهایی هزینه سوخت نیروگاهی (ریال)
     */
    public function totalPrice(): float
    {
        return $this->billableKWh() * $this->rate->powerPlantFuel();
    }
}
