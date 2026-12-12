<?php

namespace App\Services\Report;

use App\DTO\Report\PeriodicReportResult;
use App\Models\Consumption;
use App\Models\Customer;
use App\Models\Period;
use App\Models\Purchase;
use App\Services\Bill\BillAuditService;
use App\Services\Bill\CustomerBillService;
use Illuminate\Support\Collection;
use RuntimeException;

class PeriodicReportService
{
    public function __construct(
        protected CustomerBillService $billService,
        protected BillAuditService $auditService,
        protected PeriodicNarrativeAnalyzer $narrativeAnalyzer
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
            ->with(['purchases', 'period', 'customer', 'extraItems'])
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

        $rows           = collect();
        $skippedPeriods = [];

        foreach ($consumptions as $consumption) {
            try {
                $rows->push($this->buildPeriodRow($consumption));
            } catch (RuntimeException $e) {
                $period      = $consumption->period;
                $periodLabel = $period
                    ? ($period->name ?? ($period->month_name . ' ' . $period->year))
                    : ('دوره #' . $consumption->period_id);

                $skippedPeriods[] = [
                    'period_id'    => $period?->id,
                    'period_label' => $periodLabel,
                    'reason'       => $e->getMessage(),
                ];
            }
        }


        $summary  = $this->buildSummary($rows);
        $extremes = $this->buildExtremes($rows);
        $analysis = $this->narrativeAnalyzer->analyze($customer->name, $rows, $summary, $extremes);

        return new PeriodicReportResult(
            customer:       $customer,
            fromPeriod:     $fromPeriod ?? $consumptions->first()?->period,
            toPeriod:       $toPeriod ?? $consumptions->last()?->period,
            rows:           $rows,
            summary:        $summary,
            extremes:       $extremes,
            charts:         $this->buildChartData($rows, $summary),
            skippedPeriods: $skippedPeriods,
            analysis:       $analysis
        );


    }

