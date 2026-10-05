<?php

namespace App\DTO\Bill;

class PurchaseProfitResult
{
    public function __construct(
        public readonly float $amountPurchase,
        public readonly array $rate,
        public readonly float $totalBill,
        public readonly float $billWithPurchase,
        public readonly float $purchaseCost,
        public readonly float $difference,
        public readonly float $percent
    ) {}
}
