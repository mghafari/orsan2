<?php

namespace App\Services\Report;

use App\DTO\Bill\BillResult;
use App\Models\Consumption;

class BillReconciliationService
{
    /**
     * مقایسه جامع بین مقادیر محاسبه‌شده ارسان و مقادیر رسمی قبض توانیر
     */
    public function reconcile(BillResult $calculatedBill, Consumption $consumption): array
    {
        $officialEnergy  = $consumption->official_bill_data['energy_bill'] ?? [];
        $officialTransit = $consumption->official_bill_data['transit_bill'] ?? [];

        $items = [
            'energy_price' => [
                'title'      => 'بهای انرژی شبکه (نیابت)',
                'calculated' => (float) $calculatedBill->niabatPrice,
                'official'   => (float) ($officialEnergy['energy_price'] ?? 0),
            ],
            'difference_price' => [
                'title'      => 'مابه‌التفاوت اجرای مقررات',
                'calculated' => (float) $calculatedBill->differencePrice,
                'official'   => (float) ($officialEnergy['difference_price'] ?? 0),
            ],
            'renewable_price' => [
                'title'      => 'ماده ۱۶ قانون جهش تولید (تجدیدپذیر)',
                'calculated' => (float) $calculatedBill->renewablePrice,
                'official'   => (float) ($officialEnergy['renewable_price'] ?? 0),
            ],
            'fuel_price' => [
                'title'      => 'سوخت نیروگاهی (تبصره ۱۴)',
                'calculated' => (float) $calculatedBill->powerPlantFuelPrice,
                'official'   => (float) ($officialEnergy['fuel_price'] ?? 0),
            ],
            'abonman' => [
                'title'      => 'آبونمان',
                'calculated' => (float) $calculatedBill->abonmanPrice,
                'official'   => (float) ($officialEnergy['abonman'] ?? 0),
            ],
            'abuse_power_price' => [
                'title'      => 'تجاوز از قدرت (دیماند)',
                'calculated' => (float) $calculatedBill->abuseOfPowerPrice,
                'official'   => (float) ($officialEnergy['abuse_power_price'] ?? 0),
            ],
            'reactive_price' => [
                'title'      => 'بهای توان راکتیو',
                'calculated' => (float) $calculatedBill->reactivePrice,
                'official'   => (float) ($officialEnergy['reactive_price'] ?? 0),
            ],
            'tax' => [
                'title'      => 'مالیات بر ارزش افزوده (۱۰٪)',
                'calculated' => (float) $calculatedBill->taxPrice,
                'official'   => (float) ($officialEnergy['tax'] ?? 0),
            ],
            'charge' => [
                'title'      => 'عوارض برق (۱۰٪)',
                'calculated' => (float) $calculatedBill->chargePrice,
                'official'   => (float) ($officialEnergy['charge'] ?? 0),
            ],
            'transit' => [
                'title'      => 'هزینه ترانزیت انرژی (خالص)',
                'calculated' => (float) $calculatedBill->transitPrice,
                'official'   => (float) ($officialTransit['transit_base_price'] ?? 0),
            ],
            'transit_debt' => [
                'title'      => 'بدهی ترانزیت',
                'calculated' => $calculatedBill->transitDebt(),
                'official'   => (float) ($calculatedBill->isUnifiedBill()
                    ? ($officialEnergy['transit_debt'] ?? 0)
                    : ($officialTransit['transit_debt'] ?? $officialTransit['debt'] ?? 0)),
            ],
            'total_payable' => [
                'title'      => 'مبلغ کل قابل پرداخت صورتحساب',
                'calculated' => (float) $calculatedBill->totalPrice(),
                'official'   => (float) ($officialEnergy['total_payable'] ?? 0),
            ],
        ];

        $reconciliation = [];
        $totalDiscrepancy = 0;

        foreach ($items as $key => $row) {
            $diff = $row['calculated'] - $row['official'];
            $absDiff = abs($diff);
            $totalDiscrepancy += ($key !== 'total_payable') ? $absDiff : 0;

            // وضعیت مغایرت: تطابق / گردکردن جزئی / مغایرت جدی
            $status = match (true) {
                $absDiff === 0.0 => 'matched',
                $absDiff <= 5000 => 'rounding', // اختلاف کمتر از ۵۰۰۰ ریال ناشی از رُند کردن
                default          => 'discrepancy',
            };

            $reconciliation[$key] = [
                'title'      => $row['title'],
                'calculated' => $row['calculated'],
                'official'   => $row['official'],
                'diff'       => $diff,
                'status'     => $status,
            ];
        }

        return [
            'rows'              => $reconciliation,
            'total_discrepancy' => $totalDiscrepancy,
            'has_official_data' => !empty($officialEnergy) || !empty($officialTransit),
            'energy_file_url'   => $consumption->energy_bill_file ? asset('storage/' . $consumption->energy_bill_file) : null,
            'transit_file_url'  => $consumption->transit_bill_file ? asset('storage/' . $consumption->transit_bill_file) : null,
        ];
    }
}
