<?php

namespace App\Services\Report;

use App\DTO\Bill\BillResult;
use App\DTO\Bill\PurchaseProfitResult;
use App\Models\Purchase;
use App\Services\Bill\BillEngine;
use App\Services\Bill\PurchasesBag;
use App\Services\Bill\Rate;
use App\ValueObjects\ConsumData;
use App\ValueObjects\PurchaseData;

class PurchaseProfit
{
    public Rate $rate;
    public ConsumData $consum;
    public PurchasesBag $purchases;
    public ?BillResult $bill = null;

    protected ?BillResult $baseBillWithoutPurchases = null;
    protected array $singlePurchaseBills = [];

    public function __construct(
        Rate|BillResult $rateOrBill,
        ?ConsumData $consum = null,
        ?PurchasesBag $purchases = null,
        ?BillResult $bill = null
    ) {
        if ($rateOrBill instanceof BillResult) {
            $this->bill      = $rateOrBill;
            $this->rate      = $rateOrBill->rate;
            $this->consum    = $rateOrBill->consum;
            $this->purchases = $rateOrBill->purchases;
        } else {
            $this->rate      = $rateOrBill;
            $this->consum    = $consum;
            $this->purchases = $purchases;
            $this->bill      = $bill;
        }
    }

    /**
     * نتیجه تحلیلی سود یک نوع خرید خاص برای استفاده در جداول ویو
     */
    public function result(int|string $purchaseType): PurchaseProfitResult
    {
        $type = (int) $purchaseType;

        return new PurchaseProfitResult(
            amountPurchase:   $this->amountPurchase($type),
            rate:             $this->rate($type),
            totalBill:        $this->getActualBill()->totalPrice(),
            billWithPurchase: $this->billWithAPurchase($type)->totalPrice(),
            purchaseCost:     $this->cost($type),
            difference:       $this->calculateProfit($type),
            percent:          $this->benefitPercent($type)
        );
    }

    public function amountPurchase(int|string $purchaseType): float
    {
        return $this->purchases->getByType((int) $purchaseType)->total();
    }

    public function rate(int|string $purchaseType): array
    {
        $purchase = $this->purchases->getByType((int) $purchaseType);

        return [
            'rate'   => $purchase->rate,
            'mid'    => $purchase->rateMid ?? $purchase->rate,
            'low'    => $purchase->rateLow ?? $purchase->rate,
            'peak'   => $purchase->ratePeak ?? $purchase->rate,
            'friday' => $purchase->rateFriday ?? $purchase->rate,
        ];
    }

    public function cost(int|string $purchaseType): float
    {
        return $this->purchases->getByType((int) $purchaseType)->cost();
    }

    /**
     * کل هزینه پرداختی برای تمام خریدها (با مالیات ۱۰٪)
     */
    public function totalCost(): float
    {
        return (float) $this->purchases->rawItems()->sum(fn(PurchaseData $p) => $p->cost());
    }

    /**
     * هزینه خریدها به جز تابلوی سبز
     */
    public function totalCostWithoutRenewable(): float
    {
        $renewableType = defined(Purchase::class . '::TYPE_GREEN_BOURSE') ? Purchase::TYPE_GREEN_BOURSE : 3;

        return (float) $this->purchases->rawItems()
            ->reject(fn(PurchaseData $p) => $p->type === $renewableType)
            ->sum(fn(PurchaseData $p) => $p->cost());
    }

    /**
     * شبیه‌سازی صورتحساب در صورت عدم خرید (خرید صفر)
     */
    public function billWithoutAnyPurchase(): BillResult
    {
        if ($this->baseBillWithoutPurchases !== null) {
            return $this->baseBillWithoutPurchases;
        }

        $emptyBag = new PurchasesBag([]);
        $engine   = new BillEngine($this->rate, $this->consum, $emptyBag);

        return $this->baseBillWithoutPurchases = $engine->calculate();
    }

    /**
     * شبیه‌سازی صورتحساب در صورت داشتن فقط یک نوع قرارداد
     */
    public function billWithAPurchase(int|string $purchaseType): BillResult
    {
        $type = (int) $purchaseType;

        if (isset($this->singlePurchaseBills[$type])) {
            return $this->singlePurchaseBills[$type];
        }

        $single = $this->purchases->getByType($type);
        $bag    = new PurchasesBag($single->total() > 0 ? [$single] : []);
        $engine = new BillEngine($this->rate, $this->consum, $bag);

        return $this->singlePurchaseBills[$type] = $engine->calculate();
    }

    /**
     * سود خالص ریالی حاصل از یک قرارداد
     */
    public function calculateProfit(int|string $purchaseType): float
    {
        $type = (int) $purchaseType;
        if ($this->amountPurchase($type) <= 0) {
            return 0.0;
        }

        $base         = $this->billWithoutAnyPurchase();
        $withPurchase = $this->billWithAPurchase($type);
        $cost         = round($this->cost($type));

        return round($base->currentPeriodTotal()) - (round($withPurchase->currentPeriodTotal()) + $cost);
    }

    /**
     * درصد سود نسبت به کل صورتحساب بدون خرید
     */
    public function benefitPercent(int|string $purchaseType): float
    {
        $baseTotal = $this->billWithoutAnyPurchase()->currentPeriodTotal();
        if ($baseTotal <= 0) {
            return 0.0;
        }

        return round(($this->calculateProfit($purchaseType) / $baseTotal) * 100, 2);
    }

    /**
     * مجموع سود ریالی حاصل از تمامی خریدها
     */
    public function totalBenefitAmount(): float
    {
        $baseTotal   = $this->billWithoutAnyPurchase()->currentPeriodTotal();
        $actualTotal = $this->getActualBill()->currentPeriodTotal();

        return round($baseTotal - $this->totalCost() - $actualTotal);
    }

    public function totalProfit(): float
    {
        return $this->totalBenefitAmount();
    }

    public function totalBenefitPercent(): float
    {
        $baseTotal = $this->billWithoutAnyPurchase()->currentPeriodTotal();
        if ($baseTotal <= 0) {
            return 0.0;
        }

        return round(($this->totalBenefitAmount() / $baseTotal) * 100, 2);
    }

    /**
     * درصد صرفه‌جویی در انرژی پایه شبکه (نیابت)
     */
    public function electricPriceBenefitPercent(): float
    {
        $priceWithoutPurchase = $this->billWithoutAnyPurchase()->niabatPrice;
        if ($priceWithoutPurchase <= 0) {
            return 0.0;
        }

        $price = $this->getActualBill()->niabatPrice;
        $cost  = $this->totalCostWithoutRenewable();

        return round((1 - (($price + $cost) / $priceWithoutPurchase)) * 100, 2);
    }

    protected function getActualBill(): BillResult
    {
        if ($this->bill !== null) {
            return $this->bill;
        }

        $engine = new BillEngine($this->rate, $this->consum, $this->purchases);
        return $this->bill = $engine->calculate();
    }
}
