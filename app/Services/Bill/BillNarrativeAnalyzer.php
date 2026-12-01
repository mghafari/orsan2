<?php

namespace App\Services\Bill;

use App\Models\Purchase;
use App\Services\Report\CostPerKW;
use App\Services\Report\PurchaseProfit;

class BillNarrativeAnalyzer
{
    /**
     * تولید تحلیل مدیریتی و توصیه‌های بهینه‌سازی هوشمند برای صورتحساب یک دوره
     */
    public function analyze(
        object $bill,
        PurchaseProfit $profit,
        CostPerKW $costPerKw,
        object $audit,
        ?Rate $rate = null,
        ?float $changePercent = null,
        string $customerName = '',
        string $periodLabel = ''
    ): array {
        $insights = [];

        $totalActive   = (float) $bill->totalActiveConsumption();
        $costBreakdown = $costPerKw->percent();
        $totalBasket   = (float) array_sum(array_column($costBreakdown, 'price'));
        $unitCost      = (float) $costPerKw->cost();

        // ۱. تحلیل مصرف، سهم اوج‌بار و بهای تمام‌شده دوره
        $bandPercents = $bill->consum->percent();
        $peakShare    = (float) ($bandPercents['peak'] ?? 0);

        $changeClause = '';
        if ($changePercent !== null && abs($changePercent) >= 0.5) {
            $dir = $changePercent > 0 ? 'افزایش' : 'کاهش';
            $changeClause = sprintf(' (%s %s درصدی نسبت به دوره قبل)', $dir, $this->fa(abs($changePercent), 1));
        }

        $peakAdvice = $peakShare >= 22
            ? sprintf(' سهم بالای مصرف در ساعات اوج‌بار (%s درصد) هزینه انرژی را افزایش داده است؛ انتقال بخشی از شیفت‌های پرمصرف به ساعات کم‌باری توصیه می‌شود.', $this->fa($peakShare, 1))
            : sprintf(' سهم مصرف اوج‌بار (%s درصد) در محدوده متعادل قرار دارد.', $this->fa($peakShare, 1));

        $insights[] = [
            'type'  => $peakShare >= 22 ? 'action' : 'positive',
            'icon'  => 'ri-scales-3-line',
            'title' => 'الگوی مصرف و بهای تمام‌شده هر کیلووات‌ساعت',
            'text'  => sprintf(
                'مجموع مصرف اکتیو دوره %s کیلووات‌ساعت%s و ارزش کل سبد تأمین برق %s ریال با بهای تمام‌شده %s ریال بر کیلووات‌ساعت محاسبه شده است.%s',
                $this->fa($totalActive),
                $changeClause,
                $this->fa($totalBasket),
                $this->fa($unitCost, 1),
                $peakAdvice
            ),
        ];

        // ۲. تحلیل عملکرد سبد خرید (بورس انرژی و قرارداد دوجانبه) و بازخرید مازاد
        $purchasedKwh    = $bill->purchases ? (float) $bill->purchases->totalKWh() : 0.0;
        $purchaseShare   = $totalActive > 0 ? round(($purchasedKwh / $totalActive) * 100, 1) : 0.0;
        $totalProfit     = $this->extractTotalProfit($profit);
        $gridSavingPct   = (float) $profit->electricPriceBenefitPercent();
        $basketProfitPct = $totalBasket > 0 ? round(($totalProfit / $totalBasket) * 100, 1) : 0.0;
        $unusedDeduction = (float) ($bill->unUsedPurchaseDeduction ?? 0);

        if ($purchasedKwh <= 0) {
            $insights[] = [
                'type'  => 'action',
                'icon'  => 'ri-exchange-funds-line',
                'title' => 'فرصت کاهش هزینه از طریق خرید در بورس انرژی یا قرارداد دوجانبه',
                'text'  => 'در این دوره ۱۰۰ درصد برق مصرفی از شبکه سراسری تأمین شده است. با توجه به مقررات بازار برق صنایع، تأمین بخش پایه مصرف از طریق قرارداد دوجانبه یا تابلوی بورس انرژی موجب کاهش محسوس هزینه نیابت خواهد شد.',
            ];
        } elseif ($totalProfit > 0) {
            $savingDetail = $gridSavingPct > 0
                ? sprintf('معادل %s درصد کاهش در کل هزینه سبد و %s درصد صرفه‌جویی در انرژی پایه شبکه', $this->fa($basketProfitPct, 1), $this->fa($gridSavingPct, 1))
                : sprintf('معادل %s درصد کاهش در کل هزینه سبد انرژی', $this->fa($basketProfitPct, 1));

            $coverageNote = $purchaseShare < 75
                ? sprintf(' با توجه به پوشش %s درصدی مصرف، افزایش حجم خرید در بازه‌های میان‌باری و کم‌باری ظرفیت ایجاد صرفه‌جویی بیشتر را دارد.', $this->fa($purchaseShare, 1))
                : ' سطح پوشش خرید خارج از شبکه در این دوره مطلوب ارزیابی می‌شود.';

            $insights[] = [
                'type'  => 'positive',
                'icon'  => 'ri-funds-line',
                'title' => 'اثربخشی سبد خرید و صرفه‌جویی ریالی دوره',
                'text'  => sprintf(
                    'تأمین %s درصد از انرژی دوره از طریق قراردادهای خارج از شبکه، %s ریال سود خالص (%s) ایجاد کرده است.%s',
                    $this->fa($purchaseShare, 1),
                    $this->fa($totalProfit),
                    $savingDetail,
                    $coverageNote
                ),
            ];
        } else {
            $insights[] = [
                'type'  => 'warning',
                'icon'  => 'ri-error-warning-line',
                'title' => 'بازنگری در نرخ خرید قراردادهای دوره',
                'text'  => sprintf(
                    'هزینه خریدهای ثبت‌شده در این دوره %s ریال بیشتر از بهای معادل شبکه سراسری تمام شده است؛ مقایسه سقف قیمت پیشنهادی در بورس با نرخ‌های نیابت و مابه‌التفاوت دوره ضروری است.',
                    $this->fa(abs($totalProfit))
                ),
            ];
        }

        if ($unusedDeduction > 0) {
            $insights[] = [
                'type'  => 'warning',
                'icon'  => 'ri-refund-2-line',
                'title' => 'هشدار مازاد خرید و بازخرید انرژی مصرف‌نشده',
                'text'  => sprintf(
                    'حجم خرید در یک یا چند بازه زمانی از مصرف واقعی فراتر رفته و مبلغ %s ریال بستانکاری بازخرید با نرخ پایین‌تر از قیمت خرید محاسبه شده است. تطبیق دقیق‌تر حجم خرید با برنامه تولید دوره بعد مانع از افت بازدهی می‌شود.',
                    $this->fa($unusedDeduction)
                ),
            ];
        }

        // ۳. تحلیل تکلیف ماده ۱۶ قانون جهش تولید (تجدیدپذیر) و معافیت سوخت نیروگاهی
        $renewablePrice = (float) ($bill->renewablePrice ?? 0);
        $greenPurchased = $bill->purchases ? (float) $bill->purchases->renewable()->total() : 0.0;
        $made16Percent  = $rate ? (float) $rate->made16Percent() : 0.0;
        $exemptFuelKwh  = $bill->purchases ? (float) $bill->purchases->exemptFromFuel($bill->consum) : 0.0;

        if ($renewablePrice > 0) {
            $insights[] = [
                'type'  => 'action',
                'icon'  => 'ri-leaf-line',
                'title' => 'پوشش تعهد ماده ۱۶ (تابلوی برق سبز)',
                'text'  => sprintf(
                    'بابت بخش پوشش‌داده‌نشده سهم تکلیفی تجدیدپذیر (%s درصد مصرف)، مبلغ %s ریال تعرفه ماده ۱۶ در قبض منظور شده است. خرید گواهی تجدیدپذیر از تابلوی برق سبز بورس انرژی پیش از پایان دوره، این هزینه را به شکل محسوسی کاهش می‌دهد.',
                    $this->fa($made16Percent, 1),
                    $this->fa($renewablePrice)
                ),
            ];
        } elseif ($greenPurchased > 0 || $exemptFuelKwh > 0) {
            $insights[] = [
                'type'  => 'positive',
                'icon'  => 'ri-shield-star-line',
                'title' => 'بهره‌مندی از معافیت‌های قانونی و انرژی سبز',
                'text'  => sprintf(
                    'تعهد ماده ۱۶ قانون جهش تولید به‌طور کامل پوشش داده شده و %s کیلووات‌ساعت از مصرف دوره نیز مشمول معافیت هزینه سوخت نیروگاهی قرار گرفته است.',
                    $this->fa($exemptFuelKwh)
                ),
            ];
        }

        // ۴. تحلیل مدیریت دیماند قراردادی و ضریب بار (Load Factor)
        $contractPower = (float) $bill->contractPower();
        $maxDemand     = (float) $bill->maxDemand();
        $excessDemand  = (float) $bill->excessDemand();
        $abusePrice    = (float) ($bill->abuseOfPowerPrice ?? 0);
        $loadFactor    = (float) $bill->loadFactor();
        $lfStatus      = $bill->loadFactorSummary()['status_label'] ?? '-';

        if ($bill->hasDemandAbuse() || $abusePrice > 0) {
            $insights[] = [
                'type'  => 'warning',
                'icon'  => 'ri-speed-up-line',
                'title' => 'جریمه تجاوز از قدرت قراردادی',
                'text'  => sprintf(
                    'حداکثر دیماند ثبت‌شده (%s کیلووات) به میزان %s کیلووات از قدرت قراردادی (%s کیلووات) فراتر رفته و %s ریال جریمه تجاوز از قدرت تحمیل کرده است. کنترل هم‌زمانی راه‌اندازی تجهیزات پرمصرف در ساعات پیک ضروری است.',
                    $this->fa($maxDemand),
                    $this->fa($excessDemand),
                    $this->fa($contractPower),
                    $this->fa($abusePrice)
                ),
            ];
        } else {
            $reserveKw = max(0, $contractPower - $maxDemand);
            $insights[] = [
                'type'  => $loadFactor >= 55 ? 'positive' : 'action',
                'icon'  => 'ri-dashboard-3-line',
                'title' => 'وضعیت دیماند قراردادی و ضریب بار (Load Factor)',
                'text'  => sprintf(
                    'دیماند ماکزیمم دوره (%s کیلووات) با %s کیلووات ظرفیت رزرو زیر سقف قرارداد (%s کیلووات) کنترل شده است. ضریب بار دوره %s درصد (%s) ثبت شده است.',
                    $this->fa($maxDemand),
                    $this->fa($reserveKw),
                    $this->fa($contractPower),
                    $this->fa($loadFactor, 1),
                    $lfStatus
                ),
            ];
        }

        // ۵. تحلیل توان راکتیو و وضعیت بانک خازنی
        $cosPhi        = (float) $bill->cosPhi();
        $reactivePrice = (float) ($bill->reactivePrice ?? 0);
        $lossFactor    = (float) ($bill->details['loss_factor'] ?? 0);

        if (!$bill->isReactiveHealthy() || $reactivePrice > 0) {
            $insights[] = [
                'type'  => 'warning',
                'icon'  => 'ri-alarm-warning-line',
                'title' => 'جریمه توان راکتیو و افت ضریب توان (Cos Φ)',
                'text'  => sprintf(
                    'ضریب توان دوره به %s (کمتر از حد مجاز ۰.۹۰) کاهش یافته و با ضریب زیان %s موجب تحمیل %s ریال جریمه راکتیو شده است. بازدید پله‌های بانک خازنی و رگولاتور اصلاح ضریب توان در اولویت قرار گیرد.',
                    $this->fa($cosPhi, 3),
                    $this->fa($lossFactor, 4),
                    $this->fa($reactivePrice)
                ),
            ];
        } else {
            $nearThreshold = $cosPhi <= 0.93;
            $insights[] = [
                'type'  => $nearThreshold ? 'action' : 'positive',
                'icon'  => 'ri-shield-check-line',
                'title' => $nearThreshold ? 'حاشیه احتیاط ضریب توان بانک خازنی' : 'عملکرد مطلوب بانک خازنی و ضریب توان',
                'text'  => $nearThreshold
                    ? sprintf('ضریب توان دوره %s ثبت شده و جریمه راکتیو صفر بوده است؛ اما به دلیل نزدیکی به مرز ۰.۹۰، سرویس پیشگیرانه بانک خازنی توصیه می‌شود.', $this->fa($cosPhi, 3))
                    : sprintf('ضریب توان در سطح مطلوب %s حفظ شده و هیچ‌گونه جریمه توان راکتیو به صورتحساب تحمیل نشده است.', $this->fa($cosPhi, 3)),
            ];
        }

        // ۶. تحلیل نتیجه ممیزی اسناد رسمی (توانیر و برق منطقه‌ای)
        $hasOfficialEnergy  = !empty($audit->items);
        $hasOfficialTransit = !empty($audit->transitItems);

        if ($hasOfficialEnergy || $hasOfficialTransit) {
            $energyMismatches  = collect($audit->items ?? [])->filter(fn($i) => ($i['status'] ?? '') !== 'matched');
            $transitMismatches = collect($audit->transitItems ?? [])->filter(fn($i) => ($i['status'] ?? '') !== 'matched');
            $totalMismatches   = $energyMismatches->count() + $transitMismatches->count();

            if ($totalMismatches > 0) {
                $mismatchLabels = $energyMismatches->pluck('label')
                    ->merge($transitMismatches->pluck('label'))
                    ->implode('، ');

                $insights[] = [
                    'type'  => 'warning',
                    'icon'  => 'ri-file-search-line',
                    'title' => 'مغایرت شناسایی‌شده در ممیزی صورتحساب رسمی',
                    'text'  => sprintf(
                        'در تطبیق قبض رسمی با محاسبات سیستم، در %s سرفصل (%s) اختلاف مشاهده شد. مستندسازی و ثبت درخواست اصلاح صورتحساب نزد شرکت توزیع/برق منطقه‌ای توصیه می‌شود.',
                        $this->fa($totalMismatches),
                        $mismatchLabels
                    ),
                ];
            } else {
                $insights[] = [
                    'type'  => 'positive',
                    'icon'  => 'ri-check-double-line',
                    'title' => 'تأیید کامل ممیزی صورتحساب‌های رسمی',
                    'text'  => 'تمام ردیف‌های صورتحساب انرژی و فاکتور ترانزیت صادرشده با نرخ‌های مصوب و فرمول‌های محاسباتی سیستم انطباق کامل دارد.',
                ];
            }
        }

        $executiveSummary = $this->buildExecutiveSummary(
            $customerName,
            $periodLabel,
            $totalActive,
            $totalBasket,
            $unitCost,
            $purchaseShare,
            $totalProfit,
            $reactivePrice + $abusePrice,
            $cosPhi,
            $loadFactor
        );

        return [
            'executive_summary' => $executiveSummary,
            'insights'          => $insights,
        ];
    }

