<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Consumption;
use App\Models\Customer;
use App\Models\Period;
use App\Services\Bill\CustomerBillService;
use App\Services\Bill\DifferenceCalculator;
use App\Services\Bill\Niabat;
use App\Services\Report\CostPerKW;
use App\Services\Report\PurchaseProfit;
use Barryvdh\DomPDF\Facade\Pdf as DomPdf;
use Illuminate\Http\Request;
use RuntimeException;
use Spatie\Browsershot\Browsershot;
use Spatie\LaravelPdf\Enums\Format;
    use Spatie\LaravelPdf\Facades\Pdf;

use Spatie\LaravelPdf\Enums\Unit;;
use App\Services\Bill\BillAuditService;

class BillController extends Controller
{
    public function __construct(protected CustomerBillService $billService)
    {
    }

    /**
     * ۱. نمایش صورتحساب تفصیلی مشترک همراه با آنالیز سود و بهای تمام‌شده
     */
    public function bill(Request $request)
    {
        $rows = [
            ['label' => 'میان‌باری', 'key' => 'mid'],
            ['label' => 'اوج‌‌بار', 'key' => 'peak'],
            ['label' => 'کم‌باری', 'key' => 'low'],
            ['label' => 'اوج جمعه', 'key' => 'friday'],
        ];

        $customers = Customer::orderBy('name')->get();
        $periods = Period::orderByDesc('year')->orderByDesc('month')->get();

        $customerId = $request->input('customer_id', $request->input('customerId'));
        $periodId = $request->input('period_id', $request->input('periodTypeId'));

        if (!$customerId || !$periodId) {
            return view('report.bill', compact('customers', 'periods', 'rows'));
        }

        $customer = Customer::find($customerId);
        $period = Period::find($periodId);

        if (!$customer || !$period) {
            return back()->with('error', 'مشترک یا دوره انتخابی معتبر نیست.');
        }

        $consumption = Consumption::with(['purchases', 'customer', 'period'])
            ->where('customer_id', $customer->id)
            ->where('period_id', $period->id)
            ->first();

        if (!$consumption) {
            return back()->with('error', 'هیچ رکورد مصرفی برای این مشترک در دوره انتخابی ثبت نشده است.');
        }

        try {
            $bill = $this->billService->calculateForConsumption($consumption);


            $change = $this->billService->consumptionChangePercent($consumption);
            $profit = new PurchaseProfit($bill);
            $costPerKw = new CostPerKW($bill);

            $rate = $bill->rate;
            $diffCalculator = new DifferenceCalculator($bill->rate, $bill->consum, $bill->purchases);
            $niabatCalculator = new Niabat($bill->rate, $bill->consum, $bill->purchases);

            $audit = app(\App\Services\Bill\BillAuditService::class)->audit($bill);

        } catch (RuntimeException $e) {
            return view('report.bill', [
                'bill' => null,
                'rows' => $rows,
                'customers' => $customers,
                'periods' => $periods,
                'customer' => $customer,
                'period' => $period,
                'consumption' => $consumption,
                'error' => $e->getMessage(),
            ]);
        }

        return view('report.bill', compact(
            'bill',
            'rows',
            'change',
            'customers',
            'periods',
            'customer',
            'period',
            'consumption',
            'profit',
            'costPerKw',
            'rate',
            'diffCalculator',
            'niabatCalculator',
            'audit'
        ));
    }

