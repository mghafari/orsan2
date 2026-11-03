<?php

namespace App\Services\Bill;

use App\DTO\Bill\BillAuditResult;
use App\DTO\Bill\BillResult;
use App\Models\Consumption;
use App\Models\OfficialBill;
use Illuminate\Support\Collection;

class BillAuditService
{
    protected const TOLERANCE_DEFAULT = 500.0;     // تلورانس خطای محاسباتی هر ردیف
    protected const TOLERANCE_PAYABLE = 10000.0;   // تلورانس مجاز کسر هزار ریال توانیر

    public function audit(BillResult $bill): BillAuditResult
    {
        $officialBill = $this->resolveOfficialBill($bill);

        if (!$officialBill) {
            return new BillAuditResult(
                hasOfficialBill:   false,
                billNumber:        null,
                officialPayable:   0.0,
                calculatedPayable: (float) $bill->totalPrice(),
                totalDiscrepancy:  0.0,
                isAudited:         false,
                items:             collect()
            );
        }

        // واکشی اقلام بر اساس key_name برای دسترسی مستقیم O(1)
        $officialItems = $officialBill->items->keyBy('key_name');

        $getAmount = function (string $keyName, ...$fallbackKeys) use ($officialItems): float {
            if ($item = $officialItems->get($keyName)) {
                return (float) $item->amount;
            }
            foreach ($fallbackKeys as $fallback) {
                if ($item = $officialItems->get($fallback)) {
                    return (float) $item->amount;
                }
            }
            return 0.0;
        };

        // ۱. استخراج اقلام رسمی از جدول official_bill_items
        $offEnergy      = $getAmount('energy_price', 'niabat_price', 'niabat');
        $offDiff        = $getAmount('difference_price', 'difference');
        $offRenewable   = $getAmount('renewable_price', 'made16', 'made16_price');
        $offFuel        = $getAmount('fuel_price', 'power_plant_fuel');
        $offAbonman     = $getAmount('abonman');
        $offAbuse       = $getAmount('abuse_power_price', 'abuse_power');
        $offReactive    = $getAmount('reactive_price', 'reactive');
        $offCharge      = $getAmount('charge', 'charge_price');
        $offTax         = $getAmount('tax', 'tax_price');
        $offPeriodTotal = $getAmount('current_total', 'bill_total');

        // مبلغ نهایی: در صورت نبود آیتم، از فیلد total_amount مدل OfficialBill استفاده می‌شود
        $offPayable     = $getAmount('total_payable', 'payable_amount') ?: (float) $officialBill->total_amount;

        // ۲. اقلام محاسباتی موتور سیستم
        $calcEnergy      = (float) $bill->niabatPrice;
        $calcDiff        = (float) $bill->differencePrice;
        $calcRenewable   = (float) $bill->renewablePrice;
        $calcFuel        = (float) $bill->powerPlantFuelPrice;
        $calcAbonman     = (float) $bill->abonmanPrice;
        $calcAbuse       = (float) $bill->abuseOfPowerPrice;
        $calcReactive    = (float) $bill->reactivePrice;
        $calcCharge      = (float) $bill->chargePrice;
        $calcTax         = (float) $bill->taxPrice;
        $calcPeriodTotal = (float) $bill->currentPeriodTotal();
        $calcPayable     = (float) $bill->totalPrice();

        // ۳. ساخت ساختار تطبیق اقلام
        $items = collect([
            $this->buildItem('بهای انرژی شبکه (نیابت)',       $offEnergy,      $calcEnergy),
            $this->buildItem('مابه‌التفاوت اجرای مقررات',      $offDiff,        $calcDiff),
            $this->buildItem('ماده ۱۶ قانون جهش (تجدیدپذیر)',  $offRenewable,   $calcRenewable),
            $this->buildItem('سوخت نیروگاهی (تبصره ۱۴)',       $offFuel,        $calcFuel),
            $this->buildItem('آبونمان',                      $offAbonman,     $calcAbonman),
            $this->buildItem('جریمه تجاوز از قدرت (دیماند)',  $offAbuse,       $calcAbuse),
            $this->buildItem('بهای توان راکتیو',              $offReactive,    $calcReactive),
            $this->buildItem('عوارض برق (۱۰٪)',              $offCharge,      $calcCharge),
            $this->buildItem('مالیات بر ارزش افزوده (۱۰٪)',    $offTax,         $calcTax),
            $this->buildItem('صورتحساب دوره جاری (خالص)',    $offPeriodTotal, $calcPeriodTotal, isTotal: true),
            $this->buildItem('مبلغ نهایی قابل پرداخت',        $offPayable,     $calcPayable,     isGrand: true),
        ]);

        $discrepancy = abs($offPayable - $calcPayable);
        $isAudited   = ($offPayable > 0) && ($discrepancy <= self::TOLERANCE_PAYABLE);

        return new BillAuditResult(
            hasOfficialBill:   true,
            billNumber:        $officialBill->bill_serial,
            officialPayable:   $offPayable,
            calculatedPayable: $calcPayable,
            totalDiscrepancy:  $discrepancy,
            isAudited:         $isAudited,
            items:             $items
        );
    }

    /**
     * پیدا کردن مدل OfficialBill همراه با ایگر لودینگ رابطه items
     */
    protected function resolveOfficialBill(BillResult $bill): ?OfficialBill
    {
        $consumId = $bill->consum?->id ?? null;

        if (!$consumId) {
            return null;
        }

        return OfficialBill::with('items')
            ->where('consumption_id', $consumId)
            ->where('bill_type', 'energy')
            ->latest('id')
            ->first();
    }

    protected function buildItem(
        string $label,
        float $official,
        float $calc,
        bool $isTotal = false,
        bool $isGrand = false
    ): array {
        $diff = $calc - $official;
        $tolerance = $isGrand ? self::TOLERANCE_PAYABLE : self::TOLERANCE_DEFAULT;

        return [
            'label'      => $label,
            'official'   => $official,
            'calc'       => $calc,
            'diff'       => $diff,
            'is_matched' => abs($diff) <= $tolerance,
            'is_total'   => $isTotal,
            'is_grand'   => $isGrand,
        ];
    }
}
