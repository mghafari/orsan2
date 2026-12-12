<?php

namespace App\Exports\Sheets;

use App\Exports\Sheets\Concerns\StylesOrsanSheet;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class AuditReportSheet implements FromArray, WithTitle, ShouldAutoSize, WithEvents
{
    use StylesOrsanSheet;

    protected int $energyHeaderRow = 3;
    protected int $energyEndRow = 3;
    protected int $transitHeaderRow = 0;
    protected int $transitEndRow = 0;

    public function __construct(protected array $data)
    {
    }

    public function title(): string
    {
        return 'ممیزی اسناد رسمی';
    }

    public function array(): array
    {
        $audit    = $this->data['audit'];
        $customer = $this->data['customer'];
        $bill     = $this->data['bill'];

        $rows = [
            ["ممیزی انطباق صورتحساب‌های رسمی با محاسبات سیستم - {$customer->name}"],
            ['۱. ممیزی صورتحساب انرژی (توانیر) | شماره سریال قبض: ' . ($audit->billNumber ?? 'ثبت‌نشده'), '', '', '', '', ''],
            ['سرفصل صورتحساب', 'رقم قبض رسمی (ریال)', 'محاسبه سیستم (ریال)', 'اختلاف (ریال)', 'درصد اختلاف (%)', 'وضعیت انطباق'],
        ];

        if (!empty($audit->items)) {
            foreach ($audit->items as $item) {
                $rows[] = [
                    $item['label'],
                    isset($item['official']) ? round($item['official']) : null,
                    round((float) $item['calc']),
                    isset($item['diff']) ? round($item['diff']) : null,
                    isset($item['percent_diff']) ? round($item['percent_diff'], 3) : null,
                    $this->translateStatus($item['status']),
                ];
            }
        } else {
            $rows[] = ['سند رسمی انرژی برای مقایسه ثبت نشده است.', 0, 0, 0, 0, '-'];
        }
        $this->energyEndRow = count($rows);

        $transitKwh  = round((float) ($bill->transit?->amountCalculate() ?? 0));
        $transitRate = round((float) ($bill->transit?->rate() ?? 0));

        $rows[] = [''];
        $rows[] = ["۲. ممیزی فاکتور ترانزیت برق (مبنای توان: {$transitKwh} kW | نرخ: {$transitRate} ریال) | سریال: " . ($audit->transitBillNumber ?? 'ثبت‌نشده'), '', '', '', '', ''];
        $rows[] = ['سرفصل فاکتور ترانزیت', 'رقم فاکتور رسمی', 'محاسبه سیستم', 'اختلاف', 'درصد اختلاف (%)', 'وضعیت انطباق'];
        $this->transitHeaderRow = count($rows);

        if (!empty($audit->transitItems)) {
            foreach ($audit->transitItems as $item) {
                $unitSuffix = (($item['unit'] ?? 'ریال') !== 'ریال') ? ' (' . $item['unit'] . ')' : '';
                $rows[] = [
                    $item['label'] . $unitSuffix,
                    isset($item['official']) ? round($item['official']) : null,
                    round((float) $item['calc']),
                    isset($item['diff']) ? round($item['diff']) : null,
                    isset($item['percent_diff']) ? round($item['percent_diff'], 3) : null,
                    $this->translateStatus($item['status']),
                ];
            }
        } else {
            $rows[] = ['فاکتور رسمی ترانزیت برای مقایسه ثبت نشده است.', 0, 0, 0, 0, '-'];
        }
        $this->transitEndRow = count($rows);

        return $rows;
    }

    protected function translateStatus(string $status): string
    {
        return match ($status) {
            'matched' => 'منطبق',
            'minor'   => 'اختلاف جزئی',
            'manual'  => 'ثبت دستی',
            default   => 'مغایرت',
        };
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $this->applyBaseSheetSetup($sheet, 'F', $this->transitEndRow);

                $this->styleBannerTitle($sheet, 'A1:F1', '143D2B');

                // جدول ممیزی انرژی
                $this->styleSectionBar($sheet, 'A2:F2', 'E8F5E9', '143D2B');
                $this->styleTableHeader($sheet, "A{$this->energyHeaderRow}:F{$this->energyHeaderRow}", '143D2B');
                $this->styleTableBody($sheet, "A{$this->energyHeaderRow}:F{$this->energyEndRow}", $this->energyEndRow);

                // جدول ممیزی ترانزیت
                $tTitleRow = $this->transitHeaderRow - 1;
                $this->styleSectionBar($sheet, "A{$tTitleRow}:F{$tTitleRow}", 'EFEBE9', '4E342E');
                $this->styleTableHeader($sheet, "A{$this->transitHeaderRow}:F{$this->transitHeaderRow}", '4E342E');
                $this->styleTableBody($sheet, "A{$this->transitHeaderRow}:F{$this->transitEndRow}", $this->transitEndRow);

                // فرمت اعداد و درصدها
                foreach ([
                             [$this->energyHeaderRow + 1, $this->energyEndRow],
                             [$this->transitHeaderRow + 1, $this->transitEndRow],
                         ] as [$start, $end]) {
                    if ($end >= $start) {
                        $sheet->getStyle("B{$start}:D{$end}")->getNumberFormat()->setFormatCode('#,##0;-#,##0;0');
                        $sheet->getStyle("E{$start}:E{$end}")->getNumberFormat()->setFormatCode('0.000"%"');
                    }
                }
            },
        ];
    }
}
