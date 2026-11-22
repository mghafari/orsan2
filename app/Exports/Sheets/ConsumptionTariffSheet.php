<?php

namespace App\Exports\Sheets;

use App\Exports\Sheets\Concerns\StylesOrsanSheet;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class ConsumptionTariffSheet implements FromArray, WithTitle, ShouldAutoSize, WithEvents
{
    use StylesOrsanSheet;

    protected int $consumHeader = 3;
    protected int $consumEnd = 0;
    protected int $niabatHeader = 0;
    protected int $niabatEnd = 0;
    protected int $diffHeader = 0;
    protected int $diffEnd = 0;

    public function __construct(protected array $data)
    {
    }

    public function title(): string
    {
        return 'مصارف، نیابت و مابه‌التفاوت';
    }

    public function array(): array
    {
        $bill             = $this->data['bill'];
        $rate             = $this->data['rate'];
        $niabatCalculator = $this->data['niabatCalculator'];
        $diffCalculator   = $this->data['diffCalculator'];
        $timeBands        = $this->data['rows'] ?? [
                ['key' => 'mid', 'label' => 'میان‌باری'],
                ['key' => 'peak', 'label' => 'اوج‌بار'],
                ['key' => 'low', 'label' => 'کم‌باری'],
                ['key' => 'friday', 'label' => 'اوج جمعه'],
            ];

        $periodDays     = max(1, (int) ($rate?->dayCount() ?: ($bill->consum->days_count ?? 30)));
        $periodHours    = $periodDays * 24;
        $consumPercents = $bill->consum->percent();

        $niabatAmounts = $niabatCalculator->amount();
        $niabatRates   = $rate->niabatRate();
        $niabatPrices  = $niabatCalculator->price();

        $diffAmounts = $diffCalculator->amount();
        $diffRates   = $rate->differnceRate();
        $diffPrices  = $diffCalculator->price();

        // ۱. جدول مصارف کنتور
        $rows = [
            ["تفکیک مصارف کنتور و محاسبات تعرفه شبکه (دوره {$periodDays} روزه / {$periodHours} ساعت)"],
            ['۱. مصارف کل ثبت‌شده در کنتور به تفکیک بازه‌های زمانی', '', '', ''],
            ['بازه زمانی', 'مصرف اکتیو (kWh)', 'سهم از کل مصرف (%)', 'میانگین توان مصرفی (kW)'],
        ];
        $this->consumHeader = count($rows);

        foreach ($timeBands as $band) {
            $key = $band['key'];
            $kwh = (float) ($bill->consum->{$key} ?? 0);
            $rows[] = [
                $band['label'],
                round($kwh),
                round((float) ($consumPercents[$key] ?? 0), 1),
                round($kwh / $periodHours, 2),
            ];
        }
        $rows[] = [
            'مجموع کل دوره',
            round($bill->consum->total()),
            100.0,
            round($bill->consum->averageKWhPerHour($periodDays), 2),
        ];
        $this->consumEnd = count($rows);

        // ۲. جدول نیابت
        $rows[] = [''];
        $rows[] = ['۲. محاسبه بهای انرژی تأمین‌شده از شبکه (نیابت)', '', '', ''];
        $rows[] = ['بازه زمانی', 'انرژی تأمین‌شده از شبکه (kWh)', 'نرخ نیابت (ریال)', 'مبلغ نیابت (ریال)'];
        $this->niabatHeader = count($rows);

        foreach ($timeBands as $band) {
            $key = $band['key'];
            $rows[] = [
                $band['label'],
                round((float) ($niabatAmounts[$key] ?? 0)),
                round((float) ($niabatRates[$key] ?? 0), 2),
                round((float) ($niabatPrices[$key] ?? 0)),
            ];
        }
        $rows[] = ['مجموع نیابت', round(array_sum($niabatAmounts)), '-', round($bill->niabatPrice)];
        $this->niabatEnd = count($rows);

        // ۳. جدول مابه‌التفاوت اجرای مقررات
        $rows[] = [''];
        $rows[] = ['۳. محاسبه مابه‌التفاوت اجرای مقررات', '', '', ''];
        $rows[] = ['بازه زمانی', 'انرژی مشمول مابه‌التفاوت (kWh)', 'نرخ مابه‌التفاوت (ریال)', 'مبلغ مابه‌التفاوت (ریال)'];
        $this->diffHeader = count($rows);

        foreach ($timeBands as $band) {
            $key = $band['key'];
            $rows[] = [
                $band['label'],
                round((float) ($diffAmounts[$key] ?? 0)),
                round((float) ($diffRates[$key] ?? 0), 2),
                round((float) ($diffPrices[$key] ?? 0)),
            ];
        }
        $rows[] = ['مجموع مابه‌التفاوت', round(array_sum($diffAmounts)), '-', round($bill->differencePrice)];
        $this->diffEnd = count($rows);

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $this->applyBaseSheetSetup($sheet, 'D', $this->diffEnd);

                $this->styleBannerTitle($sheet, 'A1:D1', '143D2B');

                // استایل جدول مصرف
                $this->styleSectionBar($sheet, 'A2:D2', 'E8F5E9', '143D2B');
                $this->styleTableHeader($sheet, "A{$this->consumHeader}:D{$this->consumHeader}", '143D2B');
                $this->styleTableBody($sheet, "A{$this->consumHeader}:D{$this->consumEnd}", $this->consumEnd);

                $cStart = $this->consumHeader + 1;
                $sheet->getStyle("B{$cStart}:B{$this->consumEnd}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("C{$cStart}:C{$this->consumEnd}")->getNumberFormat()->setFormatCode('0.0"%"');
                $sheet->getStyle("D{$cStart}:D{$this->consumEnd}")->getNumberFormat()->setFormatCode('#,##0.00');

                // استایل جدول نیابت
                $nTitle = $this->niabatHeader - 1;
                $this->styleSectionBar($sheet, "A{$nTitle}:D{$nTitle}", 'EFEBE9', '4E342E');
                $this->styleTableHeader($sheet, "A{$this->niabatHeader}:D{$this->niabatHeader}", '4E342E');
                $this->styleTableBody($sheet, "A{$this->niabatHeader}:D{$this->niabatEnd}", $this->niabatEnd);

                $nStart = $this->niabatHeader + 1;
                $sheet->getStyle("B{$nStart}:D{$this->niabatEnd}")->getNumberFormat()->setFormatCode('#,##0');

                // استایل جدول مابه‌التفاوت
                $dTitle = $this->diffHeader - 1;
                $this->styleSectionBar($sheet, "A{$dTitle}:D{$dTitle}", 'E8F5E9', '143D2B');
                $this->styleTableHeader($sheet, "A{$this->diffHeader}:D{$this->diffHeader}", '143D2B');
                $this->styleTableBody($sheet, "A{$this->diffHeader}:D{$this->diffEnd}", $this->diffEnd);

                $dStart = $this->diffHeader + 1;
                $sheet->getStyle("B{$dStart}:D{$this->diffEnd}")->getNumberFormat()->setFormatCode('#,##0');
            },
        ];
    }
}
