<?php

namespace App\Services\Report;

use Illuminate\Support\Collection;

class PeriodicNarrativeAnalyzer
{
    /**
     * تولید متن تحلیل مدیریتی و توصیه‌های بهینه‌سازی بر پایه داده‌های گزارش دوره‌ای
     */
    public function analyze(
        string $customerName,
        Collection $rows,
        array $summary,
        array $extremes
    ): array {
        if ($rows->isEmpty() || empty($summary)) {
            return [
                'executive_summary' => '',
                'insights'          => [],
            ];
        }

        $insights = [];
        $periodsCount = (int) ($summary['periods_count'] ?? $rows->count());
        $firstRow     = $rows->first();
        $lastRow      = $rows->last();

        // ۱. تحلیل روند مصرف و نوسان بهای تمام‌شده (ریال/kWh)
        $weightedUnitCost = (float) ($summary['weighted_unit_cost'] ?? 0);
        $lowestCostRow    = $extremes['lowest_unit_cost'] ?? null;
        $highestCostRow   = $extremes['highest_unit_cost'] ?? null;

        if ($periodsCount >= 2 && $firstRow && $lastRow) {
            $firstConsum = (float) ($firstRow['total_active_kwh'] ?? 0);
            $lastConsum  = (float) ($lastRow['total_active_kwh'] ?? 0);
            $consumDiffPct = $firstConsum > 0
                ? round((($lastConsum - $firstConsum) / $firstConsum) * 100, 1)
                : 0.0;

            $firstRate = (float) ($firstRow['unit_cost_per_kwh'] ?? 0);
            $lastRate  = (float) ($lastRow['unit_cost_per_kwh'] ?? 0);
            $rateDiffPct = $firstRate > 0
                ? round((($lastRate - $firstRate) / $firstRate) * 100, 1)
                : 0.0;

            $consumDirection = $consumDiffPct > 2 ? 'رشد ' . $this->fa($consumDiffPct, 1) . ' درصدی'
                : ($consumDiffPct < -2 ? 'کاهش ' . $this->fa(abs($consumDiffPct), 1) . ' درصدی' : 'ثبات نسبی');

            $insights[] = [
                'type'  => $rateDiffPct <= 5 ? 'positive' : 'warning',
                'icon'  => 'ri-line-chart-line',
                'title' => 'روند مصرف و بهای تمام‌شده انرژی',
                'text'  => sprintf(
                    'مصرف انرژی اکتیو از دوره %s تا %s دارای %s بوده و میانگین وزنی بهای تمام‌شده کل بازه %s ریال به ازای هر کیلووات‌ساعت ثبت شده است. اقتصادی‌ترین نرخ در دوره %s (%s ریال) و بیشترین نرخ در دوره %s (%s ریال) رخ داده است.',
                    $firstRow['period_label'],
                    $lastRow['period_label'],
                    $consumDirection,
                    $this->fa($weightedUnitCost, 1),
                    $lowestCostRow['period_label'] ?? '-',
                    $this->fa($lowestCostRow['unit_cost_per_kwh'] ?? 0, 1),
                    $highestCostRow['period_label'] ?? '-',
                    $this->fa($highestCostRow['unit_cost_per_kwh'] ?? 0, 1)
                ),
            ];
        } else {
            $insights[] = [
                'type'  => 'positive',
                'icon'  => 'ri-scales-3-line',
                'title' => 'شاخص بهای تمام‌شده دوره',
                'text'  => sprintf(
                    'در دوره %s، مجموع مصرف اکتیو %s کیلووات‌ساعت و بهای تمام‌شده هر کیلووات‌ساعت %s ریال محاسبه شده است.',
                    $firstRow['period_label'] ?? '-',
                    $this->fa($summary['total_active_kwh'] ?? 0),
                    $this->fa($weightedUnitCost, 1)
                ),
            ];
        }

        // ۲. تحلیل عملکرد سبد خرید (بورس و دوجانبه) و صرفه‌جویی اقتصادی
        $totalProfit     = (float) ($summary['total_purchase_profit'] ?? 0);
        $purchaseShare   = (float) ($summary['avg_purchase_share'] ?? 0);
        $gridSavingPct   = (float) ($summary['weighted_grid_saving_pct'] ?? 0);
        $basketProfitPct = (float) ($summary['overall_basket_profit_pct'] ?? 0);
        $unusedTotal     = (float) $rows->sum('unused_deduction');

        if ($purchaseShare <= 0) {
            $insights[] = [
                'type'  => 'action',
                'icon'  => 'ri-exchange-funds-line',
                'title' => 'فرصت کاهش هزینه از طریق خرید خارج از شبکه',
                'text'  => 'در بازه مورد بررسی ۱۰۰٪ انرژی مصرفی از شبکه سراسری تأمین شده است. انعقاد قراردادهای دوجانبه یا خرید از بورس انرژی می‌تواند بهای تمام‌شده برق را به شکل محسوسی کاهش دهد.',
            ];
        } elseif ($totalProfit > 0) {
            $shareAdvice = $purchaseShare < 75
                ? sprintf(' با توجه به پوشش %s درصدی مصرف، افزایش حجم خریدهای دوجانبه/بورس در بازه‌های میان‌باری و کم‌باری پتانسیل ایجاد صرفه‌جویی بیشتر را دارد.', $this->fa($purchaseShare, 1))
                : ' سطح پوشش خرید خارج از شبکه در وضعیت مطلوبی قرار دارد.';

            $savingDetail = $gridSavingPct > 0
                ? sprintf('معادل %s درصد کاهش در هزینه کل سبد و %s درصد صرفه‌جویی در انرژی پایه شبکه', $this->fa($basketProfitPct, 1), $this->fa($gridSavingPct, 1))
                : sprintf('معادل %s درصد کاهش در هزینه کل سبد انرژی', $this->fa($basketProfitPct, 1));

            $insights[] = [
                'type'  => 'positive',
                'icon'  => 'ri-funds-line',
                'title' => 'اثربخشی سبد خرید و صرفه‌جویی ریالی',
                'text'  => sprintf(
                    'تأمین %s درصد از نیاز انرژی از طریق قراردادهای خارج از شبکه، موجب %s ریال سود خالص (%s) شده است.%s',
                    $this->fa($purchaseShare, 1),
                    $this->fa($totalProfit),
                    $savingDetail,
                    $shareAdvice
                ),
            ];
        } else {
            $insights[] = [
                'type'  => 'warning',
                'icon'  => 'ri-error-warning-line',
                'title' => 'بازنگری در نرخ قراردادهای خرید انرژی',
                'text'  => sprintf(
                    'در مجموع بازه انتخابی، سبد خرید با زیان خالص %s ریال نسبت به تعرفه معادل شبکه همراه بوده است؛ بازبینی سقف قیمت خرید در تابلوی بورس و تطبیق حجم خرید با برنامه تولید ضروری است.',
                    $this->fa(abs($totalProfit))
                ),
            ];
        }

        if ($unusedTotal > 0) {
            $overBoughtPeriods = $rows->filter(fn($r) => ($r['unused_deduction'] ?? 0) > 0)->pluck('period_label')->implode('، ');
            $insights[] = [
                'type'  => 'warning',
                'icon'  => 'ri-refund-2-line',
                'title' => 'مازاد خرید و بازخرید انرژی مصرف‌نشده',
                'text'  => sprintf(
                    'در دوره‌های (%s) حجم خرید بیش از مصرف واقعی بوده و مبلغ %s ریال در قالب بستانکاری بازخرید محاسبه شده است. تنظیم دقیق‌تر حجم خرید ماهانه مانع از افت بازدهی سرمایه می‌شود.',
                    $overBoughtPeriods,
                    $this->fa($unusedTotal)
                ),
            ];
        }

        // ۳. تحلیل ضریب بار و مدیریت دیماند قراردادی
        $avgLoadFactor = (float) ($summary['avg_load_factor'] ?? 0);
        $maxDemandPeak = (float) ($summary['max_demand_peak'] ?? 0);
        $totalAbusePen = (float) ($summary['total_abuse_pen'] ?? 0);
        $abusePeriods  = $rows->filter(fn($r) => ($r['excess_demand'] ?? 0) > 0);

        if ($totalAbusePen > 0) {
            $abuseLabels = $abusePeriods->pluck('period_label')->implode('، ');
            $insights[] = [
                'type'  => 'warning',
                'icon'  => 'ri-speed-up-line',
                'title' => 'هشدار تجاوز از قدرت قراردادی و جریمه دیماند',
                'text'  => sprintf(
                    'در %s دوره (%s) دیماند ماکزیمم از سقف قرارداد فراتر رفته (پیک %s کیلووات) و مجموعاً %s ریال جریمه تجاوز از قدرت تحمیل کرده است. کنترل بارهای هم‌زمان در ساعات پیک یا درخواست افزایش قدرت مجاز توصیه می‌شود.',
                    $this->fa($abusePeriods->count()),
                    $abuseLabels,
                    $this->fa($maxDemandPeak),
                    $this->fa($totalAbusePen)
                ),
            ];
        } else {
            $lfAssessment = $avgLoadFactor >= 70
                ? 'بهره‌وری بسیار مطلوب و یکنواختی خط تولید'
                : ($avgLoadFactor >= 50 ? 'بهره‌وری متوسط با قابلیت انتقال بخشی از بار به ساعات کم‌باری' : 'پراکندگی بالای بار و سهم قابل‌توجه هزینه دیماند در بهای واحد');

            $insights[] = [
                'type'  => $avgLoadFactor >= 55 ? 'positive' : 'action',
                'icon'  => 'ri-dashboard-3-line',
                'title' => 'پایداری دیماند و وضعیت ضریب بار (Load Factor)',
                'text'  => sprintf(
                    'در تمام دوره‌های بازه، دیماند ماکزیمم (حداکثر %s کیلووات) در محدوده مجاز قرارداد کنترل شده و جریمه تجاوز از قدرت صفر بوده است. میانگین ضریب بار %s درصد است که نشان‌دهنده %s می‌باشد.',
                    $this->fa($maxDemandPeak),
                    $this->fa($avgLoadFactor, 1),
                    $lfAssessment
                ),
            ];
        }

        // ۴. تحلیل توان راکتیو، ضریب توان (Cos Phi) و پایش خزش بانک خازنی
        $avgCosPhi       = (float) ($summary['avg_cos_phi'] ?? 1);
        $totalReactivePen = (float) ($summary['total_reactive_pen'] ?? 0);
        $lowCosPeriods   = $rows->filter(fn($r) => ($r['cos_phi'] ?? 1) < 0.90);

        if ($totalReactivePen > 0 || $lowCosPeriods->isNotEmpty()) {
            $insights[] = [
                'type'  => 'warning',
                'icon'  => 'ri-alarm-warning-line',
                'title' => 'جریمه توان راکتیو و نیاز به سرویس بانک خازنی',
                'text'  => sprintf(
                    'افت ضریب توان به زیر حد مجاز ۰.۹۰ در %s دوره (میانگین بازه: %s) منجر به پرداخت %s ریال جریمه راکتیو شده است. بازدید رگولاتور و کنتاکتورهای بانک خازنی این هزینه را به صفر می‌رساند.',
                    $this->fa($lowCosPeriods->count()),
                    $this->fa($avgCosPhi, 3),
                    $this->fa($totalReactivePen)
                ),
            ];
        } else {
            // پایش روند نزولی تدریجی ضریب توان حتی در صورت نبود جریمه
            $isDriftingDown = false;
            if ($rows->count() >= 3) {
                $lastThree = $rows->take(-3)->values();
                $isDriftingDown = ($lastThree[0]['cos_phi'] > $lastThree[1]['cos_phi'])
                    && ($lastThree[1]['cos_phi'] > $lastThree[2]['cos_phi'])
                    && ($lastThree[2]['cos_phi'] <= 0.93);
            }

            $insights[] = [
                'type'  => $isDriftingDown ? 'action' : 'positive',
                'icon'  => 'ri-shield-check-line',
                'title' => $isDriftingDown ? 'پایش پیشگیرانه بانک خازنی (روند نزولی Cos Φ)' : 'عملکرد مطلوب بانک خازنی و ضریب توان',
                'text'  => $isDriftingDown
                    ? sprintf('با وجود صفر بودن جریمه راکتیو، ضریب توان در ۳ دوره اخیر روند نزولی داشته و به %s رسیده است؛ بازدید دوره‌ای خازن‌ها برای جلوگیری از جریمه در ماه آینده توصیه می‌شود.', $this->fa($lastRow['cos_phi'] ?? $avgCosPhi, 3))
                    : sprintf('میانگین ضریب توان در کل بازه %s حفظ شده و هیچ‌گونه جریمه توان راکتیو به مشترک تحمیل نشده است.', $this->fa($avgCosPhi, 3)),
            ];
        }

        // ۵. ساخت پاراگراف جمع‌بندی رسمی هیئت‌مدیره
        $executiveSummary = $this->buildExecutiveParagraph($customerName, $rows, $summary, $weightedUnitCost, $totalProfit, $purchaseShare, $avgLoadFactor, $avgCosPhi);

        return [
            'executive_summary' => $executiveSummary,
            'insights'          => $insights,
        ];
    }

