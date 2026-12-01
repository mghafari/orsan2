<?php

namespace App\Exports\Sheets;

use App\Exports\Sheets\Concerns\StylesOrsanSheet;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class ExecutiveSummarySheet implements FromArray, WithTitle, ShouldAutoSize, WithEvents
{
    use StylesOrsanSheet;

    protected int $kpiStartRow = 3;
    protected int $kpiEndRow = 11;
    protected int $costHeaderRow = 0;
    protected int $costEndRow = 0;
    protected int $billHeaderRow = 0;
    protected int $billEndRow = 0;

    public function __construct(protected array $data)
    {
    }

    public function title(): string
    {
        return 'خلاصه مدیریتی';
    }

    public function array(): array
    {
        $bill      = $this->data['bill'];
        $customer  = $this->data['customer'];
        $period    = $this->data['period'];
        $costPerKw = $this->data['costPerKw'];
        $profit    = $this->data['profit'];
        $audit     = $this->data['audit'];
        $rate      = $this->data['rate'];
        $change    = (float) ($this->data['change'] ?? 0);

        $periodDays  = max(1, (int) ($rate?->dayCount() ?: ($bill->consum->days_count ?? 30)));
        $periodTitle = $period->name ?? ($period->month_name . ' ' . $period->year);
        $lfSummary   = $bill->loadFactorSummary();
        $isUnified   = $bill->isUnifiedBill();

        $auditStatusText = ($audit->isAudited && (!$audit->hasOfficialTransitBill || $audit->isTransitAudited))
            ? 'تأیید ممیزی جامع'
            : 'نیاز به بازبینی اسناد';

        $rows = [
            ["گزارش جامع تحلیل صورتحساب و ممیزی انرژی - {$customer->name} (دوره {$periodTitle})"],
            ['مشخصات فنی، مهندسی توان و شاخص‌های کلیدی عملکرد (KPIs)', '', '', ''],
            ['نام مشترک', $customer->name, 'ساختار صورتحساب', $isUnified ? 'تجمیعی (انرژی و ترانزیت یکجا)' : 'انرژی و ترانزیت مجزا'],
            ['شناسه قبض', $customer->bill_identifier ?? '-', 'تعداد روزهای دوره', $periodDays],
            ['مصرف اکتیو کل (kWh)', round($bill->totalActiveConsumption()), 'تغییر مصرف نسبت به دوره قبل (%)', round($change, 2)],
            ['مصرف راکتیو کل (kVARh)', round($bill->reactiveKvarh()), 'ضریب توان (Cos Phi)', round($bill->cosPhi(), 3)],
            ['ضریب زیان راکتیو', round((float) ($bill->details['loss_factor'] ?? 0), 4), 'وضعیت بانک خازنی', $bill->isReactiveHealthy() ? 'مطلوب (بدون جریمه)' : 'مشمول جریمه راکتیو'],
            ['قدرت مجاز قراردادی (kW)', round($bill->contractPower()), 'دیماند ماکزیمم دوره (kW)', round($bill->maxDemand())],
            ['مازاد دیماند (kW)', round($bill->excessDemand()), 'وضعیت دیماند', $bill->hasDemandAbuse()
                ? ($bill->hasDemandPenalty() ? 'تجاوز از قدرت؛ جریمه محاسبه شد' : 'تجاوز از قدرت؛ جریمه اعمال نشد')
                : 'منطبق بر قرارداد'],
            ['توان متوسط دوره (kW)', round($bill->consum->averageKWhPerHour($periodDays), 2), 'ضریب بار (Load Factor %)', round($bill->loadFactor(), 2)],
            ['وضعیت بهره‌وری بار', $lfSummary['status_label'] ?? '-', 'وضعیت ممیزی اسناد رسمی', $auditStatusText],
            ['بهای تمام‌شده هر kWh (ریال)', round((float) $costPerKw->cost(), 1), 'صرفه‌جویی در انرژی شبکه (%)', round((float) $profit->electricPriceBenefitPercent(), 2)],
            [''],
        ];
        $this->kpiEndRow = 12;

        // ۱. ساختار بهای تمام‌شده و سهم هزینه‌ها
        $rows[] = ['۱. ساختار بهای تمام‌شده و سهم هزینه‌های دوره', '', '', ''];
        $rows[] = ['سرفصل هزینه', 'مبلغ پرداختی (ریال)', 'سهم از کل (%)', 'توضیحات'];
        $this->costHeaderRow = count($rows);

        $costPercentages = $costPerKw->percent();
        $totalAllCosts   = 0;
        foreach ($costPercentages as $label => $item) {
            $price = round((float) ($item['price'] ?? 0));
            $totalAllCosts += $price;
            $rows[] = [$label, $price, round((float) ($item['percent'] ?? 0), 2), ''];
        }
        $rows[] = ['مجموع کل ارزش سبد انرژی دوره', $totalAllCosts, 100.0, 'شامل صورتحساب انرژی، ترانزیت و خریدهای خارج از شبکه'];
        $this->costEndRow = count($rows);

        $rows[] = [''];

        // ۲. خلاصه مجمع اقلام صورتحساب رسمی و ترانزیت شبکه
        $rows[] = ['۲. خلاصه اقلام صورتحساب رسمی دوره و ترانزیت شبکه', '', '', ''];
        $rows[] = ['شرح ردیف صورتحساب', 'مبلغ (ریال)', 'بخش / وضعیت', 'مبنا و توضیحات محاسباتی'];
        $this->billHeaderRow = count($rows);

        $rows[] = ['بهای انرژی شبکه (نیابت)', round($bill->niabatPrice), 'صورتحساب انرژی', 'انرژی تأمین‌شده از شبکه سراسری'];
        $rows[] = ['مابه‌التفاوت اجرای مقررات', round($bill->differencePrice), 'صورتحساب انرژی', ''];
        $rows[] = ['آبونمان', round($bill->abonmanPrice), 'صورتحساب انرژی', ''];
        $rows[] = ['عوارض برق (۱۰٪)', round($bill->chargePrice), 'صورتحساب انرژی', ''];
        $demandStatus = $bill->hasDemandAbuse()
            ? ($bill->hasDemandPenalty() ? 'مازاد دیماند؛ جریمه محاسبه شد' : 'مازاد دیماند؛ جریمه لحاظ نشده')
            : 'بدون تجاوز و جریمه';
        $rows[] = ['تجاوز از قدرت (دیماند)', round($bill->abuseOfPowerPrice), 'صورتحساب انرژی', $demandStatus];
        $rows[] = ['ماده ۱۶ قانون جهش تولید (تجدیدپذیر)', round($bill->renewablePrice), 'صورتحساب انرژی', ''];
        $rows[] = ['سوخت نیروگاهی (تبصره ۱۴)', round($bill->powerPlantFuelPrice), 'صورتحساب انرژی', ''];
        $rows[] = ['بهای توان راکتیو', round($bill->reactivePrice), 'صورتحساب انرژی', ''];
        $rows[] = ['مالیات بر ارزش افزوده (۱۰٪)', round($bill->taxPrice), 'صورتحساب انرژی', $isUnified ? 'محاسبه‌شده با احتساب پایه ترانزیت' : ''];
        $rows[] = ['بستانکاری بازخرید عدم مصرف', -round($bill->unUsedPurchaseDeduction), 'صورتحساب انرژی', 'کسر بستانکاری مازاد خرید'];
        $rows[] = [
            'جمع صورتحساب دوره جاری',
            round($bill->currentPeriodTotal()),
            'جمع دوره',
            $isUnified ? 'قبض واحد: شامل بهای خالص ترانزیت' : 'قبض انرژی مجزا',
        ];
        $rows[] = ['مانده بدهی قبلی', round($bill->debt), 'سوابق مالی', ''];
        $rows[] = ['تعدیلات دوره', round($bill->adjustment), 'سوابق مالی', ''];
        $rows[] = [
            'مبلغ کل قابل پرداخت قبض انرژی',
            round($bill->totalPrice()),
            'نهایی قبض انرژی',
            $isUnified ? 'شامل تعدیلات ترانزیت یکجا' : 'مبلغ قابل پرداخت توانیر',
        ];

        // اقلام ترانزیت
        $transitKwh  = round((float) ($bill->transit?->amountCalculate() ?? 0));
        $transitRate = round((float) ($bill->transit?->rate() ?? 0));
        $rows[] = ['بهای خالص ترانزیت انرژی', round($bill->transitPrice), 'فاکتور ترانزیت', "توان مشمول: {$transitKwh} kW | نرخ: {$transitRate} ریال"];
        $rows[] = ['مالیات بر ارزش افزوده ترانزیت', round($bill->transitTax()), 'فاکتور ترانزیت', ''];
        $rows[] = ['تعدیلات فاکتور ترانزیت', round($bill->transitAdjustment()), 'فاکتور ترانزیت', ''];
        $rows[] = ['مبلغ کل قابل پرداخت فاکتور ترانزیت', round($bill->transitTotalPrice()), 'نهایی ترانزیت', 'فاکتور شرکت مدیریت شبکه / برق منطقه‌ای'];

        $this->billEndRow = count($rows);

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $this->applyBaseSheetSetup($sheet, 'D', $this->billEndRow);

                $this->styleBannerTitle($sheet, 'A1:D1', '143D2B');
                $this->styleSectionBar($sheet, 'A2:D2', 'EFEBE9', '4E342E');
                $this->styleTableBody($sheet, "A{$this->kpiStartRow}:D{$this->kpiEndRow}");
                $sheet->getStyle("A{$this->kpiStartRow}:A{$this->kpiEndRow}")->getFont()->setBold(true);
                $sheet->getStyle("C{$this->kpiStartRow}:C{$this->kpiEndRow}")->getFont()->setBold(true);

                // استایل جدول ۱ (ساختار هزینه)
                $costTitleRow = $this->costHeaderRow - 1;
                $this->styleSectionBar($sheet, "A{$costTitleRow}:D{$costTitleRow}", 'E8F5E9', '143D2B');
                $this->styleTableHeader($sheet, "A{$this->costHeaderRow}:D{$this->costHeaderRow}", '143D2B');
                $this->styleTableBody($sheet, "A{$this->costHeaderRow}:D{$this->costEndRow}", $this->costEndRow);

                $cDataStart = $this->costHeaderRow + 1;
                $sheet->getStyle("B{$cDataStart}:B{$this->costEndRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("C{$cDataStart}:C{$this->costEndRow}")->getNumberFormat()->setFormatCode('0.00"%"');

                // استایل جدول ۲ (مجمع اقلام صورتحساب و ترانزیت)
                $billTitleRow = $this->billHeaderRow - 1;
                $this->styleSectionBar($sheet, "A{$billTitleRow}:D{$billTitleRow}", 'EFEBE9', '4E342E');
                $this->styleTableHeader($sheet, "A{$this->billHeaderRow}:D{$this->billHeaderRow}", '4E342E');
                $this->styleTableBody($sheet, "A{$this->billHeaderRow}:D{$this->billEndRow}", $this->billEndRow);

                $bDataStart = $this->billHeaderRow + 1;
                $sheet->getStyle("B{$bDataStart}:B{$this->billEndRow}")->getNumberFormat()->setFormatCode('#,##0;-#,##0;0');

                // هایلایت سطر جمع کل قابل پرداخت قبض انرژی
                $energyPayableRow = $this->billEndRow - 4;
                $sheet->getStyle("A{$energyPayableRow}:D{$energyPayableRow}")->getFont()->setBold(true);
            },
        ];
    }
}
