<?php

namespace App\Services\Bill;

use App\DTO\Bill\BillResult;
use App\Models\Consumption;
use App\Services\PeriodRateService;
use App\ValueObjects\ConsumData;
use RuntimeException;

class CustomerBillService
{
    public function __construct(
        protected PeriodRateService $rateService
    ) {}

    public function calculateForConsumption(Consumption $consumption): BillResult
    {
        $customer = $consumption->customer;
        $period   = $consumption->period;

        if (!$customer || !$period) {
            throw new RuntimeException("مشترک یا دوره مربوط به این رکورد مصرف یافت نشد.");
        }

        // ۱. واکشی نرخ‌ها از سرویس مرکزی سیستم ارسان
        $rateData = $this->rateService->getRatesForCustomerAndPeriod($customer->id, $period->id);

        if (empty($rateData['rates'])) {
            throw new RuntimeException("هیچ داده تعرفه‌ای برای این مشترک در دوره مشخص‌شده یافت نشد.");
        }

        $rate = new Rate($rateData['rates']);

        // ۲. آماده‌سازی مصرف و خریدها
        $consumData   = ConsumData::fromModel($consumption);
        $purchasesBag = new PurchasesBag($consumption->purchases);

        // ۳. اجرای موتور محاسباتی
        $engine = new BillEngine($rate, $consumData, $purchasesBag);


        return $engine->calculate();
    }

    /**
     * درصد تغییر مصرف نسبت به دوره قبل
     */
    public function consumptionChangePercent(Consumption $consumption): float
    {
        $previousConsumption = Consumption::where('customer_id', $consumption->customer_id)
            ->where('id', '<', $consumption->id)
            ->latest('id')
            ->first();

        if (!$previousConsumption) {
            return 0.0;
        }

        $prevTotal = $previousConsumption->all_mid_use + $previousConsumption->all_pik_use + $previousConsumption->all_low_use + $previousConsumption->all_friday_use;
        $currTotal = $consumption->all_mid_use + $consumption->all_pik_use + $consumption->all_low_use + $consumption->all_friday_use;

        if ($prevTotal <= 0) {
            return 0.0;
        }

        return round((($currTotal - $prevTotal) / $prevTotal) * 100, 2);
    }

    /**
     * میانگین توان مصرفی بر حسب مگاوات (MWh/h)
     */
    public function avgTermConsume(Consumption $consumption, int $dayCount = 30): float
    {
        $totalKWh = $consumption->all_mid_use + $consumption->all_pik_use + $consumption->all_low_use + $consumption->all_friday_use;
        if ($dayCount <= 0) return 0.0;

        return round((($totalKWh / 24) / $dayCount) / 1000, 3);
    }
}
