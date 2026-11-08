<?php

namespace App\Services\Bill;

use App\DTO\Bill\BillAuditResult;
use App\DTO\Bill\BillResult;
use App\Models\OfficialBill;
use App\Models\Consumption;
use Illuminate\Support\Collection;

class BillAuditService
{
    protected const TOLERANCE_DEFAULT = 500.0;     // تلورانس ریالی ثابت هر قلم
    protected const TOLERANCE_PAYABLE = 10000.0;   // تلورانس مجاز کسر هزار ریال توانیر
    protected const PERCENT_TOLERANCE = 0.01;      // آستانه یک‌صدم درصد (0.01%) برای اختلاف بسیار جزئی

    public function audit(BillResult $bill): BillAuditResult
    {
        // ۱. ممیزی صورتحساب رسمی انرژی
        $energyAudit = $this->auditEnergyBill($bill);

        // ۲. ممیزی فاکتور رسمی ترانزیت
        $transitAudit = $this->auditTransitBill($bill);

        return new BillAuditResult(
            hasOfficialBill:          $energyAudit['has_bill'],
            billNumber:               $energyAudit['bill_number'],
            officialPayable:          $energyAudit['official_payable'],
            calculatedPayable:        $energyAudit['calculated_payable'],
            totalDiscrepancy:         $energyAudit['discrepancy'],
            isAudited:                $energyAudit['is_audited'],
            items:                    $energyAudit['items'],
            hasOfficialTransitBill:   $transitAudit['has_bill'],
            transitBillNumber:        $transitAudit['bill_number'],
            officialTransitPayable:   $transitAudit['official_payable'],
            calculatedTransitPayable: $transitAudit['calculated_payable'],
            transitDiscrepancy:       $transitAudit['discrepancy'],
            isTransitAudited:         $transitAudit['is_audited'],
            transitItems:             $transitAudit['items']
        );
    }

    /**
     * ممیزی قبض انرژی
     */
    protected function auditEnergyBill(BillResult $bill): array
    {
        $officialBill = $this->resolveOfficialBill($bill, 'energy');

        if (!$officialBill || $officialBill->items->isEmpty()) {
            return [
                'has_bill'           => false,
                'bill_number'        => null,
                'official_payable'   => 0.0,
                'calculated_payable' => (float) $bill->totalPrice(),
                'discrepancy'        => 0.0,
                'is_audited'         => false,
                'items'              => collect(),
            ];
        }

        $itemsMap = $officialBill->items->keyBy('key_name');
        $getVal = fn($k, ...$fallbacks) => $this->pickAmount($itemsMap, $k, ...$fallbacks);

        $offPayable  = $getVal('total_payable', 'payable_amount') ?: (float) $officialBill->total_amount;
        $calcPayable = (float) $bill->totalPrice();

        $items = collect([
            $this->buildItem('بهای انرژی شبکه (نیابت)',       $getVal('energy_price', 'niabat'), (float) $bill->niabatPrice),
            $this->buildItem('مابه‌التفاوت اجرای مقررات',      $getVal('difference_price'),       (float) $bill->differencePrice),
            $this->buildItem('ماده ۱۶ قانون جهش (تجدیدپذیر)',  $getVal('renewable_price'),        (float) $bill->renewablePrice),
            $this->buildItem('سوخت نیروگاهی (تبصره ۱۴)',       $getVal('fuel_price'),             (float) $bill->powerPlantFuelPrice),
            $this->buildItem('آبونمان',                      $getVal('abonman'),                (float) $bill->abonmanPrice),
            $this->buildItem('جریمه تجاوز از قدرت (دیماند)',  $getVal('abuse_power_price'),      (float) $bill->abuseOfPowerPrice),
            $this->buildItem('بهای توان راکتیو',              $getVal('reactive_price'),         (float) $bill->reactivePrice),
            $this->buildItem('عوارض برق (۱۰٪)',              $getVal('charge'),                 (float) $bill->chargePrice),
            $this->buildItem('مالیات بر ارزش افزوده (۱۰٪)',    $getVal('tax'),                    (float) $bill->taxPrice),
            $this->buildItem('مبلغ نهایی قابل پرداخت',        $offPayable,                       $calcPayable, isGrand: true),
        ]);

        $discrepancy = abs($offPayable - $calcPayable);
        $percentDiff = ($offPayable > 0) ? ($discrepancy / $offPayable) * 100 : 0.0;
        $isAudited   = ($offPayable > 0) && ($discrepancy <= self::TOLERANCE_PAYABLE || $percentDiff <= self::PERCENT_TOLERANCE);

        return [
            'has_bill'           => true,
            'bill_number'        => $officialBill->bill_serial ?? 'سند انرژی',
            'official_payable'   => $offPayable,
            'calculated_payable' => $calcPayable,
            'discrepancy'        => $discrepancy,
            'is_audited'         => $isAudited,
            'items'              => $items,
        ];
    }

