<?php

namespace App\Services\Report;

use App\DTO\Bill\BillResult;

class CostPerKW
{
    protected BillResult $bill;
    private ?float $cachedCost = null;
    private ?array $cachedPercentages = null;

    public function __construct(BillResult $bill)
    {
        $this->bill = $bill;
    }

    /**
     * محاسبه هزینه تمام‌شده به ازای هر کیلووات‌‌ساعت (ریال/kWh)
     */
    public function cost(): float|int
    {
        if ($this->cachedCost !== null) {
            return $this->cachedCost;
        }

        $consum = $this->bill->consum?->total() ?? 0;

        if ($consum <= 0) {
            return $this->cachedCost = 0;
        }

        // همان مبالغ گرد شده و قابل مشاهده در جدول هزینه‌ها مبنای بهای هر kWh هستند.
        $totalCost = array_sum($this->getAllCosts());

        return $this->cachedCost = round($totalCost / $consum, 1);
    }

    /**
     * نام مستعار جهت سازگاری با ویو
     */
    public function calculate(): float|int
    {
        return $this->cost();
    }

    /**
     * محاسبه درصد و مبلغ هر بخش از کل هزینه‌ها
     */
    public function percent(): array
    {
        if ($this->cachedPercentages !== null) {
            return $this->cachedPercentages;
        }

        $allCosts   = $this->getAllCosts();
        $grandTotal = array_sum($allCosts);

        if ($grandTotal <= 0) {
            return $this->cachedPercentages = $this->getEmptyPercentages();
        }

        $result = [];
        foreach ($allCosts as $key => $cost) {
            $percentage = round((($cost / $grandTotal) * 100), 2);

            $result[$key] = [
                'price'   => $cost,
                'percent' => $percentage,
            ];
        }

        return $this->cachedPercentages = $result;
    }

    /**
     * تفکیک مبالغ بخش‌های مختلف هزینه
     */
    public function getAllCosts(): array
    {
        $purchases = $this->bill->purchases;

        return [
            'هزینه دوره بدون بدهی و تعدیلات' => $this->currentPeriodCostExcludingAdjustments(),
            'ترانزیت'               => $this->getAdditionalTransitCost(),
            'خرید بورس'             => round($purchases?->bourse()->cost() ?? 0),
            'خرید دوجانبه'          => round($purchases?->bilateral()->cost() ?? 0),
            'خرید بورس سبز (تابلوی سبز)' => round($purchases?->greenBourse()->cost() ?? 0),
            'تجدیدپذیر تحت مالکیت سرمایه‌گذار' => round($purchases?->renewableInvestor()->cost() ?? 0),
            'تجدیدپذیر غیرتحت مالکیت سرمایه‌گذار' => round($purchases?->renewableNonOwned()->cost() ?? 0),
            'خرید تابلوی برق آزاد'  => round($purchases?->freeBoard()->cost() ?? 0),
            'خرید برق تضمینی'       => round($purchases?->guaranteed()->cost() ?? 0),
            'خرید نیروگاه مقیاس کوچک' => round($purchases?->smallScale()->cost() ?? 0),
            'خرید بدون‌قطع'          => round($purchases?->dontCutOff()->cost() ?? 0),
            'خرید گواهی صرفه‌جویی' => round($purchases?->energySaving()->cost() ?? 0),
        ];
    }

    /**
     * مبلغ پایه قبض دوره را برای بهای تمام‌شده، بدون اثر مالیاتی/عوارض تعدیلات برمی‌گرداند.
     * خود currentPeriodTotal بدهی و مبلغ تعدیل را اضافه نمی‌کند، اما BillEngine اثر
     * تعدیل را در عوارض و مالیات وارد می‌کند؛ این اثر هم باید از شاخص بهای انرژی حذف شود.
     */
    private function currentPeriodCostExcludingAdjustments(): float
    {
        $consumption = $this->bill->consum;

        if (!$consumption || (int) ($consumption->adjustment_type ?? 0) !== 1) {
            return round($this->bill->currentPeriodTotal());
        }

        $adjustment        = (float) ($consumption->adjustment ?? 0);
        $transitAdjustment = (float) ($consumption->transit_adjustment ?? 0);

        // Charge بابت مجموع تعدیل برق و ترانزیت، ۱۰٪ عوارض محاسبه می‌کند.
        $chargeImpact = ($adjustment + $transitAdjustment) / 10;

        // TaxCalculator برای تعدیل برق مالیات می‌گیرد؛ در قبض تجمیعی تعدیل ترانزیت هم مشمول است.
        $taxableAdjustment = $adjustment + ($this->bill->isUnifiedBill() ? $transitAdjustment : 0);
        $taxImpact         = $taxableAdjustment * 0.10;

        return round($this->bill->currentPeriodTotal() - $chargeImpact - $taxImpact);
    }

    /**
     * هزینه ترانزیت همراه با مالیات بر ارزش افزوده
     */
    public function getTransitCostWithTax(): float
    {
        $taxPercent = (float) ($this->bill->rate?->rate['tax_percent'] ?? 10);
        return round($this->bill->transitPrice * (1 + ($taxPercent / 100)));
    }

    /**
     * مبلغ ترانزیتی که جداگانه باید به هزینه دوره اضافه شود.
     * در قبض تجمیعی ترانزیت و مالیات آن از قبل در جمع قبض دوره محاسبه شده‌اند.
     */
    private function getAdditionalTransitCost(): float
    {
        return $this->bill->isUnifiedBill() ? 0.0 : $this->getTransitCostWithTax();
    }

    private function getEmptyPercentages(): array
    {
        $result = [];
        foreach (array_keys($this->getAllCosts()) as $key) {
            $result[$key] = [
                'price'   => 0,
                'percent' => 0,
            ];
        }

        return $result;
    }

    public function clearCache(): void
    {
        $this->cachedCost = null;
        $this->cachedPercentages = null;
    }
}
