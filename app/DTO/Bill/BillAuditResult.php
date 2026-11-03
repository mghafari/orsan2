<?php

namespace App\DTO\Bill;

use Illuminate\Support\Collection;

class BillAuditResult
{
    /**
     * @param Collection<int, array{label: string, official: float, calc: float, diff: float, is_matched: bool, is_total: bool, is_grand: bool}> $items
     */
    public function __construct(
        public bool $hasOfficialBill,
        public ?string $billNumber,
        public float $officialPayable,
        public float $calculatedPayable,
        public float $totalDiscrepancy,
        public bool $isAudited,
        public Collection $items
    ) {}
}
