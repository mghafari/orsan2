<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Period;
use App\Services\Report\PeriodicReportService;
use Illuminate\Http\Request;

class PeriodicReportController extends Controller
{
    public function __construct(protected PeriodicReportService $periodicService)
    {
    }

    public function index(Request $request)
    {
        $customers = Customer::orderBy('name')->get();$periods   = Period::orderByDesc('year')->orderByDesc('month')->get();

        $customerId = $request->input('customer_id',$customers->first()?->id);
        if (!$customerId) {
            return view('report.periodic', compact('customers', 'periods'));
        }

        $data =$this->buildReportPayload($request, (int)$customerId);

        return view('report.periodic', array_merge($data, [
            'customers' => $customers,
            'periods'   => $periods,
        ]));
    }

    public function pdf(Request $request)
    {
        $customerId =$request->input('customer_id');
        abort_if(!$customerId, 400, 'مشترک انتخاب نشده است.');

        $data =$this->buildReportPayload($request, (int)$customerId);

        return view('report.pdf.periodic', $data);
    }

    protected function buildReportPayload(Request $request, int$customerId): array
    {
        $fromPeriodId =$request->input('from_period_id');
        $toPeriodId   =$request->input('to_period_id');
        $limitLast    = (!$fromPeriodId && !$toPeriodId) ? (int)$request->input('last_n', 6) : null;

        $customer = Customer::findOrFail($customerId);
        $report   =$this->periodicService->generate(
            $customer,$fromPeriodId ? (int) $fromPeriodId : null,$toPeriodId ? (int) $toPeriodId : null,$limitLast
        );

        return compact(
            'customer',
            'report',
            'fromPeriodId',
            'toPeriodId',
            'limitLast'
        );
    }
}