    /**
     * ۲. گزارش مقایسه‌ای و روند مصرف چند دوره مشترک (Consumption Trend)
     */
    public function consum(Request $request)
    {
        $customers = Customer::orderBy('name')->get();
        $customerId = $request->input('customer_id', $request->input('customerId', $customers->first()?->id));
        $customer = Customer::findOrFail($customerId);

        $consumptions = $customer->consumptions()
            ->with('period')
            ->when($request->filled(['from', 'to']), function ($query) use ($request) {
                return $query->betweenPeriods($request->from, $request->to);
            })
            ->orderBy('id', 'asc')
            ->get();

        $rows = [
            ['label' => 'میان‌باری', 'key' => 'mid'],
            ['label' => 'اوج‌بار', 'key' => 'peak'],
            ['label' => 'کم‌باری', 'key' => 'low'],
            ['label' => 'اوج جمعه', 'key' => 'friday'],
        ];

        $report = [];
        foreach ($consumptions as $cons) {
            $totalActive = $cons->all_mid_use + $cons->all_pik_use + $cons->all_low_use + $cons->all_friday_use;
            $periodName = $cons->period ? ($cons->period->month_name . ' ' . $cons->period->year) : '-';

            $report[] = [
                'term' => $periodName,
                'mid' => $cons->all_mid_use,
                'peak' => $cons->all_pik_use,
                'low' => $cons->all_low_use,
                'friday' => $cons->all_friday_use,
                'all' => $totalActive,
                'change' => $this->billService->consumptionChangePercent($cons),
                'avg' => $this->billService->avgTermConsume($cons),
            ];
        }

        return view('report.consum', compact('rows', 'report', 'customer', 'customers'));
    }

    /**
     * ۳. صدور مستقیم فایل PDF سنتی با DomPDF
     */
    public function exportPdfBill(Request $request)
    {
        $customerId = $request->input('customer_id', $request->input('customerId'));
        $periodId = $request->input('period_id', $request->input('periodTypeId'));

        if (!$customerId || !$periodId) {
            return back()->with('error', 'انتخاب مشترک و دوره الزامی است.');
        }

        $customer = Customer::findOrFail($customerId);
        $period = Period::findOrFail($periodId);

        $consumption = Consumption::with(['purchases', 'customer', 'period'])
            ->where('customer_id', $customer->id)
            ->where('period_id', $period->id)
            ->firstOrFail();

        try {
            $bill = $this->billService->calculateForConsumption($consumption);
            $change = $this->billService->consumptionChangePercent($consumption);

            $rows = [
                ['label' => 'میان‌باری', 'key' => 'mid'],
                ['label' => 'اوج‌بار', 'key' => 'peak'],
                ['label' => 'کم‌باری', 'key' => 'low'],
                ['label' => 'اوج جمعه', 'key' => 'friday'],
            ];

            $pdf = DomPdf::loadView('report.pdf.bill', compact('bill', 'rows', 'customer', 'period', 'change', 'consumption'))
                ->setPaper('a4', 'portrait')
                ->setOptions([
                    'encoding' => 'UTF-8',
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'defaultFont' => 'Vazirmatn',
                ]);

            return $pdf->download("bill-{$customer->id}-{$period->id}.pdf");

        } catch (RuntimeException $e) {
            return back()->with('error', 'خطا در صدور فایل PDF: ' . $e->getMessage());
        }
    }

    /**
     * ۴. صدور PDF گرافیکی با Spatie Laravel PDF و رندر کامل نمودارهای ApexCharts
     */
    public function exportPdf(Request $request)
    {
        $customerId = $request->input('customer_id', $request->input('customerId', 2));
        $periodId = $request->input('period_id', $request->input('periodTypeId', 16));

        $customer = Customer::findOrFail($customerId);
        $period = Period::findOrFail($periodId);

        // واکشی داده‌های مصرف و محاسبه صورتحساب
        $consumption = Consumption::with(['purchases', 'customer', 'period'])
            ->where('customer_id', $customer->id)
            ->where('period_id', $period->id)
            ->firstOrFail();

        $bill = $this->billService->calculateForConsumption($consumption);
        $change = $this->billService->consumptionChangePercent($consumption);
        $diffCalculator = new DifferenceCalculator($bill->rate, $bill->consum, $bill->purchases);
        $niabatCalculator = new Niabat($bill->rate, $bill->consum, $bill->purchases);

        $profit = new PurchaseProfit($bill);
        $costPerKw = new CostPerKW($bill);
        $rate = $bill->rate;
        $rows = [
            ['label' => 'میان‌باری', 'key' => 'mid'],
            ['label' => 'اوج‌‌بار', 'key' => 'peak'],
            ['label' => 'کم‌باری', 'key' => 'low'],
            ['label' => 'اوج جمعه', 'key' => 'friday'],
        ];

        // تشخیص مسیر مرورگر کروم یا اج در ویندوز
        // تشخیص مسیر مرورگر کروم یا اج در ویندوز
        $chromePath = match (true) {
            file_exists('C:\Program Files\Google\Chrome\Application\chrome.exe')       => 'C:\Program Files\Google\Chrome\Application\chrome.exe',
            file_exists('C:\Program Files (x86)\Google\Chrome\Application\chrome.exe') => 'C:\Program Files (x86)\Google\Chrome\Application\chrome.exe',
            file_exists('C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe') => 'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe',
            default => 'C:\Program Files\Google\Chrome\Application\chrome.exe',
        };

        return SpatiePdf::view('report.bill.pdf',compact('bill', 'customer', 'period', 'rows', 'consumption','change','diffCalculator','niabatCalculator','rate','profit','costPerKw'))
            ->withBrowsershot(function (Browsershot $browsershot) use ($chromePath) {
                $browsershot->setChromePath($chromePath)
                    ->noSandbox()
                    ->dismissDialogs()
                    ->waitUntilNetworkIdle();
            })
            ->format(Format::A4)
            ->landscape()
            ->name("bill-{$customer->id}-{$period->id}.pdf");
    }




