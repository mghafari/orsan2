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
        protected BillAuditService $auditService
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
        $profit           = new PurchaseProfit($bill);
        $costPerKw        = new CostPerKW($bill);
        $rate             = $bill->rate;
        $diffCalculator   = new DifferenceCalculator($bill->rate, $bill->consum, $bill->purchases);
        $niabatCalculator = new Niabat($bill->rate, $bill->consum, $bill->purchases);
        $audit            = $this->auditService->audit($bill);

        return [
            'bill'             => $bill,
            'rows'             => $this->timeBandRows(),
            'change'           => $change,
            'customer'         => $consumption->customer,
            'period'           => $consumption->period,
            'consumption'      => $consumption,
            'profit'           => $profit,
            'costPerKw'        => $costPerKw,
            'rate'             => $rate,
            'diffCalculator'   => $diffCalculator,
            'niabatCalculator' => $niabatCalculator,
            'audit'            => $audit,
        ];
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