    protected function buildExecutiveParagraph(
        string $customerName,
        Collection $rows,
        array $summary,
        float $weightedUnitCost,
        float $totalProfit,
        float $purchaseShare,
        float $avgLoadFactor,
        float $avgCosPhi
    ): string {
        $fromLabel     = $rows->first()['period_label'] ?? '-';
        $toLabel       = $rows->last()['period_label'] ?? '-';
        $periodsCount  = (int) ($summary['periods_count'] ?? 1);
        $totalConsum   = (float) ($summary['total_active_kwh'] ?? 0);
        $totalBasket   = (float) ($summary['total_basket_cost'] ?? 0);
        $totalPenalties = (float) ($summary['total_penalties'] ?? 0);

        $periodPhrase = $periodsCount > 1
            ? sprintf('طی %s دوره مورد بررسی (از %s تا %s)', $this->fa($periodsCount), $fromLabel, $toLabel)
            : sprintf('در دوره %s', $fromLabel);

        $profitClause = $totalProfit >= 0
            ? sprintf('تأمین %s درصد از انرژی از محل خریدهای بورس و دوجانبه، %s ریال سود خالص نسبت به تعرفه شبکه ایجاد کرده است.', $this->fa($purchaseShare, 1), $this->fa($totalProfit))
            : sprintf('سبد خرید انرژی با %s ریال اختلاف منفی نسبت به تعرفه معادل شبکه ثبت شده است.', $this->fa(abs($totalProfit)));

        $penaltyClause = $totalPenalties > 0
            ? sprintf('در بخش فنی، مجموعاً %s ریال جریمه (راکتیو و تجاوز از قدرت) ثبت شده که با مدیریت دیماند و اصلاح ضریب توان (میانگین %s) قابل حذف است.', $this->fa($totalPenalties), $this->fa($avgCosPhi, 2))
            : sprintf('در بخش فنی، شاخص‌های ضریب توان (میانگین %s) و ضریب بار (%s درصد) در وضعیت پایدار قرار داشته و جرایم فنی صفر بوده است.', $this->fa($avgCosPhi, 2), $this->fa($avgLoadFactor, 1));

        return sprintf(
            '%s، مجموع مصرف انرژی اکتیو %s برابر با %s کیلووات‌ساعت و ارزش کل سبد تأمین برق %s ریال (با میانگین وزنی بهای تمام‌شده %s ریال بر کیلووات‌ساعت) بوده است. %s %s',
            $periodPhrase,
            $customerName,
            $this->fa($totalConsum),
            $this->fa($totalBasket),
            $this->fa($weightedUnitCost, 1),
            $profitClause,
            $penaltyClause
        );
    }

    protected function fa(float|int $number, int $decimals = 0): string
    {
        $formatted = number_format((float) $number, $decimals, '.', ',');
        return str_replace(
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            $formatted
        );
    }
}
