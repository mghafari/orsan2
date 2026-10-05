<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Consumption;
use App\Models\Customer;
use App\Models\Period; // در صورت نامگذاری PeriodType، نام مدل را در اینجا قرار دهید
use App\Services\Bill\CustomerBillService;
use App\Services\Bill\Niabat;
use App\Services\Bill\PurchasesBag;
use App\Services\Bill\Rate;
use App\Services\Report\CostPerKW;
use App\Services\Report\PurchaseProfit;
use App\ValueObjects\ConsumData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use RuntimeException;
use App\Services\Bill\DifferenceCalculator;


class BillController extends Controller
{
    public function __construct(
        protected CustomerBillService $billService
    ) {}

    /**
     * ۱. نمایش کامل صورتحساب دوره در ویو همراه با سود خریدها و بهای تمام‌شده هر کیلووات
     */
    /**
     * نمایش صورتحساب تفصیلی مشترک همراه با آنالیز سود و بهای تمام‌شده
     */
    public function bill(Request $request)
    {
        $rows = [
            ['label' => 'میان‌باری', 'key' => 'mid'],
            ['label' => 'اوج‌‌بار',   'key' => 'peak'],
            ['label' => 'کم‌باری',   'key' => 'low'],
            ['label' => 'اوج جمعه',  'key' => 'friday'],
        ];

        $customers = Customer::orderBy('name')->get();
        $periods   = Period::orderByDesc('year')->orderByDesc('month')->get();

        // پشتیبانی هم‌زمان از هر دو فرم نام‌گذاری پارامترها (camelCase و snake_case)
        $customerId = $request->input('customer_id', $request->input('customerId'));
        $periodId   = $request->input('period_id', $request->input('periodTypeId'));

        // اگر هنوز مشترک یا دوره انتخاب نشده باشد، صفحه با فرم فیلتر باز می‌شود
        if (!$customerId || !$periodId) {
            return view('admin.report.bill', compact('customers', 'periods', 'rows'));
        }

        $customer = Customer::find($customerId);
        $period   = Period::find($periodId);

        if (!$customer || !$period) {
            return back()->with('error', 'مشترک یا دوره انتخابی معتبر نیست.');
        }

        // واکشی رکورد مصرف دوره به همراه مشترک، دوره و تمام خریدهای ثبت‌شده
        $consumption = Consumption::with(['purchases', 'customer', 'period'])
            ->where('customer_id', $customer->id)
            ->where('period_id', $period->id)
            ->first();

        if (!$consumption) {
            return back()->with('error', 'هیچ رکورد مصرفی برای این مشترک در دوره انتخابی ثبت نشده است.');
        }

        try {
            // ۱. اجرای محاسبات جامع از طریق موتور صورتحساب
            $bill = $this->billService->calculateForConsumption($consumption);

            // ۲. درصد تغییر مصرف نسبت به دوره قبل
            $change = $this->billService->consumptionChangePercent($consumption);

            // ۳. سرویس‌های تحلیلی سود خریدها و بهای تمام‌شده هر کیلووات
            $profit    = new PurchaseProfit($bill);
            $costPerKw = new CostPerKW($bill);

            // ۴. آماده‌سازی ریزمحاسبات برای جداول مابه‌التفاوت و نیابت در ویو
            $rate             = $bill->rate;
            $diffCalculator   = new DifferenceCalculator($bill->rate, $bill->consum, $bill->purchases);
            $niabatCalculator = new Niabat($bill->rate, $bill->consum, $bill->purchases);

        } catch (RuntimeException $e) {
            return view('report.bill', [
                'bill'        => null,
                'rows'        => $rows,
                'customers'   => $customers,
                'periods'     => $periods,
                'customer'    => $customer,
                'period'      => $period,
                'consumption' => $consumption,
                'error'       => $e->getMessage()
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
            'niabatCalculator'
        ));
    }

    /**
     * ۲. گزارش مقایسه‌ای و روند مصرف چند دوره مشترک (Consumption Trend)
     */
    public function consum(Request $request)
    {
        $customers  = Customer::orderBy('name')->get();
        $customerId = $request->input('customer_id', $request->input('customerId', $customers->first()?->id));
        $customer   = Customer::findOrFail($customerId);

        // واکشی رکوردهای مصرف در بازه زمانی تعیین‌شده
        $consumptions = $customer->consumptions()
            ->with('period')
            ->when($request->filled(['from', 'to']), function ($query) use ($request) {
                return $query->betweenPeriods($request->from, $request->to);
            })
            ->orderBy('id', 'asc')
            ->get();

        $rows = [
            ['label' => 'میان‌باری', 'key' => 'mid'],
            ['label' => 'اوج‌بار',   'key' => 'peak'],
            ['label' => 'کم‌باری',   'key' => 'low'],
            ['label' => 'اوج جمعه',  'key' => 'friday'],
        ];

        $report = [];
        foreach ($consumptions as $index => $cons) {
            $totalActive = $cons->all_mid_use + $cons->all_pik_use + $cons->all_low_use + $cons->all_friday_use;
            $periodName  = $cons->period ? ($cons->period->month_name . ' ' . $cons->period->year) : '-';

            $report[] = [
                'term'   => $periodName,
                'mid'    => $cons->all_mid_use,
                'peak'   => $cons->all_pik_use,
                'low'    => $cons->all_low_use,
                'friday' => $cons->all_friday_use,
                'all'    => $totalActive,
                'change' => $this->billService->consumptionChangePercent($cons),
                'avg'    => $this->billService->avgTermConsume($cons),
            ];
        }

        return view('report.consum', compact('rows', 'report', 'customer', 'customers'));
    }

    /**
     * ۳. صدور مستقیم فایل PDF صورتحساب دوره
     */
    public function exportPdfBill(Request $request)
    {
        $customerId = $request->input('customer_id', $request->input('customerId'));
        $periodId   = $request->input('period_id', $request->input('periodTypeId'));

        if (!$customerId || !$periodId) {
            return back()->with('error', 'انتخاب مشترک و دوره الزامی است.');
        }

        $customer = Customer::findOrFail($customerId);
        $period   = Period::findOrFail($periodId);

        $consumption = Consumption::with(['purchases', 'customer', 'period'])
            ->where('customer_id', $customer->id)
            ->where('period_id', $period->id)
            ->firstOrFail();

        try {
            $bill = $this->billService->calculateForConsumption($consumption);
            $change = $this->billService->consumptionChangePercent($consumption);

            $rows = [
                ['label' => 'میان‌باری', 'key' => 'mid'],
                ['label' => 'اوج‌بار',   'key' => 'peak'],
                ['label' => 'کم‌باری',   'key' => 'low'],
                ['label' => 'اوج جمعه',  'key' => 'friday'],
            ];

            $pdf = Pdf::loadView('report.pdf.bill', compact('bill', 'rows', 'customer', 'period', 'change', 'consumption'))
                ->setPaper('a4', 'portrait')
                ->setOptions([
                    'encoding'        => 'UTF-8',
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'defaultFont'     => 'Vazirmatn',
                ]);

            return $pdf->download("bill-{$customer->id}-{$period->id}.pdf");

        } catch (RuntimeException $e) {
            return back()->with('error', 'خطا در صدور فایل PDF: ' . $e->getMessage());
        }
    }
}
