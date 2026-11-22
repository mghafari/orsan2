<?php

namespace App\Services\Report;

use App\DTO\Report\PeriodicReportResult;
use App\Models\Consumption;
use App\Models\Customer;
use App\Models\Period;
use App\Services\Bill\BillAuditService;
use App\Services\Bill\CustomerBillService;
use Illuminate\Support\Collection;

class PeriodicReportService
{
    public function __construct(
        protected CustomerBillService $billService,
        protected BillAuditService $auditService
    ) {}

    /**
     * تولید گزارش تحلیلی دوره‌ای بر اساس بازه از دوره تا دوره
     */
    public function generate(Customer $customer, ?int $fromPeriodId = null, ?int $toPeriodId = null, ?int $limitLast = null): PeriodicReportResult
    {
        $fromPeriod = $fromPeriodId ? Period::find($fromPeriodId) : null;
        $toPeriod   = $toPeriodId ? Period::find($toPeriodId) : null;

        $query = Consumption::query()
            ->select('consumptions.*')
            ->join('periods', 'periods.id', '=', 'consumptions.period_id')
            ->with(['purchases', 'period', 'customer'])
            ->where('consumptions.customer_id', $customer->id);

        if ($fromPeriod) {
            $fromCode = ($fromPeriod->year * 100) + $fromPeriod->month;
            $query->whereRaw('(periods.year * 100 + periods.month) >= ?', [$fromCode]);
        }

        if ($toPeriod) {
            $toCode = ($toPeriod->year * 100) + $toPeriod->month;
            $query->whereRaw('(periods.year * 100 + periods.month) <= ?', [$toCode]);
        }

        if ($limitLast && !$fromPeriod && !$toPeriod) {
            $consumptions = $query
                ->orderByDesc('periods.year')
                ->orderByDesc('periods.month')
                ->limit($limitLast)
                ->get()
                ->reverse()
                ->values();
        } else {
            $consumptions = $query
                ->orderBy('periods.year')
                ->orderBy('periods.month')
                ->get();
        }

        $rows = $consumptions->map(fn(Consumption $consumption) => $this->buildPeriodRow($consumption));

        return new PeriodicReportResult(
            customer:   $customer,
            fromPeriod: $fromPeriod ?? $consumptions->first()?->period,
            toPeriod:   $toPeriod ?? $consumptions->last()?->period,
            rows:       $rows,
            summary:    $this->buildSummary($rows),
            extremes:   $this->buildExtremes($rows),
            charts:     $this->buildChartData($rows)
        );
    }

    /**
     * پردازش و استخراج شاخص‌های فنی، مالی و اقتصادی یک دوره
     */
    protected function buildPeriodRow(Consumption $consumption): array
    {
        $bill      = $this->billService->calculateForConsumption($consumption);
        $costPerKw = new CostPerKW($bill);
        $profit    = new PurchaseProfit($bill);
        $audit     = $this->auditService->audit($bill);

        $period      = $consumption->period;
        $periodLabel = $period ? ($period->name ?? ($period->month_name . ' ' . $period->year)) : '-';
        $dayCount    = max(1, (int) ($bill->rate?->dayCount() ?: ($consumption->days_count ?? 30)));

        // محاسبه ارزش کل سبد انرژی دوره (قبض انرژی + ترانزیت در صورت مجزا بودن + بهای خریدهای خارج از شبکه)
        $costBreakdown   = $costPerKw->percent();
        $totalBasketCost = array_sum(array_column($costBreakdown, 'price'));

        // مجموع خرید و سود سبد خرید در دوره
        $purchasedKwh  = $bill->purchases ? $bill->purchases->totalKWh() : 0.0;
        $purchaseCost  = $bill->purchases ? $bill->purchases->totalCost() : 0.0;
        $purchaseProfit = round((float) ($profit->totalProfit ?? $this->extractTotalProfit($profit)));
        $savingPercent  = round((float) $profit->electricPriceBenefitPercent(), 1);

        $totalActive = $bill->totalActiveConsumption();

        return [
            'consumption_id'   => $consumption->id,
            'period_id'        => $period?->id,
            'period_label'     => $periodLabel,
            'year'             => $period?->year,
            'month'            => $period?->month,
            'days_count'       => $dayCount,

            // ۱. شاخص‌های مصرف و مهندسی توان
            'mid_kwh'          => round($bill->consum->mid),
            'peak_kwh'         => round($bill->consum->peak),
            'low_kwh'          => round($bill->consum->low),
            'friday_kwh'       => round($bill->consum->friday),
            'total_active_kwh' => round($totalActive),
            'change_percent'   => round((float) $this->billService->consumptionChangePercent($consumption), 1),
            'avg_power_kw'     => round($bill->consum->averageKWhPerHour($dayCount), 1),
            'contract_power'   => round($bill->contractPower()),
            'max_demand'       => round($bill->maxDemand()),
            'excess_demand'    => round($bill->excessDemand()),
            'load_factor'      => round($bill->loadFactor(), 1),
            'reactive_kvarh'   => round($bill->reactiveKvarh()),
            'cos_phi'          => round($bill->cosPhi(), 2),

            // ۲. شاخص‌های مالی صورتحساب و جرایم
            'niabat_price'     => round($bill->niabatPrice),
            'diff_price'       => round($bill->differencePrice),
            'made16_price'     => round($bill->renewablePrice),
            'fuel_price'       => round($bill->powerPlantFuelPrice),
            'reactive_price'   => round($bill->reactivePrice),
            'abuse_price'      => round($bill->abuseOfPowerPrice),
            'energy_bill_total'=> round($bill->totalPrice()),
            'transit_total'    => round($bill->transitTotalPrice()),
            'is_unified_bill'  => $bill->isUnifiedBill(),
            'total_basket_cost'=> round($totalBasketCost),
            'unit_cost_per_kwh'=> round((float) $costPerKw->cost(), 1),

            // ۳. شاخص‌های خرید دوجانبه و بورس
            'purchased_kwh'    => round($purchasedKwh),
            'purchase_share'   => $totalActive > 0 ? round(($purchasedKwh / $totalActive) * 100, 1) : 0.0,
            'purchase_cost'    => round($purchaseCost),
            'purchase_profit'  => $purchaseProfit,
            'saving_percent'   => $savingPercent,
            'unused_deduction' => round($bill->unUsedPurchaseDeduction),

            // ۴. وضعیت ممیزی
            'is_audited'       => (bool) ($audit->isAudited && (!$audit->hasOfficialTransitBill || $audit->isTransitAudited)),
        ];
    }

