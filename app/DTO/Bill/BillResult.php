<?php

namespace App\DTO\Bill;
use App\Services\Bill\TransitCalculator;


class BillResult
{
    public function __construct(
        public float $niabatPrice,
        public float $differencePrice,
        public float $renewablePrice,
        public float $powerPlantFuelPrice,
        public float $reactivePrice,
        public float $abuseOfPowerPrice,
        public float $abonmanPrice,
        public float $transitPrice,
        public float $unUsedPurchaseDeduction,
        public float $chargePrice,
        public float $taxPrice,
        public float $debt,
        public float $adjustment,
        public array $details,
        public mixed $rate,
        public mixed $consum,
        public mixed $purchases,
        public mixed $reactive,
        public mixed $loadFactor,
        public mixed $customer = null,
        public ?TransitCalculator $transit = null
    ) {}

    /**
     * مبلغ مالیات ترانزیت
     */
    public function transitTax(): float
    {
        return $this->transit ? $this->transit->tax() : 0.0;
    }

    /**
     * کل بهای پرداختی ترانزیت (خالص + مالیات + تعدیلات)
     */
    public function transitTotalPrice(): float
    {
        return $this->transit ? $this->transit->totalPrice() : $this->transitPrice;
    }

    // =========================================================================
    // ۱. مبالغ مالی صورتحساب
    // =========================================================================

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

    public function transitPriceWithTax(): float
    {
        $taxPercent = (float) ($this->rate?->rate['tax_percent'] ?? 10);
        return round($this->transitPrice * (1 + ($taxPercent / 100)));
    }

    public function hasRenewablePurchase(): bool
    {
        if (!$this->purchases) {
            return false;
        }

        if (method_exists($this->purchases, 'renewable')) {
            $renewable = $this->purchases->renewable();
            return method_exists($renewable, 'total') ? $renewable->total() > 0 : false;
        }

        return false;
    }

    // =========================================================================
    // ۲. توان، دیماند و ضریب بار (خوانش مستقیم از LoadFactor)
    // =========================================================================

    public function totalActiveConsumption(): float
    {
        return $this->loadFactor?->totalActive()
            ?? $this->reactive?->activeConsumption()
            ?? (float) ($this->consum?->total_consum ?? 0);
    }

    /**
     * قدرت مجاز قراردادی مشترک (kW)
     */
    public function contractPower(): float
    {
        return (float) (
            $this->consum?->contractPower
            ?? $this->consum?->contract_demand
            ?? $this->customer?->contracted_demand
            ?? $this->customer?->demand
            ?? $this->details['contract_demand']
            ?? 0
        );
    }

    /**
     * دیماند ماکزیمم قرائت‌شده در دوره (kW)
     */
    public function maxDemand(): float
    {
        if ($this->loadFactor) {
            $demand = $this->loadFactor->maxDemand();
            if ($demand > 0) return $demand;
        }

        return (float) (
            $this->consum?->use_power
            ?? $this->consum?->demand
            ?? $this->consum?->max_demand
            ?? 0
        );
    }

    public function excessDemand(): float
    {
        return max(0.0, $this->maxDemand() - $this->contractPower());
    }

    public function hasDemandAbuse(): bool
    {
        return $this->abuseOfPowerPrice > 0
            || ($this->contractPower() > 0 && $this->maxDemand() > $this->contractPower());
    }

    /**
     * خوانش مستقیم درصد ضریب بار از کلاس LoadFactor
     */
    public function loadFactor(): float
    {
        return $this->loadFactor?->percentage() ?? 0.0;
    }

    /**
     * دریافت کل اطلاعات و تحلیل‌های ضریب بار از کلاس LoadFactor
     */
    public function loadFactorSummary(): array
    {
        return $this->loadFactor?->summary() ?? [];
    }

    // =========================================================================
    // ۳. توان راکتیو و ضریب توان (خوانش مستقیم از Reactive)
    // =========================================================================

    public function reactiveKvarh(): float
    {
        return $this->reactive?->reactiveConsumption()
            ?? (float) ($this->consum?->reactive ?? 0);
    }

    /**
     * خوانش ضریب توان از کلاس Reactive
     */
    public function cosPhi(): float
    {
        return $this->reactive?->powerFactor() ?? 1.0;
    }

    public function isReactiveHealthy(): bool
    {
        return $this->reactive?->isHealthy() ?? ($this->reactivePrice <= 0);
    }

    public function maxAllowedReactive(): float
    {
        return $this->reactive?->maxReactiveForThreshold() ?? 0.0;
    }

    public function excessReactive(): float
    {
        return $this->reactive?->excessReactive() ?? 0.0;
    }

    public function reactiveSummary(): array
    {
        return $this->reactive?->summary() ?? [];
    }

    // =========================================================================
    // ۴. خروجی آرایه
    // =========================================================================

    public function toArray(): array
    {
        return [
            'niabat'              => round($this->niabatPrice),
            'difference'          => round($this->differencePrice),
            'renewable_made16'    => round($this->renewablePrice),
            'power_plant_fuel'    => round($this->powerPlantFuelPrice),
            'reactive'            => round($this->reactivePrice),
            'abuse_of_power'      => round($this->abuseOfPowerPrice),
            'abonman'             => round($this->abonmanPrice),
            'transit'             => round($this->transitPrice),
            'transit_with_tax'    => round($this->transitPriceWithTax()),
            'unused_deduction'    => round($this->unUsedPurchaseDeduction),
            'charge'              => round($this->chargePrice),
            'tax'                 => round($this->taxPrice),
            'debt'                => round($this->debt),
            'adjustment'          => round($this->adjustment),
            'current_period'      => round($this->currentPeriodTotal()),
            'total_payable'       => round($this->totalPrice()),
            'total_active_kwh'    => round($this->totalActiveConsumption()),
            'max_demand'          => $this->maxDemand(),
            'contract_power'      => $this->contractPower(),
            'excess_demand'       => $this->excessDemand(),
            'has_demand_abuse'    => $this->hasDemandAbuse(),
            'cos_phi'             => $this->cosPhi(),
            'load_factor'         => $this->loadFactor(),
            'load_factor_summary' => $this->loadFactorSummary(),
            'reactive_summary'    => $this->reactiveSummary(),
            'details'             => $this->details,
        ];
    }
}