    /**
     * ممیزی فاکتور ترانزیت مبتنی بر آبجکت TransitCalculator
     */
    protected function auditTransitBill(BillResult $bill): array
    {
        $officialBill = $this->resolveOfficialBill($bill, 'transit');

        // استخراج ارقام دقیق از شیء ترانزیت
        $transitObj       = $bill->transit ?? null;
        $calcTransitBase  = $transitObj ? (float) $transitObj->price() : (float) $bill->transitPrice;
        $calcTransitTax   = $transitObj ? (float) $transitObj->tax() : (float) $bill->transitTax();
        $calcTransitAdj   = $transitObj ? (float) $transitObj->adjustment() : (float) ($bill->consum?->transit_adjustment ?? 0);
        $calcTransitTotal = $transitObj ? (float) $transitObj->totalPrice() : (float) $bill->transitTotalPrice();
        $calcTransitRate  = $transitObj ? (float) $transitObj->rate() : (float) ($bill->rate?->rate['transit_rate'] ?? 841932);
        $calcTransitKwh   = $transitObj
            ? (float) $transitObj->amountCalculate()
            : (($calcTransitRate > 0 && $calcTransitBase > 0) ? round($calcTransitBase / $calcTransitRate) : 0);

        if (!$officialBill || $officialBill->items->isEmpty()) {
            return [
                'has_bill'           => false,
                'bill_number'        => null,
                'official_payable'   => 0.0,
                'calculated_payable' => $calcTransitTotal,
                'discrepancy'        => 0.0,
                'is_audited'         => false,
                'items'              => collect(),
            ];
        }

        $itemsMap = $officialBill->items->keyBy('key_name');
        $getVal   = fn($k, ...$fallbacks) => $this->pickAmount($itemsMap, $k, ...$fallbacks);

        $offKwh     = $getVal('transit_kwh');
        $offRate    = $getVal('transit_rate');
        $offBase    = $getVal('transit_base_price');
        $offTax     = $getVal('transit_tax');
        $offDebt    = $getVal('transit_debt');
        $offAdj     = $getVal('transit_adjustment', 'adjustment');
        $offPayable = $getVal('transit_total_payable', 'total_payable') ?: (float) $officialBill->total_amount;

        $items = collect([
            $this->buildItem('نرخ تعرفه ترانزیت',   $offRate, $calcTransitRate, unit: 'ریال/kW'),
            $this->buildItem('هزینه ترانزیت خالص',  $offBase, $calcTransitBase),
            $this->buildItem('مالیات ارزش افزوده (۱۰٪)', $offTax, $calcTransitTax),
        ]);

        // افزودن سطر تعدیلات ترانزیت در صورت وجود
        if ($offAdj != 0 || $calcTransitAdj != 0) {
            $items->push($this->buildItem('تعدیلات فاکتور ترانزیت', $offAdj, $calcTransitAdj));
        }

        $items->push($this->buildItem('مبلغ کل قابل پرداخت ترانزیت', $offPayable, $calcTransitTotal, isGrand: true));


        $discrepancy = abs($offPayable - $calcTransitTotal);
        $percentDiff = ($offPayable > 0) ? ($discrepancy / $offPayable) * 100 : 0.0;
        $isAudited   = ($offPayable > 0) && ($discrepancy <= self::TOLERANCE_PAYABLE || $percentDiff <= self::PERCENT_TOLERANCE);

        return [
            'has_bill'           => true,
            'bill_number'        => $officialBill->bill_serial ?? 'فاکتور ترانزیت',
            'official_payable'   => $offPayable,
            'calculated_payable' => $calcTransitTotal,
            'discrepancy'        => $discrepancy,
            'is_audited'         => $isAudited,
            'items'              => $items,
        ];
    }