    /**
     * محاسبه شاخص‌های تجمیعی و میانگین‌های وزنی کل بازه
     */
    protected function buildSummary(Collection $rows): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $totalActiveKwh  = $rows->sum('total_active_kwh');
        $totalBasketCost = $rows->sum('total_basket_cost');
        $totalPurchased  = $rows->sum('purchased_kwh');
        $totalProfit     = $rows->sum('purchase_profit');
        $totalPenalties  = $rows->sum('reactive_price') + $rows->sum('abuse_price');

        // میانگین وزنی بهای تمام‌شده هر کیلووات‌ساعت در کل بازه
        $weightedUnitCost = $totalActiveKwh > 0
            ? round($totalBasketCost / $totalActiveKwh, 1)
            : 0.0;

        return [
            'periods_count'        => $rows->count(),
            'total_active_kwh'     => round($totalActiveKwh),
            'avg_monthly_kwh'      => round($rows->avg('total_active_kwh')),
            'max_demand_peak'      => round($rows->max('max_demand')),
            'avg_load_factor'      => round($rows->avg('load_factor'), 1),
            'avg_cos_phi'          => round($rows->avg('cos_phi'), 2),
            'total_energy_bills'   => round($rows->sum('energy_bill_total')),
            'total_transit_bills'  => round($rows->sum('transit_total')),
            'total_basket_cost'    => round($totalBasketCost),
            'weighted_unit_cost'   => $weightedUnitCost,
            'total_purchased_kwh'  => round($totalPurchased),
            'avg_purchase_share'   => $totalActiveKwh > 0 ? round(($totalPurchased / $totalActiveKwh) * 100, 1) : 0.0,
            'total_purchase_profit'=> round($totalProfit),
            'total_penalties'      => round($totalPenalties),
            'total_reactive_pen'   => round($rows->sum('reactive_price')),
            'total_abuse_pen'      => round($rows->sum('abuse_price')),
            'audited_count'        => $rows->where('is_audited', true)->count(),
        ];
    }

    /**
     * شناسایی نقاط اوج و رکوردهای مدیریتی در بازه انتخابی
     */
    protected function buildExtremes(Collection $rows): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        return [
            'highest_consumption' => $rows->sortByDesc('total_active_kwh')->first(),
            'lowest_consumption'  => $rows->sortBy('total_active_kwh')->first(),
            'highest_unit_cost'   => $rows->sortByDesc('unit_cost_per_kwh')->first(),
            'lowest_unit_cost'    => $rows->sortBy('unit_cost_per_kwh')->first(),
            'best_saving_period'  => $rows->sortByDesc('purchase_profit')->first(),
            'highest_demand'      => $rows->sortByDesc('max_demand')->first(),
        ];
    }

    /**
     * آماده‌سازی سری‌های داده برای نمودارهای ApexCharts در ویو و چاپ
     */
    protected function buildChartData(Collection $rows): array
    {
        return [
            'categories' => $rows->pluck('period_label')->values()->all(),
            'consumption_by_band' => [
                ['name' => 'میان‌باری', 'data' => $rows->pluck('mid_kwh')->values()->all()],
                ['name' => 'اوج‌بار',   'data' => $rows->pluck('peak_kwh')->values()->all()],
                ['name' => 'کم‌باری',   'data' => $rows->pluck('low_kwh')->values()->all()],
                ['name' => 'اوج جمعه',  'data' => $rows->pluck('friday_kwh')->values()->all()],
            ],
            'unit_cost_series'      => $rows->pluck('unit_cost_per_kwh')->values()->all(),
            'basket_cost_series'    => $rows->pluck('total_basket_cost')->values()->all(),
            'purchase_profit_series'=> $rows->pluck('purchase_profit')->values()->all(),
            'purchase_share_series' => $rows->pluck('purchase_share')->values()->all(),
            'max_demand_series'     => $rows->pluck('max_demand')->values()->all(),
            'contract_power_series' => $rows->pluck('contract_power')->values()->all(),
            'load_factor_series'    => $rows->pluck('load_factor')->values()->all(),
        ];
    }

    protected function extractTotalProfit(PurchaseProfit $profit): float
    {
        $sum = 0.0;
        foreach (\App\Models\Purchase::TYPE_TITLE as $typeId => $title) {
            $res = $profit->result($typeId);
            $sum += (float) ($res->difference ?? 0);
        }
        return $sum;
    }
}