    /**
     * پردازش و استخراج شاخص‌های ۶ تب برای یک دوره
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
        $periodHours = $dayCount * 24;

        // ۱. مصرف ۴ بازه و سهم هر بازه
        $midKwh      = round($bill->consum->mid);
        $peakKwh     = round($bill->consum->peak);
        $lowKwh      = round($bill->consum->low);
        $fridayKwh   = round($bill->consum->friday);
        $totalActive = round($bill->totalActiveConsumption());

        $midShare    = $totalActive > 0 ? round(($midKwh / $totalActive) * 100, 1) : 0.0;
        $peakShare   = $totalActive > 0 ? round(($peakKwh / $totalActive) * 100, 1) : 0.0;
        $lowShare    = $totalActive > 0 ? round(($lowKwh / $totalActive) * 100, 1) : 0.0;
        $fridayShare = $totalActive > 0 ? round(($fridayKwh / $totalActive) * 100, 1) : 0.0;

        // ۲. جزئیات اجزای تشکیل‌دهنده سبد هزینه (برای تب بهای تمام‌شده)
        $rawBreakdown    = $costPerKw->percent();
        $costComponents  = [];
        $totalBasketCost = 0.0;

        foreach ($rawBreakdown as $label => $item) {
            $price = round((float) ($item['price'] ?? 0));
            $pct   = round((float) ($item['percent'] ?? 0), 1);
            $totalBasketCost += $price;

            $costComponents[$label] = [
                'price'   => $price,
                'percent' => $pct,
            ];
        }

        // ۳. خرید به تفکیک نوع قرارداد و سود خالص (برای تب خرید و سود)
        $contractsBreakdown = [];
        $totalProfitFromTypes = 0.0;

        foreach (Purchase::TYPE_TITLE as $typeId => $title) {
            $res    = $profit->result($typeId);
            $kwh    = round((float) ($res->amountPurchase ?? 0));
            $cost   = round((float) ($res->purchaseCost ?? 0));
            $diff   = round((float) ($res->difference ?? 0));
            $gridEq = $kwh > 0 ? round($cost + $diff) : 0.0;

            $totalProfitFromTypes += $diff;

            $contractsBreakdown[$typeId] = [
                'type_id'         => $typeId,
                'title'           => $title,
                'kwh'             => $kwh,
                'purchase_cost'   => $cost,
                'grid_equiv_cost' => $gridEq,
                'profit'          => $diff,
                'percent'         => round((float) ($res->percent ?? 0), 1),
            ];
        }

        $purchasedKwh          = round($bill->purchases ? $bill->purchases->totalKWh() : 0.0);
        $purchaseCost          = round($bill->purchases ? $bill->purchases->totalCost() : 0.0);
        $purchaseProfit        = round((float) ($profit->totalProfit ?? $totalProfitFromTypes));
        $withoutPurchaseCost   = round($totalBasketCost + $purchaseProfit);
        $gridBaseSavingPercent = round((float) $profit->electricPriceBenefitPercent(), 1);
        $basketProfitPercent   = $totalBasketCost > 0
            ? round(($purchaseProfit / $totalBasketCost) * 100, 1)
            : 0.0;

        // ۴. شاخص‌های ضریب بار و جرایم فنی
        $contractPower  = round($bill->contractPower());
        $maxDemand      = round($bill->maxDemand());
        $excessDemand   = round($bill->excessDemand());
        $reservePower   = max(0, $contractPower - $maxDemand);
        $lfSummary      = $bill->loadFactorSummary();

        return [
            'consumption_id'           => $consumption->id,
            'period_id'                => $period?->id,
            'period_label'             => $periodLabel,
            'year'                     => $period?->year,
            'month'                    => $period?->month,
            'days_count'               => $dayCount,
            'period_hours'             => $periodHours,

            // تب ۲: روند مصرف
            'mid_kwh'                  => $midKwh,
            'peak_kwh'                 => $peakKwh,
            'low_kwh'                  => $lowKwh,
            'friday_kwh'               => $fridayKwh,
            'mid_share'                => $midShare,
            'peak_share'               => $peakShare,
            'low_share'                => $lowShare,
            'friday_share'             => $fridayShare,
            'total_active_kwh'         => $totalActive,
            'change_percent'           => round((float) $this->billService->consumptionChangePercent($consumption), 1),

            // تب ۳: خرید و سود
            'purchased_kwh'            => $purchasedKwh,
            'purchase_share'           => $totalActive > 0 ? round(($purchasedKwh / $totalActive) * 100, 1) : 0.0,
            'purchase_cost'            => $purchaseCost,
            'unused_deduction'         => round($bill->unUsedPurchaseDeduction),
            'without_purchase_cost'    => $withoutPurchaseCost,
            'purchase_profit'          => $purchaseProfit,
            'grid_base_saving_percent' => $gridBaseSavingPercent,
            'basket_profit_percent'    => $basketProfitPercent,
            'contracts'                => $contractsBreakdown,

            // تب ۴: بهای تمام‌شده و اجزای سبد
            'energy_bill_total'        => round($bill->totalPrice()),
            'transit_total'            => round($bill->transitTotalPrice()),
            'is_unified_bill'          => $bill->isUnifiedBill(),
            'total_basket_cost'        => round($totalBasketCost),
            'unit_cost_per_kwh'        => round((float) $costPerKw->cost(), 1),
            'cost_components'          => $costComponents,

            // تب ۵: ضریب بار و دیماند
            'avg_power_kw'             => round($bill->consum->averageKWhPerHour($dayCount), 1),
            'contract_power'           => $contractPower,
            'max_demand'               => $maxDemand,
            'reserve_power'            => $reservePower,
            'excess_demand'            => $excessDemand,
            'load_factor'              => round($bill->loadFactor(), 1),
            'lf_status_label'          => $lfSummary['status_label'] ?? '-',

            // تب ۶: جرایم و شاخص‌های فنی
            'reactive_kvarh'           => round($bill->reactiveKvarh()),
            'cos_phi'                  => round($bill->cosPhi(), 3),
            'loss_factor'              => round((float) ($bill->details['loss_factor'] ?? 0), 4),
            'reactive_price'           => round($bill->reactivePrice),
            'abuse_price'              => round($bill->abuseOfPowerPrice),
            'total_penalties'          => round($bill->reactivePrice + $bill->abuseOfPowerPrice),

            // ممیزی
            'is_audited'               => (bool) ($audit->isAudited && (!$audit->hasOfficialTransitBill || $audit->isTransitAudited)),
        ];
    }

    /**
     * محاسبه شاخص‌های تجمیعی، میانگین‌های وزنی و تجمیع قراردادها در کل بازه
     */
    protected function buildSummary(Collection $rows): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $totalActiveKwh      = $rows->sum('total_active_kwh');
        $totalBasketCost     = $rows->sum('total_basket_cost');
        $totalPurchased      = $rows->sum('purchased_kwh');
        $totalPurchaseCost   = $rows->sum('purchase_cost');
        $totalProfit         = $rows->sum('purchase_profit');
        $totalWithoutBuyCost = $rows->sum('without_purchase_cost');
        $totalPenalties      = $rows->sum('total_penalties');

