<?php

namespace App\Exports\Sheets;

use App\Exports\Sheets\Concerns\StylesOrsanSheet;
use App\Models\Purchase;
use App\ValueObjects\PurchaseData;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class PurchasesProfitSheet implements FromArray, WithTitle, ShouldAutoSize, WithEvents
{
    use StylesOrsanSheet;

    protected int $balanceHeader = 3;
    protected int $balanceTotalRow = 0;
    protected int $balanceEndRow = 0;
    protected string $balanceLastCol = 'L';

    protected int $packagesHeader = 0;
    protected int $packagesEnd = 0;
    protected bool $hasPackages = false;

    protected int $made16Header = 0;
    protected int $made16End = 0;

    protected int $profitHeader = 0;
    protected int $profitEnd = 0;

    public function __construct(protected array $data)
    {
    }

    public function title(): string
    {
        return 'سبد خرید و تحلیل سودآوری';
    }

    public function array(): array
    {
        $bill        = $this->data['bill'];
        $rate        = $this->data['rate'];
        $profit      = $this->data['profit'];
        $consumption = $this->data['consumption'] ?? null;
        $purchases   = $bill->purchases;
        $consum      = $bill->consum;
        $timeBands   = $this->data['rows'] ?? [
                ['key' => 'mid', 'label' => 'میان‌باری'],
                ['key' => 'peak', 'label' => 'اوج‌بار'],
                ['key' => 'low', 'label' => 'کم‌باری'],
                ['key' => 'friday', 'label' => 'اوج جمعه'],
            ];

        $dayCount    = max(1, (int) ($rate?->dayCount() ?: ($consum->days_count ?? 30)));
        $totalHours  = $dayCount * 24;
        $unUsedRates = $rate ? $rate->unUsedRate() : ['mid' => 0, 'peak' => 0, 'low' => 0, 'friday' => 0];

        $visiblePurchases = $purchases ? $purchases->visibleTypes() : [];
        $totAllPurchased  = $purchases ? $purchases->totalKWh() : 0.0;

        // ۱. جدول جامع تراز خرید و بازخرید مازاد
        $header1 = ['بازه زمانی'];
        foreach ($visiblePurchases as $item) {
            $header1[] = $item['title'] . ' (kWh)';
        }
        $header1 = array_merge($header1, [
            'جمع کل خرید (kWh)',
            'مصرف‌شده (kWh)',
            'درصد جذب (%)',
            'مصرف‌نشده (kWh)',
            'نرخ بازخرید (ریال)',
            'مبلغ بازخرید (ریال)',
        ]);
        $this->balanceLastCol = $this->colLetter(count($header1));

        $rows = [
            ['گزارش جامع تراز خریدهای بورس و دوجانبه، بسته‌های خرید دوره، ماده ۱۶ و تحلیل سودآوری'],
            ['۱. جدول جامع خریدهای انرژی و بازخرید انرژی مصرف‌نشده به تفکیک بازه‌ها'],
            $header1,
        ];
        $this->balanceHeader = count($rows);

        $totAllUsed = 0.0;
        $totAllUnUsed = 0.0;
        $totAllUnUsedPrice = 0.0;

        foreach ($timeBands as $band) {
            $key          = $band['key'];
            $sumPurchased = $purchases ? $purchases->totalForBand($key) : 0.0;
            $consumVal    = (float) ($consum->{$key} ?? 0);

            $used        = min($sumPurchased, $consumVal);
            $unUsed      = max(0.0, $sumPurchased - $consumVal);
            $usedPercent = $sumPurchased > 0 ? round(($used / $sumPurchased) * 100, 1) : 0.0;
            $uRate       = (float) ($unUsedRates[$key] ?? 0);
            $uPrice      = round($unUsed * $uRate);

            $totAllUsed        += $used;
            $totAllUnUsed      += $unUsed;
            $totAllUnUsedPrice += $uPrice;

            $row = [$band['label']];
            foreach ($visiblePurchases as $item) {
                $row[] = round((float) ($item['data']->{$key} ?? 0));
            }
            $row[] = round($sumPurchased);
            $row[] = round($used);
            $row[] = $usedPercent;
            $row[] = round($unUsed);
            $row[] = round($uRate);
            $row[] = $uPrice;

            $rows[] = $row;
        }

        $totPercent       = $totAllPurchased > 0 ? round(($totAllUsed / $totAllPurchased) * 100, 1) : 0.0;
        $finalUnUsedPrice = ($bill->unUsedPurchaseDeduction ?? 0) > 0 ? $bill->unUsedPurchaseDeduction : $totAllUnUsedPrice;

        // سطر مجموع دوره
        $totalRow = ['مجموع دوره (kWh)'];
        foreach ($visiblePurchases as $item) {
            $totalRow[] = round($item['data']->total());
        }
        $totalRow[] = round($totAllPurchased);
        $totalRow[] = round($totAllUsed);
        $totalRow[] = $totPercent;
        $totalRow[] = round($totAllUnUsed);
        $totalRow[] = '-';
        $totalRow[] = round($finalUnUsedPrice);
        $rows[] = $totalRow;
        $this->balanceTotalRow = count($rows);

        // سطر میانگین توان نامی (MW)
        $avgRow = ['میانگین توان نامی (MW)'];
        foreach ($visiblePurchases as $item) {
            $avgRow[] = $item['data']->avgAnHour($dayCount);
        }
        $avgRow[] = $purchases ? $purchases->avgAnHour($dayCount) : 0.0;
        $avgRow[] = round(($totAllUsed / $totalHours) / 1000, 3);
        $avgRow[] = $totPercent;
        $avgRow[] = round(($totAllUnUsed / $totalHours) / 1000, 3);
        $avgRow[] = '-';
        $avgRow[] = '-';
        $rows[] = $avgRow;
        $this->balanceEndRow = count($rows);

        // ۲. جدول ریز بسته‌های خرید ثبت‌شده در دوره (PurchaseData::fromObject)
        $rows[] = [''];
        $rows[] = ['۲. ریز بسته‌های خرید ثبت‌شده در دوره به تفکیک بازه و نرخ قرارداد'];
        $rows[] = [
            'ردیف',
            'نوع قرارداد خرید',
            'میان‌باری (kWh)',
            'نرخ میان‌باری',
            'اوج‌بار (kWh)',
            'نرخ اوج‌بار',
            'کم‌باری (kWh)',
            'نرخ کم‌باری',
            'اوج جمعه (kWh)',
            'مجموع انرژی (kWh)',
            'مبلغ خالص خرید (ریال)',
            'مبلغ کل با مالیات (ریال)',
        ];
        $this->packagesHeader = count($rows);

        $rawPackages = $consumption?->purchases ?? collect();
        if ($rawPackages->isNotEmpty()) {
            $this->hasPackages = true;
            $sumBase = 0.0;
            $sumGross = 0.0;
            foreach ($rawPackages as $idx => $purModel) {
                $pData = PurchaseData::fromObject($purModel);
                $sumBase  += $pData->baseCost();
                $sumGross += $pData->cost();

                $rows[] = [
                    $idx + 1,
                    $pData->typeTitle(),
                    round($pData->mid),
                    round($pData->rateFor('mid')),
                    round($pData->peak),
                    round($pData->rateFor('peak')),
                    round($pData->low),
                    round($pData->rateFor('low')),
                    round($pData->friday),
                    round($pData->total()),
                    round($pData->baseCost()),
                    round($pData->cost()),
                ];
            }
            $rows[] = [
                '-',
                'جمع کل قراردادهای ثبت‌شده دوره',
                round((float) $rawPackages->sum('mid_usage')),
                '-',
                round((float) $rawPackages->sum('peak_usage')),
                '-',
                round((float) $rawPackages->sum('low_usage')),
                '-',
                round((float) $rawPackages->sum('friday_usage')),
                round((float) $rawPackages->sum('total_usage')),
                round($sumBase),
                round($sumGross),
            ];
        } else {
            $rows[] = ['-', 'هیچ بسته خریدی در این دوره ثبت نشده است.', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
        }
        $this->packagesEnd = count($rows);

        // ۳. جدول ماده ۱۶ (تجدیدپذیر - تابلوی سبز)
        $renewable      = $purchases ? $purchases->renewable() : PurchaseData::empty();
        $made16Percent  = $rate ? $rate->made16Percent() : 0;
        $subjectAmount  = round($consum->total() * ($made16Percent / 100));
        $purchasedGreen = $renewable->total();
        $greenRate      = $renewable->rate;
        $tavanirGreen   = $rate ? $rate->renewableRate() : 0;
        $greenDiffRate  = $rate ? $rate->renewableDiffRate() : 0;
        $unUsedGreen    = max(0, $purchasedGreen - $subjectAmount);
        $coveredGreen   = min($purchasedGreen, $subjectAmount);
        $greenProfit    = $coveredGreen > 0 ? max(0, ($tavanirGreen - $greenRate) * $coveredGreen) : 0;

        $rows[] = [''];
        $rows[] = ["۳. مشمول ماده ۱۶ قانون جهش تولید (تجدیدپذیر) - سهم قانونی دوره: {$made16Percent}%"];
        $rows[] = [
            'میزان مشمول (kWh)',
            'خرید تابلوی سبز (kWh)',
            'نرخ خرید (ریال)',
            'نرخ توانیر (ریال)',
            'نرخ مابه‌التفاوت (ریال)',
            'مازاد خرید (kWh)',
            'سود خرید سبز (ریال)',
            'مبلغ ماده ۱۶ قبض (ریال)',
        ];
        $this->made16Header = count($rows);
        $rows[] = [
            round($subjectAmount),
            round($purchasedGreen),
            round($greenRate),
            round($tavanirGreen),
            round($greenDiffRate),
            round($unUsedGreen),
            round($greenProfit),
            round($bill->renewablePrice),
        ];
        $this->made16End = count($rows);

        // ۴. جدول تحلیل سودآوری ۱۰ نوع قرارداد
        $rows[] = [''];
        $rows[] = ['۴. تحلیل جامع سودآوری سبد خریدهای انرژی در مقایسه با تعرفه شبکه سراسری (واحد: ریال)'];
        $rows[] = [
            'نوع قرارداد',
            'میزان خرید (kWh)',
            'نرخ میان‌باری',
            'نرخ اوج‌بار',
            'نرخ کم‌باری',
            'نرخ جمعه',
            'بهای پرداختی خرید (ریال)',
            'بهای معادل شبکه (ریال)',
            'سود خالص خرید (ریال)',
            'کاهش هزینه (%)',
        ];
        $this->profitHeader = count($rows);

        $sumAmt = 0.0;
        $sumCost = 0.0;
        $sumProfit = 0.0;

        foreach (Purchase::TYPE_TITLE as $typeId => $title) {
            $res    = $profit->result($typeId);
            $amt    = (float) ($res->amountPurchase ?? 0);
            $cost   = (float) ($res->purchaseCost ?? 0);
            $diff   = (float) ($res->difference ?? 0);
            $gridEq = $amt > 0 ? ($cost + $diff) : 0.0;

            $sumAmt    += $amt;
            $sumCost   += $cost;
            $sumProfit += $diff;

            $rateMid    = is_array($res->rate ?? null) ? ($res->rate['mid'] ?? 0) : ($res->rateMid ?? $res->rate ?? 0);
            $ratePeak   = is_array($res->rate ?? null) ? ($res->rate['peak'] ?? 0) : ($res->ratePeak ?? $res->rate ?? 0);
            $rateLow    = is_array($res->rate ?? null) ? ($res->rate['low'] ?? 0) : ($res->rateLow ?? $res->rate ?? 0);
            $rateFriday = is_array($res->rate ?? null) ? ($res->rate['friday'] ?? 0) : ($res->rateFriday ?? $res->rate ?? 0);

            $rows[] = [
                $title,
                round($amt),
                round((float) $rateMid),
                round((float) $ratePeak),
                round((float) $rateLow),
                round((float) $rateFriday),
                round($cost),
                round($gridEq),
                round($diff),
                round((float) ($res->percent ?? 0), 1),
            ];
        }

        $overallPct = method_exists($profit, 'totalBenefitPercent')
            ? round((float) $profit->totalBenefitPercent(), 1)
            : (($sumCost + $sumProfit) > 0 ? round(($sumProfit / ($sumCost + $sumProfit)) * 100, 1) : 0.0);

        $rows[] = [
            'جمع کل سبد خرید انرژی',
            round($sumAmt),
            '-', '-', '-', '-',
            round($sumCost),
            round($sumCost + $sumProfit),
            round($sumProfit),
            $overallPct,
        ];
        $this->profitEnd = count($rows);

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet  = $event->sheet->getDelegate();
                $maxCol = max($this->balanceLastCol, 'L');
                $this->applyBaseSheetSetup($sheet, $maxCol, $this->profitEnd);

                $this->styleBannerTitle($sheet, "A1:{$maxCol}1", '143D2B');

                // ۱. استایل جدول تراز خرید
                $this->styleSectionBar($sheet, "A2:{$this->balanceLastCol}2", 'E8F5E9', '143D2B');
                $this->styleTableHeader($sheet, "A{$this->balanceHeader}:{$this->balanceLastCol}{$this->balanceHeader}", '143D2B');
                $this->styleTableBody($sheet, "A{$this->balanceHeader}:{$this->balanceLastCol}{$this->balanceEndRow}", $this->balanceTotalRow);
                $bStart = $this->balanceHeader + 1;
                $sheet->getStyle("B{$bStart}:{$this->balanceLastCol}{$this->balanceTotalRow}")->getNumberFormat()->setFormatCode('#,##0');

                // ۲. استایل جدول ریز بسته‌های خرید دوره
                $pkgTitle = $this->packagesHeader - 1;
                $this->styleSectionBar($sheet, "A{$pkgTitle}:L{$pkgTitle}", 'EFEBE9', '4E342E');
                $this->styleTableHeader($sheet, "A{$this->packagesHeader}:L{$this->packagesHeader}", '4E342E');
                $this->styleTableBody(
                    $sheet,
                    "A{$this->packagesHeader}:L{$this->packagesEnd}",
                    $this->hasPackages ? $this->packagesEnd : null
                );
                $pkgStart = $this->packagesHeader + 1;
                $sheet->getStyle("C{$pkgStart}:L{$this->packagesEnd}")->getNumberFormat()->setFormatCode('#,##0');

                // ۳. استایل جدول ماده ۱۶
                $m16Title = $this->made16Header - 1;
                $this->styleSectionBar($sheet, "A{$m16Title}:H{$m16Title}", 'E8F5E9', '143D2B');
                $this->styleTableHeader($sheet, "A{$this->made16Header}:H{$this->made16Header}", '143D2B');
                $this->styleTableBody($sheet, "A{$this->made16Header}:H{$this->made16End}");
                $sheet->getStyle("A{$this->made16End}:H{$this->made16End}")->getNumberFormat()->setFormatCode('#,##0');

                // ۴. استایل جدول تحلیل سودآوری ۱۰ نوع قرارداد
                $pTitle = $this->profitHeader - 1;
                $this->styleSectionBar($sheet, "A{$pTitle}:J{$pTitle}", 'EFEBE9', '4E342E');
                $this->styleTableHeader($sheet, "A{$this->profitHeader}:J{$this->profitHeader}", '4E342E');
                $this->styleTableBody($sheet, "A{$this->profitHeader}:J{$this->profitEnd}", $this->profitEnd);
                $pStart = $this->profitHeader + 1;
                $sheet->getStyle("B{$pStart}:I{$this->profitEnd}")->getNumberFormat()->setFormatCode('#,##0;-#,##0;0');
                $sheet->getStyle("J{$pStart}:J{$this->profitEnd}")->getNumberFormat()->setFormatCode('0.0"%"');
            },
        ];
    }
}
