<?php

namespace App\Services\Dashboard;

use App\Contracts\UserManagement\PackageSubscriptionInterface;
use App\Models\Consumption;
use App\Models\Customer;
use App\Models\Period;
use App\Models\PeriodType;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserPackage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(
        private readonly PackageSubscriptionInterface $packageService
    ) {}

    public function buildDashboardData(User $user, ?int $selectedCustomerId = null): array
    {
        // واکشی خودکار مشترکین مجاز کاربر از طریق AccessibleCustomerScope
        $customers = Customer::all();
        $allowedCustomerIds = $customers->pluck('id')->all();

        $selectedCustomer = ($selectedCustomerId && in_array($selectedCustomerId, $allowedCustomerIds, true))
            ? $customers->firstWhere('id', $selectedCustomerId)
            : null;

        $targetCustomerIds = $selectedCustomer
            ? [$selectedCustomer->id]
            : $allowedCustomerIds;

        $baseQuery = Consumption::query()->whereIn('customer_id', $targetCustomerIds);

        // استخراج تا ۱۸ دوره اخیر برای نمایش روان و پیوسته نمودار روند مصرف کل
        $recentPeriodIds = (clone $baseQuery)
            ->select('period_id')
            ->distinct()
            ->orderByDesc('period_id')
            ->limit(18)
            ->pluck('period_id')
            ->all();

        $latestPeriodId   = $recentPeriodIds[0] ?? null;
        $previousPeriodId = $recentPeriodIds[1] ?? null;

        $kpis   = $this->calculateKpis($baseQuery, $targetCustomerIds, $latestPeriodId, $previousPeriodId);
        $charts = $this->buildChartsData($baseQuery, array_reverse($recentPeriodIds));

        $recentRecords = (clone $baseQuery)
            ->with(['customer', 'period', 'purchases'])
            ->orderByDesc('period_id')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(function (Consumption $row) {
                $row->computed_active_kwh    = $this->getActiveKwh($row);
                $row->computed_purchased_kwh = $this->getPurchasedKwh($row);
                $row->computed_total_cost    = $this->getConsumptionTotalCost($row);
                $row->computed_unit_cost     = $row->computed_active_kwh > 0
                    ? round($row->computed_total_cost / $row->computed_active_kwh, 1)
                    : 0;
                return $row;
            });

        $activePackage = $user->isSuperAdmin()
            ? null
            : $this->packageService->getActiveSubscription($user);

        $adminStats = $user->isSuperAdmin()
            ? $this->buildSuperAdminStats()
            : null;

        return [
            'customers'        => $customers,
            'selectedCustomer' => $selectedCustomer,
            'activePackage'    => $activePackage,
            'kpis'             => $kpis,
            'charts'           => $charts,
            'recentRecords'    => $recentRecords,
            'adminStats'       => $adminStats,
        ];
    }

    private function calculateKpis(
        Builder $baseQuery,
        array $targetCustomerIds,
        ?int $latestPeriodId,
        ?int $previousPeriodId
    ): array {
        if (!$latestPeriodId || empty($targetCustomerIds)) {
            return [
                'latest_period_title' => '—',
                'total_active_kwh'    => 0,
                'consumption_growth'  => 0,
                'purchased_kwh'       => 0,
                'bilateral_kwh'       => 0,
                'bourse_kwh'          => 0,
                'purchase_share'      => 0,
                'unit_cost_per_kwh'   => 0,
                'prev_unit_cost'      => 0,
                'total_period_cost'   => 0,
                'max_use_power'       => 0,
                'avg_cos_phi'         => 1.00,
            ];
        }

        $latestPeriod = Period::find($latestPeriodId);
        $latestRows   = (clone $baseQuery)->with('purchases')->where('period_id', $latestPeriodId)->get();
        $prevRows     = $previousPeriodId
            ? (clone $baseQuery)->with('purchases')->where('period_id', $previousPeriodId)->get()
            : collect();

        $latestActive   = $latestRows->sum(fn (Consumption $c) => $this->getActiveKwh($c));
        $prevActive     = $prevRows->sum(fn (Consumption $c) => $this->getActiveKwh($c));
        $latestReactive = $latestRows->sum(fn (Consumption $c) => (float) $c->reactive_use);

        $growth = $prevActive > 0
            ? round((($latestActive - $prevActive) / $prevActive) * 100, 1)
            : 0;

        // محاسبه دقیق خریدهای خارج از شبکه و تفکیک دوجانبه و بورس
        $purchasedKwh = $latestRows->sum(fn (Consumption $c) => $this->getPurchasedKwh($c));
        $bilateralKwh = $latestRows->sum(fn (Consumption $c) => $this->getPurchasedKwhByTypes($c, [Purchase::TYPE_BILATERAL]));
        $bourseKwh    = $latestRows->sum(fn (Consumption $c) => $this->getPurchasedKwhByTypes($c, [
            Purchase::TYPE_BOURSE,
            Purchase::TYPE_GREEN_BOURSE,
            Purchase::TYPE_FREE_BOARD,
        ]));

        $purchaseShare = $latestActive > 0 ? round(($purchasedKwh / $latestActive) * 100, 1) : 0;

        // محاسبه بهای تمام‌شده هر کیلووات‌ساعت (ریال/kWh)
        $latestTotalCost = $latestRows->sum(fn (Consumption $c) => $this->getConsumptionTotalCost($c));
        $prevTotalCost   = $prevRows->sum(fn (Consumption $c) => $this->getConsumptionTotalCost($c));

        $unitCost     = $latestActive > 0 ? round($latestTotalCost / $latestActive, 1) : 0;
        $prevUnitCost = $prevActive > 0 ? round($prevTotalCost / $prevActive, 1) : 0;

        // محاسبه ضریب توان میانگین
        $apparentEnergy = sqrt(($latestActive ** 2) + ($latestReactive ** 2));
        $avgCosPhi      = $apparentEnergy > 0 ? round($latestActive / $apparentEnergy, 2) : 1.00;

        return [
            'latest_period_title' => $this->formatPeriodTitle($latestPeriod),
            'total_active_kwh'    => $latestActive,
            'consumption_growth'  => $growth,
            'purchased_kwh'       => $purchasedKwh,
            'bilateral_kwh'       => $bilateralKwh,
            'bourse_kwh'          => $bourseKwh,
            'purchase_share'      => $purchaseShare,
            'unit_cost_per_kwh'   => $unitCost,
            'prev_unit_cost'      => $prevUnitCost,
            'total_period_cost'   => $latestTotalCost,
            'max_use_power'       => (float) $latestRows->max('use_power'),
            'avg_cos_phi'         => $avgCosPhi,
        ];
    }

    private function buildChartsData(Builder $baseQuery, array $orderedPeriodIds): array
    {
        if (empty($orderedPeriodIds)) {
            return [
                'categories' => [],
                'total_kwh'  => [],
                'mid_kwh'    => 0,
                'pik_kwh'    => 0,
                'low_kwh'    => 0,
                'friday_kwh' => 0,
            ];
        }

        $periods = Period::whereIn('id', $orderedPeriodIds)->get()->keyBy('id');
        $rows    = (clone $baseQuery)
            ->whereIn('period_id', $orderedPeriodIds)
            ->get()
            ->groupBy('period_id');

        $categories = [];
        $totalKwh   = [];

        foreach ($orderedPeriodIds as $pid) {
            $categories[] = $this->formatPeriodTitle($periods->get($pid));

            /** @var Collection<int, Consumption> $periodRows */
            $periodRows = $rows->get($pid, collect());
            $totalKwh[] = round($periodRows->sum(fn (Consumption $c) => $this->getActiveKwh($c)));
        }

        $latestId   = end($orderedPeriodIds);
        $latestRows = $rows->get($latestId, collect());

        return [
            'categories' => $categories,
            'total_kwh'  => $totalKwh,
            'mid_kwh'    => round($latestRows->sum('all_mid_use')),
            'pik_kwh'    => round($latestRows->sum('all_pik_use')),
            'low_kwh'    => round($latestRows->sum('all_low_use')),
            'friday_kwh' => round($latestRows->sum('all_friday_use')),
        ];
    }

    public function getActiveKwh(Consumption $c): float
    {
        return (float) $c->all_mid_use
            + (float) $c->all_pik_use
            + (float) $c->all_low_use
            + (float) $c->all_friday_use;
    }

    /**
     * محاسبه دقیق کل انرژی خریداری‌شده از مدل Purchase
     */
    public function getPurchasedKwh(Consumption $c): float
    {
        return $c->purchases->sum(fn (Purchase $p) => $this->extractPurchaseUsage($p));
    }

    /**
     * محاسبه انرژی خریداری‌شده به تفکیک نوع قرارداد (بورس، دوجانبه و...)
     */
    public function getPurchasedKwhByTypes(Consumption $c, array $types): float
    {
        return $c->purchases
            ->whereIn('type', $types)
            ->sum(fn (Purchase $p) => $this->extractPurchaseUsage($p));
    }

    private function extractPurchaseUsage(Purchase $p): float
    {
        $bandedUsage = (float) $p->mid_usage
            + (float) $p->peak_usage
            + (float) $p->low_usage
            + (float) $p->friday_usage;

        return $bandedUsage > 0 ? $bandedUsage : (float) $p->all_usage;
    }

    /**
     * محاسبه مجموع هزینه دوره (قبض رسمی انرژی + ترانزیت + هزینه قراردادهای خرید)
     */
    public function getConsumptionTotalCost(Consumption $c): float
    {
        $energyBillCost  = $this->extractBillAmount($c->official_energy_bill);
        $transitBillCost = $c->isUnifiedBill() ? 0 : $this->extractBillAmount($c->official_transit_bill);

        $purchasesCost = $c->purchases->sum(function (Purchase $p) {
            return ((float) $p->mid_usage * (float) $p->mid_rate)
                + ((float) $p->peak_usage * (float) $p->peak_rate)
                + ((float) $p->low_usage * (float) $p->low_rate)
                + ((float) $p->friday_usage * (float) $p->friday_rate);
        });

        return $energyBillCost + $transitBillCost + $purchasesCost;
    }

    private function extractBillAmount(array $billData): float
    {
        if (empty($billData)) {
            return 0;
        }

        foreach (['period_amount', 'total_amount', 'payable_amount', 'amount', 'total'] as $key) {
            if (isset($billData[$key]) && is_numeric($billData[$key]) && (float) $billData[$key] > 0) {
                return (float) $billData[$key];
            }
        }

        return 0;
    }

    private function formatPeriodTitle(?Period $period): string
    {
        if (!$period) {
            return '—';
        }
        if (!empty($period->name)) {
            return $period->name;
        }

        $monthTitle = $period->month_name
            ?? (class_exists(PeriodType::class) ? (PeriodType::MONTH_TITLE[$period->month] ?? $period->month) : $period->month);

        return trim("{$monthTitle} {$period->year}");
    }

    private function buildSuperAdminStats(): array
    {
        return [
            'active_users_count'  => User::where('is_active', true)->count(),
            'all_customers_count' => Customer::withoutAccessFilter()->count(),
            'expiring_packages'   => UserPackage::with(['user', 'package'])
                ->currentlyValid()
                ->where('expires_at', '<=', now()->addDays(7))
                ->orderBy('expires_at')
                ->get(),
        ];
    }
}
