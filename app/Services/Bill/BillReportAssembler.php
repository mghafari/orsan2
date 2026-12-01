<?php

namespace App\Services\Bill;

use App\Models\Consumption;
use App\Models\Customer;
use App\Models\Period;
use App\Services\Report\CostPerKW;
use App\Services\Report\PurchaseProfit;

class BillReportAssembler
{
    public function __construct(
        protected CustomerBillService $billService,
        protected BillAuditService $auditService,
        protected BillNarrativeAnalyzer $narrativeAnalyzer
    ) {}

    /**
     * واکشی رکورد مصرف دوره به همراه روابط مورد نیاز گزارش
     */
    public function findConsumption(Customer $customer, Period $period): ?Consumption
    {
        return Consumption::with(['purchases', 'customer', 'period'])
            ->where('customer_id', $customer->id)
            ->where('period_id', $period->id)
            ->first();
    }

    /**
     * آماده‌سازی یکپارچه داده‌های گزارش برای وب، چاپ (PDF) و اکسل (XLSX)
     */
    public function buildForConsumption(Consumption $consumption): array
    {
        $consumption->loadMissing(['purchases', 'customer', 'period']);

        $bill             = $this->billService->calculateForConsumption($consumption);
        $change           = $this->billService->consumptionChangePercent($consumption);
        $customer         = $consumption->customer;
        $period           = $consumption->period;
        $profit           = new PurchaseProfit($bill);
        $costPerKw        = new CostPerKW($bill);
        $rate             = $bill->rate;
        $diffCalculator   = new DifferenceCalculator($rate, $bill->consum, $bill->purchases);
        $niabatCalculator = $this->resolveNiabatCalculator($bill, $rate);
        $audit            = $this->auditService->audit($bill);

        $periodLabel = $period ? ($period->name ?? ($period->month_name . ' ' . $period->year)) : '';

        $analysis = $this->narrativeAnalyzer->analyze(
            bill:          $bill,
            profit:        $profit,
            costPerKw:     $costPerKw,
            audit:         $audit,
            rate:          $rate,
            changePercent: $change !== null ? (float) $change : null,
            customerName:  $customer->name ?? '',
            periodLabel:   $periodLabel
        );

        return [
            'bill'             => $bill,
            'rows'             => $this->timeBandRows(),
            'change'           => $change,
            'customer'         => $customer,
            'period'           => $period,
            'consumption'      => $consumption,
            'profit'           => $profit,
            'costPerKw'        => $costPerKw,
            'rate'             => $rate,
            'diffCalculator'   => $diffCalculator,
            'niabatCalculator' => $niabatCalculator,
            'audit'            => $audit,
            'analysis'         => $analysis,
        ];
    }

    /**
     * شناسایی و ساخت نمونه محاسبه‌گر نیابت بر اساس ساختار کلاس‌های پروژه
     */
    protected function resolveNiabatCalculator(object $bill, ?Rate $rate): object
    {
        if (isset($bill->niabat) && is_object($bill->niabat)) {
            return $bill->niabat;
        }

        $candidates = [
            \App\Services\Report\NiabatCalculator::class,
            \App\Services\Bill\Niabat::class,
            \App\Services\NiabatCalculator::class,
        ];

        foreach ($candidates as $class) {
            if (class_exists($class)) {
                return new $class($rate, $bill->consum, $bill->purchases);
            }
        }

        throw new \RuntimeException('کلاس محاسبه‌گر نیابت (NiabatCalculator / Niabat) در مسیر سرویس‌ها یافت نشد.');
    }

    /**
     * تعریف استاندارد بازه‌های زمانی چهارگانه در کل گزارش‌ها
     */
    public function timeBandRows(): array
    {
        return [
            ['label' => 'میان‌باری', 'key' => 'mid'],
            ['label' => 'اوج‌بار',   'key' => 'peak'],
            ['label' => 'کم‌باری',   'key' => 'low'],
            ['label' => 'اوج جمعه',  'key' => 'friday'],
        ];
    }
}
