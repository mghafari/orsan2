<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Period;
use Illuminate\Support\Facades\DB;

class PeriodRateService
{
    /**
     * واکشی و تجمیع نرخ‌ها و ساعات برای یک مشترک و دوره خاص
     */
    public function getRatesForCustomerAndPeriod(int $customerId, int $periodId): array
    {
        $customer = Customer::with('customerGroups')->find($customerId);
        if (!$customer) {
            return [];
        }

        // ۱. پیدا کردن گروه‌های مرتبط با مشترک همراه با گروه عمومی
        $groupIds = $customer->customerGroups->pluck('id')->toArray();

        // گروه عمومی (با اولویت ۱) همیشه پایه است
        $generalGroupId = CustomerGroup::where('name', 'عمومی')->value('id') ?? 10;
        if (!in_array($generalGroupId, $groupIds)) {
            $groupIds[] = $generalGroupId;
        }

        // مرتب‌سازی گروه‌ها بر اساس اولویت صعودی (اولویت کمتر پایه است، اولویت بالاتر بازنویسی می‌کند)
        $orderedGroups = CustomerGroup::whereIn('id', $groupIds)
            ->orderBy('priority', 'asc')
            ->get();

        // ۲. واکشی داده‌های period_terms به ترتیب اولویت و جایگزینی مقادیر
        $mergedRates = [];

        foreach ($orderedGroups as $group) {
            $terms = DB::table('period_terms')
                ->join('term_settings', 'period_terms.term_setting_id', '=', 'term_settings.id')
                ->where('period_terms.period_id', $periodId)
                ->where('period_terms.customer_group_id', $group->id)
                ->select('term_settings.key_name', 'period_terms.value')
                ->get();

            foreach ($terms as $term) {
                // اگر مقداری در گروه بالاتر وجود داشت، مقدار قبلی را بازنویسی می‌کند
                if (!is_null($term->value)) {
                    $mergedRates[$term->key_name] = (float) $term->value;
                }
            }
        }

        // ۳. محاسبه دقیق ساعات کاری دوره بر اساس داده‌های استخراج شده
        $hours = $this->calculateTotalPeriodHours($mergedRates);
        $hasFriday = 1;
        if (isset($mergedRates['friday_count']) && (float)$mergedRates['friday_count'] === 0.0) {
            $hasFriday = 0;
        }

        return [
            'rates' => $mergedRates,
            'hours' => $hours,
            'flags' => [
                'has_friday' => $hasFriday,
            ]
        ];
    }

    /**
     * محاسبه مجموع ساعات دوره از روی ساعات روزانه و تعداد روزها
     */
    private function calculateTotalPeriodHours(array $rates): array
    {
        $dayCount = (int) ($rates['day_count'] ?? 30);
        $fridayCount = (int) ($rates['friday_count'] ?? 4);

        $workingDays = max(0, $dayCount - $fridayCount);

        $dailyPeak = $rates['peak_hour_count'] ?? 0;
        $dailyMid  = $rates['mid_hour_count'] ?? 0;
        $dailyLow  = $rates['low_hour_count'] ?? 0;

        return [
            'mid'    => round($workingDays * $dailyMid, 2),
            'peak'   => round($workingDays * $dailyPeak, 2),
            'low'    => round($workingDays * $dailyLow, 2),
            'friday' => round($fridayCount * 24, 2),
            'total'  => round($dayCount * 24, 2)
        ];
    }

    /**
     * متد کمکی برای پذیرش مستقیم نمونه‌های مدل Customer و Period
     */
    public function getRatesForCustomer(Customer $customer, Period $period): array
    {
        return $this->getRatesForCustomerAndPeriod($customer->id, $period->id);
    }
}
