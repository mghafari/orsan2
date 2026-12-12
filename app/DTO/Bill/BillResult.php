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
        public ?TransitCalculator $transit = null,
        public float $article3Arrears = 0.0
    ) {}

    /**
     * بررسی یکجا بودن صورتحساب انرژی و ترانزیت (۱: مجزا، ۲: یکجا/تجمیعی)
     */
    public function isUnifiedBill(): bool
    {
        $structureType = $this->consum?->billing_structure_type
            ?? $this->consum?->billingStructureType
            ?? ($this->details['is_unified_bill'] ?? false ? 2 : 1);

        return (int) $structureType === 2;
    }

    /**
     * مبلغ مالیات ترانزیت
     */
    public function transitTax(): float
    {
        return $this->transit ? $this->transit->tax() : 0.0;
    }

    /**
     * مبلغ تعدیلات فاکتور ترانزیت
     */
    public function transitAdjustment(): float
    {
        return $this->transit
            ? $this->transit->adjustment()
            : (float) ($this->consum?->transit_adjustment ?? 0.0);
    }

    /**
     * کل بهای پرداختی ترانزیت (خالص + مالیات + تعدیلات + بدهی قبلی ترانزیت)
     */
    public function transitTotalPrice(): float
    {
        return $this->transit ? $this->transit->totalPrice() : $this->transitPrice + $this->transitDebt();
    }

    /**
     * معوقات ماده ۳ قانون مانع زدایی صنعت برق
     */
    public function article3Arrears(): float
    {
        if ($this->article3Arrears != 0.0) {
            return (float) $this->article3Arrears;
        }

        return (float) (
            $this->consum?->article3_arrears
            ?? $this->consum?->article3Arrears
            ?? 0.0
        );
    }

    // =========================================================================
    // ۱. مبالغ مالی صورتحساب
    // =========================================================================

    /**
     * جمع صورتحساب دوره جاری (مطابق ساختار توانیر: شامل تعدیل بهای برق دوره و بدون بدهی قبلی)
     */
    public function currentPeriodTotal(): float
    {
        $total = $this->niabatPrice
            + $this->differencePrice
            + $this->renewablePrice
            + $this->powerPlantFuelPrice
            + $this->reactivePrice
            + $this->abuseOfPowerPrice
            + $this->abonmanPrice
            + $this->chargePrice
            + $this->adjustment
            - $this->unUsedPurchaseDeduction
            + $this->taxPrice;

        // در صورتحساب یکجا (تجمیعی)، بهای خالص و تعدیلات ترانزیت در جمع دوره لحاظ می‌شود
        // (مالیات ترانزیت قبلاً در پایه مالیاتی taxPrice محاسبه شده است)
        if ($this->isUnifiedBill()) {
            $total += $this->transitPrice + $this->transitAdjustment();
        }

        return (float) $total;
    }

    /**
     * مبلغ کل قابل پرداخت صورتحساب (صورتحساب دوره جاری + بدهی قبلی + معوقات ماده ۳)
     */
    public function totalPrice(): float
    {
        $total = $this->currentPeriodTotal()
            + ($this->consum instanceof \App\ValueObjects\ConsumData ? $this->consum->extraTotal($this->isUnifiedBill() ? 'unified' : 'energy') : 0)
            + $this->debt
            + $this->article3Arrears()
            + ($this->isUnifiedBill() ? $this->transitDebt() : 0.0);

        return (float) $total;
    }

    public function transitPriceWithTax(): float
    {
        if ($this->transit) {
            return round($this->transit->price() + $this->transit->tax());
        }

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
        if ($this->loadFactor && method_exists($this->loadFactor, 'totalActive')) {
            return (float) $this->loadFactor->totalActive();
        }

        if ($this->reactive && method_exists($this->reactive, 'activeConsumption')) {
            return (float) $this->reactive->activeConsumption();
        }

        if ($this->consum && method_exists($this->consum, 'total')) {
            return (float) $this->consum->total();
        }

        return (float) ($this->consum?->total_consum ?? 0);
    }

    /**
     * قدرت مجاز قراردادی مشترک (kW)
     */
    public function contractPower(): float
    {
        return (float) (
            $this->consum?->contractPower
            ?? $this->consum?->contract_power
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
        if ($this->loadFactor && method_exists($this->loadFactor, 'maxDemand')) {
            $demand = $this->loadFactor->maxDemand();
            if ($demand > 0) {
                return (float) $demand;
            }
        }

        return (float) (
            $this->consum?->usePower
            ?? $this->consum?->use_power
            ?? $this->consum?->demand
            ?? $this->consum?->max_demand
            ?? 0
        );
    }

    public function excessDemand(): float
    {
        return max(0.0, $this->maxDemand() - $this->contractPower());
    }

    /** بررسی عبور دیماند از قدرت قراردادی، مستقل از اعمال جریمه */
    public function hasDemandAbuse(): bool
    {
        return $this->abuseOfPowerPrice > 0
            || ($this->contractPower() > 0 && $this->maxDemand() > $this->contractPower());
    }

    /** آیا مبلغ جریمه تجاوز از قدرت در صورتحساب محاسبه شده است؟ */
    public function hasDemandPenalty(): bool
    {
        return $this->abuseOfPowerPrice > 0;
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
            ?? (float) ($this->consum?->reactive ?? $this->consum?->reactive_use ?? 0);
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
            'is_unified_bill'     => $this->isUnifiedBill(),
            'niabat'              => round($this->niabatPrice),
            'difference'          => round($this->differencePrice),
            'renewable_made16'    => round($this->renewablePrice),
            'power_plant_fuel'    => round($this->powerPlantFuelPrice),
            'reactive'            => round($this->reactivePrice),
            'abuse_of_power'      => round($this->abuseOfPowerPrice),
            'abonman'             => round($this->abonmanPrice),
            'transit'             => round($this->transitPrice),
            'transit_tax'         => round($this->transitTax()),
            'transit_debt'        => round($this->transitDebt()),
            'transit_adjustment'  => round($this->transitAdjustment()),
            'transit_with_tax'    => round($this->transitPriceWithTax()),
            'transit_total'       => round($this->transitTotalPrice()),
            'unused_deduction'    => round($this->unUsedPurchaseDeduction),
            'charge'              => round($this->chargePrice),
            'tax'                 => round($this->taxPrice),
            'adjustment'          => round($this->adjustment),
            'current_period'      => round($this->currentPeriodTotal()),
            'article3_arrears'    => round($this->article3Arrears()),
            'debt'                => round($this->debt),
            'total_payable'       => round($this->totalPrice()),
            'total_active_kwh'    => round($this->totalActiveConsumption()),
            'max_demand'          => $this->maxDemand(),
            'contract_power'      => $this->contractPower(),
            'excess_demand'       => $this->excessDemand(),
            'has_demand_abuse'    => $this->hasDemandAbuse(),
            'has_demand_penalty'  => $this->hasDemandPenalty(),
            'cos_phi'             => $this->cosPhi(),
            'load_factor'         => $this->loadFactor(),
            'load_factor_summary' => $this->loadFactorSummary(),
            'reactive_summary'    => $this->reactiveSummary(),
            'details'             => $this->details,
        ];
    }
    public function transitDebt(): float
    {
        return (float) (
            $this->consum?->transit_debt
            ?? ($this->consum?->official_transit_bill['transit_debt'] ?? 0.0)
        );
    }
}