        $weightedUnitCost = $totalActiveKwh > 0
            ? round($totalBasketCost / $totalActiveKwh, 1)
            : 0.0;

        $weightedGridSavingPercent = $totalActiveKwh > 0
            ? round($rows->sum(fn($r) => $r['grid_base_saving_percent'] * $r['total_active_kwh']) / $totalActiveKwh, 1)
            : 0.0;

        $overallBasketProfitPercent = $totalBasketCost > 0
            ? round(($totalProfit / $totalBasketCost) * 100, 1)
            : 0.0;

        // تجمیع خرید و سود به تفکیک ۱۰ نوع قرارداد در کل بازه
        $contractTotals = [];
        foreach (Purchase::TYPE_TITLE as $typeId => $title) {
            $sumKwh    = $rows->sum(fn($r) => $r['contracts'][$typeId]['kwh'] ?? 0);
            $sumCost   = $rows->sum(fn($r) => $r['contracts'][$typeId]['purchase_cost'] ?? 0);
            $sumGridEq = $rows->sum(fn($r) => $r['contracts'][$typeId]['grid_equiv_cost'] ?? 0);
            $sumDiff   = $rows->sum(fn($r) => $r['contracts'][$typeId]['profit'] ?? 0);

            if ($sumKwh > 0 || $sumCost > 0 || $sumDiff != 0) {
                $contractTotals[$typeId] = [
                    'type_id'         => $typeId,
                    'title'           => $title,
                    'kwh'             => round($sumKwh),
                    'purchase_cost'   => round($sumCost),
                    'grid_equiv_cost' => round($sumGridEq),
                    'profit'          => round($sumDiff),
                    'saving_percent'  => $sumGridEq > 0 ? round(($sumDiff / $sumGridEq) * 100, 1) : 0.0,
                ];
            }
        }

        // استخراج تمام سرفصل‌های هزینه موجود در بازه و جمع هر سرفصل
        $costHeaderTotals = [];
        $costHeaderTotals = [];
        foreach ($rows as $r) {
            foreach ($r['cost_components'] as $label => $comp) {
                if (!isset($costHeaderTotals[$label])) {
                    $costHeaderTotals[$label] = 0.0;
                }
                $costHeaderTotals[$label] += (float) ($comp['price'] ?? 0);
            }
        }
        $costHeaderTotals = array_filter($costHeaderTotals, fn($val) => round($val) != 0);