    /**
     * واکشی رکورد صورتحساب رسمی متناسب با نوع (energy یا transit)
     */
    protected function resolveOfficialBill(BillResult $bill, string $type): ?OfficialBill
    {
        $customerId = $bill->customer?->id
            ?? $bill->consum?->customer_id
            ?? request('customer_id');

        $periodId = null;
        if (isset($bill->rate)) {
            $periodId = $bill->rate->period_id ?? $bill->rate->periodId ?? null;
            if (!$periodId && method_exists($bill->rate, 'getPeriodId')) {
                $periodId = $bill->rate->getPeriodId();
            }
        }
        $periodId = $periodId ?? $bill->consum?->period_id ?? request('period_id');

        $keyIdentifier = ($type === 'energy') ? 'energy_price' : 'transit_base_price';

        if ($customerId && $periodId) {
            $found = OfficialBill::with('items')
                ->where('customer_id', $customerId)
                ->where('period_id', $periodId)
                ->where('bill_type', $type)
                ->whereHas('items', fn($q) => $q->where('key_name', $keyIdentifier))
                ->latest('id')
                ->first();

            if ($found) return $found;

            $foundFallback = OfficialBill::with('items')
                ->where('customer_id', $customerId)
                ->where('period_id', $periodId)
                ->where('bill_type', $type)
                ->latest('id')
                ->first();

            if ($foundFallback) return $foundFallback;
        }

        if ($customerId) {
            return OfficialBill::with('items')
                ->where('customer_id', $customerId)
                ->where('bill_type', $type)
                ->latest('id')
                ->first();
        }

        return null;
    }

    protected function pickAmount(Collection $itemsMap, string $keyName, ...$fallbackKeys): float
    {
        if ($item = $itemsMap->get($keyName)) {
            return (float) $item->amount;
        }
        foreach ($fallbackKeys as $fallback) {
            if ($item = $itemsMap->get($fallback)) {
                return (float) $item->amount;
            }
        }
        return 0.0;
    }

    protected function buildItem(
        string $label,
        float $official,
        float $calc,
        bool $isTotal = false,
        bool $isGrand = false,
        string $unit = 'ریال'
    ): array {
        $diff        = $calc - $official;
        $absDiff     = abs($diff);
        $tolerance   = $isGrand ? self::TOLERANCE_PAYABLE : self::TOLERANCE_DEFAULT;

        // اگر رسمی صفر باشد ولی سیستم محاسبه کرده باشد (یا برعکس)، قطعاً مغایرت کامل است
        if ($official <= 0 && $calc > $tolerance) {
            $percentDiff = 100.0;
            $status      = 'mismatch';
            $statusLabel = 'مغایرت';
            $isMatched   = false;
        } elseif ($official <= 0 && $calc <= $tolerance) {
            $percentDiff = 0.0;
            $status      = 'matched';
            $statusLabel = 'منطبق';
            $isMatched   = true;
        } else {
            $percentDiff = ($absDiff / $official) * 100;

            if ($absDiff <= $tolerance) {
                $status      = 'matched';
                $statusLabel = 'منطبق';
                $isMatched   = true;
            } elseif ($percentDiff <= self::PERCENT_TOLERANCE) {
                $status      = 'minor';
                $statusLabel = 'اختلاف جزئی';
                $isMatched   = true;
            } else {
                $status      = 'mismatch';
                $statusLabel = 'مغایرت';
                $isMatched   = false;
            }
        }

        return [
            'label'        => $label,
            'official'     => $official,
            'calc'         => $calc,
            'diff'         => $diff,
            'percent_diff' => round($percentDiff, 4),
            'status'       => $status,
            'status_label' => $statusLabel,
            'is_matched'   => $isMatched,
            'is_total'     => $isTotal,
            'is_grand'     => $isGrand,
            'unit'         => $unit,
        ];
    }
}
