<?php

namespace App\DTO\Bill;

use App\Services\Bill\PurchasesBag;
use App\Services\Bill\Rate;
use App\ValueObjects\ConsumData;

class BillResult
{
    public function __construct(
        public readonly float $niabatPrice,
        public readonly float $differencePrice,
        public readonly float $renewablePrice,
        public readonly float $powerPlantFuelPrice,
        public readonly float $reactivePrice,
        public readonly float $abuseOfPowerPrice,
        public readonly float $abonmanPrice,
        public readonly float $transitPrice,
        public readonly float $unUsedPurchaseDeduction,
        public readonly float $chargePrice,
        public readonly float $taxPrice,
        public readonly float $debt,
        public readonly float $adjustment,
        public readonly array $details = [],
        public readonly ?Rate $rate = null,
        public readonly ?ConsumData $consum = null,
        public readonly ?PurchasesBag $purchases = null
    ) {}

    public function currentPeriodTotal(): float
    {
        return $this->niabatPrice
            + $this->differencePrice
            + $this->renewablePrice
            + $this->powerPlantFuelPrice
            + $this->reactivePrice
            + $this->abuseOfPowerPrice
            + $this->abonmanPrice
            + $this->chargePrice
            - $this->unUsedPurchaseDeduction
            + $this->taxPrice;
    }

    public function totalPrice(): float
    {
        return $this->currentPeriodTotal() + $this->debt + $this->adjustment;
    }

    public function toArray(): array
    {
        return [
            'niabat'             => round($this->niabatPrice),
            'difference'         => round($this->differencePrice),
            'renewable_made16'   => round($this->renewablePrice),
            'power_plant_fuel'   => round($this->powerPlantFuelPrice),
            'reactive'           => round($this->reactivePrice),
            'abuse_of_power'     => round($this->abuseOfPowerPrice),
            'abonman'            => round($this->abonmanPrice),
            'transit'            => round($this->transitPrice),
            'unused_deduction'   => round($this->unUsedPurchaseDeduction),
            'charge'             => round($this->chargePrice),
            'tax'                => round($this->taxPrice),
            'debt'               => round($this->debt),
            'adjustment'         => round($this->adjustment),
            'current_period'     => round($this->currentPeriodTotal()),
            'total_payable'      => round($this->totalPrice()),
            'details'            => $this->details,
        ];
    }
}