        return [
            'periods_count'             => $rows->count(),
            'total_hours'               => $rows->sum('period_hours'),
            'total_active_kwh'          => round($totalActiveKwh),
            'avg_monthly_kwh'           => round($rows->avg('total_active_kwh')),
            'avg_power_kw'              => round($rows->avg('avg_power_kw'), 1),
            'max_demand_peak'           => round($rows->max('max_demand')),
            'avg_load_factor'           => round($rows->avg('load_factor'), 1),
            'avg_cos_phi'               => round($rows->avg('cos_phi'), 3),
            'total_reactive_kvarh'      => round($rows->sum('reactive_kvarh')),
            'total_energy_bills'        => round($rows->sum('energy_bill_total')),
            'total_transit_bills'       => round($rows->where('is_unified_bill', false)->sum('transit_total')),
            'total_basket_cost'         => round($totalBasketCost),
            'weighted_unit_cost'        => $weightedUnitCost,
            'total_purchased_kwh'       => round($totalPurchased),
            'total_purchase_cost'       => round($totalPurchaseCost),
            'total_without_buy_cost'    => round($totalWithoutBuyCost),
            'avg_purchase_share'        => $totalActiveKwh > 0 ? round(($totalPurchased / $totalActiveKwh) * 100, 1) : 0.0,
            'total_purchase_profit'     => round($totalProfit),
            'weighted_grid_saving_pct'  => $weightedGridSavingPercent,
            'overall_basket_profit_pct' => $overallBasketProfitPercent,
            'total_penalties'           => round($totalPenalties),
            'total_reactive_pen'        => round($rows->sum('reactive_price')),
            'total_abuse_pen'           => round($rows->sum('abuse_price')),
            'audited_count'             => $rows->where('is_audited', true)->count(),
            'contract_totals'           => $contractTotals,
            'cost_header_totals'        => $costHeaderTotals,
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
            'highest_consumption'    => $rows->sortByDesc('total_active_kwh')->first(),
            'lowest_consumption'     => $rows->sortBy('total_active_kwh')->first(),
            'highest_unit_cost'      => $rows->sortByDesc('unit_cost_per_kwh')->first(),
            'lowest_unit_cost'       => $rows->sortBy('unit_cost_per_kwh')->first(),
            'best_saving_period'     => $rows->sortByDesc('purchase_profit')->first(),
            'best_grid_saving_pct'   => $rows->sortByDesc('grid_base_saving_percent')->first(),
            'best_basket_profit_pct' => $rows->sortByDesc('basket_profit_percent')->first(),
            'highest_demand'         => $rows->sortByDesc('max_demand')->first(),
            'best_load_factor'       => $rows->sortByDesc('load_factor')->first(),
        ];
    }

    /**
     * آماده‌سازی سری‌های داده برای نمودارهای هر تب
     */
    protected function buildChartData(Collection $rows, array $summary): array
    {
        $costLabels = array_keys($summary['cost_header_totals'] ?? []);
        $costStackedSeries = [];

        foreach ($costLabels as $label) {
            $costStackedSeries[] = [
                'name' => $label,
                'type' => 'column',
                'data' => $rows->map(fn($r) => round((float) ($r['cost_components'][$label]['price'] ?? 0)))->values()->all(),
            ];
        }

        return [
            'categories' => $rows->pluck('period_label')->values()->all(),

            // نمودار تب ۲: روند مصرف
            'consumption_by_band' => [
                ['name' => 'میان‌باری', 'data' => $rows->pluck('mid_kwh')->values()->all()],
                ['name' => 'اوج‌بار',   'data' => $rows->pluck('peak_kwh')->values()->all()],
                ['name' => 'کم‌باری',   'data' => $rows->pluck('low_kwh')->values()->all()],
                ['name' => 'اوج جمعه',  'data' => $rows->pluck('friday_kwh')->values()->all()],
            ],

            // نمودار تب ۳: خرید و سود
            'without_purchase_series'  => $rows->pluck('without_purchase_cost')->values()->all(),
            'basket_cost_series'       => $rows->pluck('total_basket_cost')->values()->all(),
            'purchase_profit_series'   => $rows->pluck('purchase_profit')->values()->all(),
            'grid_base_saving_series'  => $rows->pluck('grid_base_saving_percent')->values()->all(),
            'basket_profit_pct_series' => $rows->pluck('basket_profit_percent')->values()->all(),

            // نمودار تب ۴: بهای تمام‌شده و اجزای سبد
            'unit_cost_series'         => $rows->pluck('unit_cost_per_kwh')->values()->all(),
            'cost_stacked_series'      => $costStackedSeries,

            // نمودار تب ۵: ضریب بار و دیماند
            'max_demand_series'        => $rows->pluck('max_demand')->values()->all(),
            'contract_power_series'    => $rows->pluck('contract_power')->values()->all(),
            'avg_power_series'         => $rows->pluck('avg_power_kw')->values()->all(),
            'load_factor_series'       => $rows->pluck('load_factor')->values()->all(),

            // نمودار تب ۶: جرایم و ضریب توان
            'reactive_penalty_series'  => $rows->pluck('reactive_price')->values()->all(),
            'abuse_penalty_series'     => $rows->pluck('abuse_price')->values()->all(),
            'cos_phi_series'           => $rows->pluck('cos_phi')->values()->all(),
        ];
    }
}