    protected function buildExecutiveSummary(
        string $customerName,
        string $periodLabel,
        float $totalActive,
        float $totalBasket,
        float $unitCost,
        float $purchaseShare,
        float $totalProfit,
        float $totalPenalties,
        float $cosPhi,
        float $loadFactor
    ): string {
        $subject = $customerName !== '' ? sprintf('مشترک «%s»', $customerName) : 'این مشترک';
        $period  = $periodLabel !== '' ? sprintf('در دوره %s', $periodLabel) : 'در دوره مورد بررسی';

        $profitText = $totalProfit > 0
            ? sprintf('تأمین %s درصد از نیاز برق از طریق بازار بورس و قراردادهای دوجانبه، %s ریال سود خالص نسبت به تعرفه شبکه ایجاد کرده است.', $this->fa($purchaseShare, 1), $this->fa($totalProfit))
            : ($purchaseShare > 0
                ? sprintf('خریدهای خارج از شبکه %s درصد از مصرف را پوشش داده و اختلاف %s ریالی نسبت به تعرفه معادل شبکه ثبت شده است.', $this->fa($purchaseShare, 1), $this->fa($totalProfit))
                : 'کل برق مصرفی دوره از شبکه سراسری تأمین شده است.');

        $techText = $totalPenalties > 0
            ? sprintf('در بخش فنی، مجموعاً %s ریال جریمه (راکتیو و تجاوز از قدرت) در قبض اعمال شده که با اصلاح ضریب توان (فعلی: %s) و کنترل دیماند قابل حذف است.', $this->fa($totalPenalties), $this->fa($cosPhi, 2))
            : sprintf('در بخش فنی، ضریب توان (%s) و ضریب بار (%s درصد) در وضعیت پایدار قرار داشته و جریمه فنی صفر بوده است.', $this->fa($cosPhi, 2), $this->fa($loadFactor, 1));

        return sprintf(
            '%s، مجموع مصرف انرژی اکتیو %s برابر با %s کیلووات‌ساعت و ارزش کل سبد تأمین برق %s ریال (با بهای تمام‌شده %s ریال بر کیلووات‌ساعت) بوده است. %s %s',
            $period,
            $subject,
            $this->fa($totalActive),
            $this->fa($totalBasket),
            $this->fa($unitCost, 1),
            $profitText,
            $techText
        );
    }

    protected function extractTotalProfit(PurchaseProfit $profit): float
    {
        if (isset($profit->totalProfit)) {
            return (float) $profit->totalProfit;
        }

        $sum = 0.0;
        foreach (Purchase::TYPE_TITLE as $typeId => $title) {
            $res = $profit->result($typeId);
            $sum += (float) ($res->difference ?? 0);
        }

        return $sum;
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
