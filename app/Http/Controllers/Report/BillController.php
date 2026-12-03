<?php

namespace App\Http\Controllers\Report;

use App\Exports\BillReportExport;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Period;
use App\Models\TermSetting;
use App\Services\Bill\BillReportAssembler;
use App\Services\Bill\CustomerBillService;
use App\Services\PeriodRateService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;

class BillController extends Controller
{
    public function __construct(
        protected CustomerBillService $billService,
        protected BillReportAssembler $reportAssembler
    ) {}

    /**
     * ۱. نمایش صورتحساب تفصیلی مشترک در محیط وب (همراه با تحلیل مدیریتی هوشمند)
     */
    public function bill(Request $request, PeriodRateService $rateService)
    {
        $rows      = $this->reportAssembler->timeBandRows();
        $customers = Customer::orderBy('name')->get();
        $periods   = Period::orderByDesc('year')->orderByDesc('month')->get();

        [$customerId, $periodId] = $this->extractFilterIds($request);

        if (!$customerId || !$periodId) {
            return view('report.bill', compact('customers', 'periods', 'rows'));
        }

        $customer = Customer::find($customerId);
        $period   = Period::find($periodId);

        if (!$customer || !$period) {
            return back()->with('error', 'مشترک یا دوره انتخابی معتبر نیست.');
        }

        $consumption = $this->reportAssembler->findConsumption($customer, $period);

        if (!$consumption) {
            return back()->with('error', 'هیچ رکورد مصرفی برای این مشترک در دوره انتخابی ثبت نشده است.');
        }

        try {
            $reportData = $this->reportAssembler->buildForConsumption($consumption);
        } catch (RuntimeException $e) {
            return view('report.bill', [
                'bill'        => null,
                'analysis'    => null,
                'rows'        => $rows,
                'customers'   => $customers,
                'periods'     => $periods,
                'customer'    => $customer,
                'period'      => $period,
                'consumption' => $consumption,
                'error'       => $e->getMessage(),
            ]);
        }

        return view('report.bill', $reportData + compact('customers', 'periods') + $this->periodRateData($reportData, $rateService));
    }

    private function periodRateData(array $reportData, PeriodRateService $rateService): array
    {
        $period = $reportData['period'];
        $customer = $reportData['customer'];
        $previousPeriod = Period::where('year', '<', $period->year)
            ->orWhere(fn ($query) => $query->where('year', $period->year)->where('month', '<', $period->month))
            ->orderByDesc('year')->orderByDesc('month')->first();
        $previousRates = $previousPeriod
            ? ($rateService->getRatesForCustomer($customer, $previousPeriod)['rates'] ?? [])
            : [];
        $rateChanges = [];
        foreach ($reportData['rate']->rate as $key => $value) {
            $previous = $previousRates[$key] ?? null;
            if ($previous !== null) {
                $difference = round($value - $previous, 4);
                $rateChanges[$key] = [
                    'amount' => $difference,
                    'percent' => $previous != 0 ? round($difference / $previous * 100, 2) : null,
                ];
            }
        }

        return [
            'rateChanges' => $rateChanges,
            'rateLabels' => TermSetting::whereIn('key_name', array_keys($reportData['rate']->rate))
                ->orderBy('id')
                ->pluck('name', 'key_name'),
        ];
    }

    /**
     * ۲. خروجی قابل چاپ / PDF (قالب A4 همراه با تحلیل مدیریتی)
     */
    public function billPdf(Request $request, PeriodRateService $rateService)
    {
        $reportData = $this->resolveStrictReportData($request);

        return view('report.pdf.bill', $reportData + $this->periodRateData($reportData, $rateService));
    }

    /**
     * ۳. دانلود خروجی اکسل چندشیتی (XLSX)
     */
    public function billExcel(Request $request)
    {
        $reportData = $this->resolveStrictReportData($request);
        $customer   = $reportData['customer'];
        $period     = $reportData['period'];

        $fileName = sprintf(
            'گزارش_ممیزی_برق_%s_%s_%s.xlsx',
            str_replace(' ', '_', $customer->name),
            $period->year,
            str_pad((string) $period->month, 2, '0', STR_PAD_LEFT)
        );

        return Excel::download(new BillReportExport($reportData), $fileName);
    }

    /**
     * ۴. گزارش مقایسه‌ای و روند مصرف چند دوره مشترک (Consumption Trend)
     */
    public function consum(Request $request)
    {
        $customers  = Customer::orderBy('name')->get();
        $customerId = $request->input('customer_id', $request->input('customerId', $customers->first()?->id));
        $customer   = Customer::findOrFail($customerId);

        $consumptions = $customer->consumptions()
            ->with('period')
            ->when($request->filled(['from', 'to']), fn($query) => $query->betweenPeriods($request->from, $request->to))
            ->orderBy('id', 'asc')
            ->get();

        $rows   = $this->reportAssembler->timeBandRows();
        $report = $consumptions->map(function ($cons) {
            $totalActive = $cons->all_mid_use + $cons->all_pik_use + $cons->all_low_use + $cons->all_friday_use;
            $periodName  = $cons->period ? ($cons->period->month_name . ' ' . $cons->period->year) : '-';

            return [
                'term'   => $periodName,
                'mid'    => $cons->all_mid_use,
                'peak'   => $cons->all_pik_use,
                'low'    => $cons->all_low_use,
                'friday' => $cons->all_friday_use,
                'all'    => $totalActive,
                'change' => $this->billService->consumptionChangePercent($cons),
                'avg'    => $this->billService->avgTermConsume($cons),
            ];
        })->all();

        return view('report.consum', compact('rows', 'report', 'customer', 'customers'));
    }

    /**
     * استخراج پارامترهای مشترک و دوره از درخواست
     */
    protected function extractFilterIds(Request $request): array
    {
        return [
            $request->input('customer_id', $request->input('customerId')),
            $request->input('period_id', $request->input('periodTypeId')),
        ];
    }

    /**
     * اعتبارسنجی قطعی و ساخت داده‌های گزارش برای خروجی‌های مستقیم (چاپ و اکسل)
     */
    protected function resolveStrictReportData(Request $request): array
    {
        [$customerId, $periodId] = $this->extractFilterIds($request);

        abort_if(!$customerId || !$periodId, 400, 'مشترک یا دوره مشخص نشده است.');

        $customer    = Customer::findOrFail($customerId);
        $period      = Period::findOrFail($periodId);
        $consumption = $this->reportAssembler->findConsumption($customer, $period);

        abort_if(!$consumption, 404, 'رکورد مصرفی برای این مشترک در دوره انتخابی یافت نشد.');

        try {
            return $this->reportAssembler->buildForConsumption($consumption);
        } catch (RuntimeException $e) {
            abort(422, $e->getMessage());
        }
    }
}
