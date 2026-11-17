<?php

namespace App\Services\Bill;

use App\DTO\Bill\BillAuditResult;
use App\DTO\Bill\BillResult;
use App\Models\OfficialBill;
use Illuminate\Support\Collection;

class BillAuditService
{
    protected const TOLERANCE_DEFAULT = 500.0;     // تلورانس ریالی ثابت هر قلم
    protected const TOLERANCE_PAYABLE = 10000.0;   // تلورانس مجاز کسر هزار ریال توانیر
    protected const PERCENT_TOLERANCE = 0.01;      // آستانه یک‌صدم درصد (0.01%) برای اختلاف جزئی

    public function audit(BillResult $bill): BillAuditResult
    {
        // ۱. ابتدا بررسی می‌کنیم آیا در دیتابیس برای این مصرف/دوره، قبض واحد (unified) ثبت شده است یا خیر
        $unifiedBill = $this->resolveOfficialBill($bill, 'unified');

        $structureType = (int) (
            $bill->consum?->billing_structure_type
            ?? $bill->customer?->billing_structure_type
            ?? ($unifiedBill ? 2 : 1)
        );

        if ($structureType === 2 || $unifiedBill !== null) {
            return $this->auditUnifiedBill($bill, $unifiedBill);
        }

        // سناریوی اول: دو قبض مجزای انرژی و ترانزیت
        $energyAudit  = $this->auditEnergyBill($bill);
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
     * ممیزی قبض واحد تجمیعی (ترانزیت، مالیات و ماده ۱۶ در یک فاکتور)
     */
    protected function auditUnifiedBill(BillResult $bill, ?OfficialBill $preloadedBill = null): BillAuditResult
    {
        $officialBill = $preloadedBill
            ?? $this->resolveOfficialBill($bill, 'unified')
            ?? $this->resolveOfficialBill($bill, 'energy');

        // در صورتحساب واحد، ترانزیت و انرژی در کل محاسبات یکجا جمع می‌شوند
        $calcTransitBase = (float) ($bill->transit?->price() ?? $bill->transitPrice ?? 0);
        $calcPayable     = (float) $bill->totalPrice();

        if (!$officialBill || $officialBill->items->isEmpty()) {
            return new BillAuditResult(
                hasOfficialBill:          false,
                billNumber:               null,
                officialPayable:          0.0,
                calculatedPayable:        $calcPayable,
                totalDiscrepancy:         0.0,
                isAudited:                false,
                items:                    collect(),
                hasOfficialTransitBill:   false,
                transitBillNumber:        'ادغام در قبض واحد',
                officialTransitPayable:   0.0,
                calculatedTransitPayable: 0.0,
                transitDiscrepancy:       0.0,
                isTransitAudited:         true,
                transitItems:             collect()
            );
        }

        $itemsMap = $officialBill->items->keyBy('key_name');
        $getVal   = fn($k, ...$fallbacks) => $this->pickAmount($itemsMap, $k, ...$fallbacks);

        $offPayable = $getVal('total_payable', 'payable_amount') ?: (float) $officialBill->total_amount;

        // ماده ۱۶ با پشتیبانی از کلیدهای جایگزین
        $offRenewable  = $getVal('renewable_price', 'made16_price', 'made16', 'green_price');
        $calcRenewable = (float) ($bill->renewablePrice ?? 0);

        // ترانزیت مندرج در قبض واحد
        $offTransitCost = $getVal('transit_cost', 'transit_base_price', 'transit_amount');

        $items = collect([
            $this->buildItem('بهای انرژی شبکه (نیابت)',            $getVal('energy_price', 'niabat'), (float) $bill->niabatPrice),
            $this->buildItem('مابه‌التفاوت اجرای مقررات',           $getVal('difference_price'),       (float) $bill->differencePrice),
            $this->buildItem('ماده ۱۶ قانون جهش (تجدیدپذیر)',       $offRenewable,                     $calcRenewable),
            $this->buildItem('سوخت نیروگاهی (تبصره ۱۴)',            $getVal('fuel_price'),             (float) $bill->powerPlantFuelPrice),
            $this->buildItem('هزینه ترانزیت مندرج در فاکتور',      $offTransitCost,                   $calcTransitBase),
            $this->buildItem('آبونمان',                           $getVal('abonman'),                (float) $bill->abonmanPrice),
            $this->buildItem('جریمه تجاوز از قدرت (دیماند)',       $getVal('abuse_power_price'),      (float) $bill->abuseOfPowerPrice),
            $this->buildItem('بهای توان راکتیو',                   $getVal('reactive_price'),         (float) $bill->reactivePrice),
            $this->buildItem('عوارض برق تجمیعی (۱۰٪)',             $getVal('charge'),                 (float) $bill->chargePrice),
            $this->buildItem('مالیات بر ارزش افزوده تجمیعی (۱۰٪)',   $getVal('tax'),                    (float) $bill->taxPrice),
        ]);

        if ($offDebt = $getVal('debt')) {
            $items->push($this->buildItem('بدهی قبلی کل', $offDebt, (float) ($bill->consum?->debt ?? 0)));
        }

        $items->push($this->buildItem('مبلغ نهایی قابل پرداخت قبض واحد', $offPayable, $calcPayable, isGrand: true));

        $discrepancy = abs($offPayable - $calcPayable);
        $percentDiff = ($offPayable > 0) ? ($discrepancy / $offPayable) * 100 : 0.0;
        $isAudited   = ($offPayable > 0) && ($discrepancy <= self::TOLERANCE_PAYABLE || $percentDiff <= self::PERCENT_TOLERANCE);

        return new BillAuditResult(
            hasOfficialBill:          true,
            billNumber:               $officialBill->bill_serial ?? 'قبض واحد تجمیعی',
            officialPayable:          $offPayable,
            calculatedPayable:        $calcPayable,
            totalDiscrepancy:         $discrepancy,
            isAudited:                $isAudited,
            items:                    $items,
            hasOfficialTransitBill:   false,
            transitBillNumber:        'ادغام در فاکتور واحد',
            officialTransitPayable:   0.0,
            calculatedTransitPayable: 0.0,
            transitDiscrepancy:       0.0,
            isTransitAudited:         true,
            transitItems:             collect()
        );
    }

    /**
     * ممیزی قبض انرژی در ساختار دو قبض مجزا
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
        $getVal   = fn($k, ...$fallbacks) => $this->pickAmount($itemsMap, $k, ...$fallbacks);

        $offPayable  = $getVal('total_payable', 'payable_amount') ?: (float) $officialBill->total_amount;
        $calcPayable = (float) $bill->totalPrice();

        $offRenewable  = $getVal('renewable_price', 'made16_price', 'made16', 'green_price');
        $calcRenewable = (float) ($bill->renewablePrice ?? 0);

        $items = collect([
            $this->buildItem('بهای انرژی شبکه (نیابت)',       $getVal('energy_price', 'niabat'), (float) $bill->niabatPrice),
            $this->buildItem('مابه‌التفاوت اجرای مقررات',      $getVal('difference_price'),       (float) $bill->differencePrice),
            $this->buildItem('ماده ۱۶ قانون جهش (تجدیدپذیر)',  $offRenewable,                     $calcRenewable),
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
     * ممیزی فاکتور ترانزیت در ساختار دو قبض مجزا
     */
    protected function auditTransitBill(BillResult $bill): array
    {
        $officialBill = $this->resolveOfficialBill($bill, 'transit');

        $transitObj       = $bill->transit ?? null;
        $calcTransitBase  = $transitObj ? (float) $transitObj->price() : (float) ($bill->transitPrice ?? 0);
        $calcTransitTax   = $transitObj ? (float) $transitObj->tax() : (float) ($bill->transitTax() ?? 0);
        $calcTransitAdj   = $transitObj ? (float) $transitObj->adjustment() : (float) ($bill->consum?->transit_adjustment ?? 0);
        $calcTransitTotal = $transitObj ? (float) $transitObj->totalPrice() : (float) ($bill->transitTotalPrice() ?? 0);
        $calcTransitRate  = $transitObj ? (float) $transitObj->rate() : (float) ($bill->rate?->rate['transit_rate'] ?? 841932);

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

        $offRate    = $getVal('transit_rate');
        $offBase    = $getVal('transit_base_price', 'transit_cost');
        $offTax     = $getVal('transit_tax');
        $offAdj     = $getVal('transit_adjustment', 'adjustment');
        $offPayable = $getVal('transit_total_payable', 'total_payable') ?: (float) $officialBill->total_amount;

        $items = collect([
            $this->buildItem('نرخ تعرفه ترانزیت',        $offRate, $calcTransitRate, unit: 'ریال/kW'),
            $this->buildItem('هزینه ترانزیت خالص',       $offBase, $calcTransitBase),
            $this->buildItem('مالیات ارزش افزوده (۱۰٪)', $offTax,  $calcTransitTax),
        ]);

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
     * واکشی قطعی رکورد صورتحساب رسمی از تمام منابع ممکن در آبجکت BillResult یا Request
     */
    protected function resolveOfficialBill(BillResult $bill, string $type): ?OfficialBill
    {
        // برای قبض واحد فقط دنبال unified می‌گردیم تا در متد audit() با قبض انرژی قدیمی اشتباه نشود
        $typesToSearch = [$type];

        // ۱. استخراج مستقیم consumption_id از آبجکت یا پارامترهای URL/Route
        $consumptionId = $bill->consum?->id
            ?? $bill->consumption?->id
            ?? $bill->consumption_id
            ?? (is_object(request()->route('consumption')) ? request()->route('consumption')->id : request()->route('consumption'))
            ?? (is_object(request()->route('id')) ? request()->route('id')->id : request()->route('id'))
            ?? request('consumption_id');

        if ($consumptionId && is_numeric($consumptionId)) {
            $found = OfficialBill::with('items')
                ->where('consumption_id', (int) $consumptionId)
                ->whereIn('bill_type', $typesToSearch)
                ->latest('id')
                ->first();

            if ($found) {
                return $found;
            }
        }

        // ۲. استخراج customer_id و period_id از آبجکت یا Request
        $customerId = $bill->customer?->id
            ?? $bill->consum?->customer_id
            ?? $bill->customer_id
            ?? (is_object(request()->route('customer')) ? request()->route('customer')->id : request()->route('customer'))
            ?? request('customer_id');

        $periodId = null;
        if (isset($bill->rate)) {
            $periodId = $bill->rate->period_id
                ?? $bill->rate->periodId
                ?? ($bill->rate->rate['period_id'] ?? null)
                ?? ($bill->rate->rate['id'] ?? null);
        }
        $periodId = $periodId
            ?? $bill->consum?->period_id
            ?? $bill->period_id
            ?? (is_object(request()->route('period')) ? request()->route('period')->id : request()->route('period'))
            ?? request('period_id');

        if ($customerId && $periodId) {
            $found = OfficialBill::with('items')
                ->where('customer_id', (int) $customerId)
                ->where('period_id', (int) $periodId)
                ->whereIn('bill_type', $typesToSearch)
                ->latest('id')
                ->first();

            if ($found) {
                return $found;
            }
        }

        // ۳. فال‌بک نهایی اگر فقط customer_id موجود بود (مثلاً در شبیه‌ساز یا محاسبه سریع بدون ذخیره دوره)
        if ($customerId && !$periodId) {
            return OfficialBill::with('items')
                ->where('customer_id', (int) $customerId)
                ->whereIn('bill_type', $typesToSearch)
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
        $diff      = $calc - $official;
        $absDiff   = abs($diff);
        $tolerance = $isGrand ? self::TOLERANCE_PAYABLE : self::TOLERANCE_DEFAULT;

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
