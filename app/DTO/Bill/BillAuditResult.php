<?php

namespace App\DTO\Bill;

use Illuminate\Support\Collection;

class BillAuditResult
{
    /**
     * @param Collection<int, array{label: string, official: ?float, calc: float, diff: ?float, percent_diff: ?float, status: string, status_label: string, is_matched: bool, is_total: bool, is_grand: bool, unit: string}> $items
     * @param Collection<int, array{label: string, official: ?float, calc: float, diff: ?float, percent_diff: ?float, status: string, status_label: string, is_matched: bool, is_total: bool, is_grand: bool, unit: string}> $transitItems
     */
    public function __construct(
        public bool $hasOfficialBill,
        public ?string $billNumber,
        public float $officialPayable,
        public float $calculatedPayable,
        public float $totalDiscrepancy,
        public bool $isAudited,
        public Collection $items,
        // بخش ممیزی فاکتور ترانزیت
        public bool $hasOfficialTransitBill = false,
        public ?string $transitBillNumber = null,
        public float $officialTransitPayable = 0.0,
        public float $calculatedTransitPayable = 0.0,
        public float $transitDiscrepancy = 0.0,
        public bool $isTransitAudited = false,
        public ?Collection $transitItems = null
    ) {
        $this->transitItems = $transitItems ?? collect();
    }
}
