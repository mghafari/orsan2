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

        $totalPurchaseCost = $this->getTotalPurchaseCost();
        $totalPrice        = $this->bill->currentPeriodTotal() + $this->getTransitCostWithTax();
        $totalCost         = $totalPurchaseCost + $totalPrice;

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
            'هزینه صورتحساب دوره'   => round($this->bill->currentPeriodTotal()),
            'ترانزیت'               => $this->getTransitCostWithTax(),
            'خرید بورس'             => round($purchases?->bourse()->cost() ?? 0),
            'خرید دوجانبه'          => round($purchases?->bilateral()->cost() ?? 0),
            'خرید تجدیدپذیر'        => round($purchases?->renewable()->cost() ?? 0),
            'خرید بدون‌قطع'          => round($purchases?->dontCutOff()->cost() ?? 0),
            'خرید گواهی صرفه‌جویی' => round($purchases?->energySaving()->cost() ?? 0),
        ];
    }

    /**
     * مجموع بهای خریدهای انرژی با مالیات بر ارزش افزوده
     */
    private function getTotalPurchaseCost(): float|int
    {
        $purchases = $this->bill->purchases;
        if (!$purchases) {
            return 0;
        }

        return $purchases->bourse()->cost()
            + $purchases->bilateral()->cost()
            + $purchases->renewable()->cost()
            + $purchases->dontCutOff()->cost()
            + $purchases->energySaving()->cost();
    }

    /**
     * هزینه ترانزیت همراه با مالیات بر ارزش افزوده
     */
    public function getTransitCostWithTax(): float
    {
        $taxPercent = (float) ($this->bill->rate?->rate['tax_percent'] ?? 10);
        return round($this->bill->transitPrice * (1 + ($taxPercent / 100)));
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