    public function billPdf(Request $request)
    {
        $customerId = $request->input('customer_id', $request->input('customerId'));
        $periodId   = $request->input('period_id', $request->input('periodTypeId'));

        if (!$customerId || !$periodId) {
            return back()->with('error', 'مشترک یا دوره مشخص نشده است.');
        }

        $customer = Customer::find($customerId);
        $period   = Period::find($periodId);

        if (!$customer || !$period) {
            return back()->with('error', 'مشترک یا دوره انتخابی معتبر نیست.');
        }

        $consumption = Consumption::with(['purchases', 'customer', 'period'])
            ->where('customer_id', $customer->id)
            ->where('period_id', $period->id)
            ->first();

        if (!$consumption) {
            return back()->with('error', 'هیچ رکورد مصرفی برای این مشترک در این دوره ثبت نشده است.');
        }

        try {
            $bill             = $this->billService->calculateForConsumption($consumption);
            $profit           = new PurchaseProfit($bill);
            $costPerKw        = new CostPerKW($bill);
            $rate             = $bill->rate;
            $diffCalculator   = new DifferenceCalculator($bill->rate, $bill->consum, $bill->purchases);
            $niabatCalculator = new Niabat($bill->rate, $bill->consum, $bill->purchases);
            $audit            = app(\App\Services\Bill\BillAuditService::class)->audit($bill);

        } catch (\Throwable $e) {
            return back()->with('error', 'خطا در محاسبه صورتحساب: ' . $e->getMessage());
        }

        $rows = [
            ['label' => 'میان‌باری', 'key' => 'mid'],
            ['label' => 'اوج‌‌بار', 'key' => 'peak'],
            ['label' => 'کم‌باری', 'key' => 'low'],
            ['label' => 'اوج جمعه', 'key' => 'friday'],
        ];

        $fileName = sprintf('Bill_%s_%s_%s.pdf', $customer->id, $period->year, str_pad($period->month, 2, '0', STR_PAD_LEFT));

        return Pdf::view('report.pdf.bill', compact(
            'bill',
            'rows',
            'customer',
            'period',
            'consumption',
            'profit',
            'costPerKw',
            'rate',
            'diffCalculator',
            'niabatCalculator',
            'audit'
        ))
            ->format(Format::A4)
            ->margins(10, 10, 10, 10, Unit::Millimeter)
            ->withBrowsershot(function (\Spatie\Browsershot\Browsershot $browsershot) {
                // مسیر فایل chrome.exe در ویندوز
                $browsershot->setChromePath('C:\Program Files\Google\Chrome\Application\chrome.exe');

                // در صورت نیاز به غیرفعال‌سازی sandbox در ویندوز
                $browsershot->noSandbox();
            })
            ->inline($fileName);
    }
}
