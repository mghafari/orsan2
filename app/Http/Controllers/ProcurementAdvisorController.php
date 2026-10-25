<?php

namespace App\Http\Controllers;

use App\Models\Consumption;
use App\Models\Customer;
use App\Models\Period;
use App\Services\PeriodRateService;
use App\Services\Procurement\OptimalProcurementService;
use Illuminate\Http\Request;

class ProcurementAdvisorController extends Controller
{
    public function index()
    {
        $customers = Customer::select('id', 'name', 'bill_identifier', 'contracted_demand')->orderBy('name')->get();
        $periods   = Period::where('status', 1)->orderBy('year', 'desc')->orderBy('month', 'desc')->get();

        return view('procurement.advisor', compact('customers', 'periods'));
    }

    public function fetchPeriodSetup(Request $request, PeriodRateService $rateService)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'period_id'   => 'required|exists:periods,id',
        ]);

        $customerId = (int) $request->customer_id;
        $periodId   = (int) $request->period_id;

        $rateData = $rateService->getRatesForCustomerAndPeriod($customerId, $periodId);
        $existingConsumption = Consumption::with('purchases')
            ->where('customer_id', $customerId)
            ->where('period_id', $periodId)
            ->first();

        return response()->json([
            'success'     => true,
            'rates'       => $rateData['rates'] ?? [],
            'consumption' => $existingConsumption ? [
                'mid'            => (float) $existingConsumption->all_mid_use,
                'peak'           => (float) $existingConsumption->all_pik_use,
                'low'            => (float) $existingConsumption->all_low_use,
                'friday'         => (float) $existingConsumption->all_friday_use,
                'reactive_use'   => (float) $existingConsumption->reactive_use,
                'contract_power' => (float) $existingConsumption->contract_power,
                'use_power'      => (float) $existingConsumption->use_power,
            ] : null,
            'existing_purchases' => $existingConsumption ? $existingConsumption->purchases->map(fn($p) => [
                'type'         => $p->type,
                'mid_usage'    => (float) $p->mid_usage,
                'peak_usage'   => (float) $p->peak_usage,
                'low_usage'    => (float) $p->low_usage,
                'friday_usage' => (float) $p->friday_usage,
                'rate'         => (float) ($p->rate ?: $p->mid_rate ?: 0),
            ])->toArray() : [],
        ]);
    }

    public function optimize(
        Request $request,
        OptimalProcurementService $optimizer,
        PeriodRateService $rateService
    ) {
        $request->replace($this->stripCommas($request->all()));

        $validated = $request->validate([
            'customer_id'    => 'required|exists:customers,id',
            'period_id'      => 'required|exists:periods,id',
            'contract_power' => 'nullable|numeric|min:0',
            'use_power'      => 'nullable|numeric|min:0',
            'reactive_use'   => 'nullable|numeric|min:0',

            'daily_hours.mid'    => 'required|numeric|min:0|max:24',
            'daily_hours.peak'   => 'required|numeric|min:0|max:24',
            'daily_hours.low'    => 'required|numeric|min:0|max:24',
            'daily_hours.friday' => 'required|numeric|min:0|max:24',

            'consumption.mid'    => 'required|numeric|min:0',
            'consumption.peak'   => 'required|numeric|min:0',
            'consumption.low'    => 'required|numeric|min:0',
            'consumption.friday' => 'nullable|numeric|min:0',

            'existing_purchases'                => 'nullable|array',
            'existing_purchases.*.type'         => 'required|integer',
            'existing_purchases.*.mid_usage'    => 'nullable|numeric|min:0',
            'existing_purchases.*.peak_usage'   => 'nullable|numeric|min:0',
            'existing_purchases.*.low_usage'    => 'nullable|numeric|min:0',
            'existing_purchases.*.friday_usage' => 'nullable|numeric|min:0',
            'existing_purchases.*.rate'         => 'nullable|numeric|min:0',

            'offer_rates.flat'      => 'nullable|numeric|min:0',
            'offer_rates.mid'       => 'nullable|numeric|min:0',
            'offer_rates.peak'      => 'nullable|numeric|min:0',
            'offer_rates.low'       => 'nullable|numeric|min:0',
            'offer_rates.renewable' => 'nullable|numeric|min:0',

            'custom_rates' => 'nullable|array',
        ]);

        $customers = Customer::select('id', 'name', 'bill_identifier', 'contracted_demand')->orderBy('name')->get();
        $periods   = Period::where('status', 1)->orderBy('year', 'desc')->orderBy('month', 'desc')->get();

        $customer = Customer::findOrFail($validated['customer_id']);
        $period   = Period::findOrFail($validated['period_id']);

        $ratePackage = $rateService->getRatesForCustomerAndPeriod($customer->id, $period->id);
        $baseRates   = $ratePackage['rates'] ?? [];

        // تبدیل ساعات شبانه‌روز (مثلاً 12، 6، 6) به کل ساعات ماه بر اساس تعداد روزهای دوره و جمعه‌ها
        $dayCount    = (int) ($validated['custom_rates']['day_count'] ?? $baseRates['day_count'] ?? 30);
        $fridayCount = (int) ($validated['custom_rates']['friday_count'] ?? $baseRates['friday_count'] ?? 4);

        $validated['hours'] = [
            'mid'    => (float) $validated['daily_hours']['mid'] * $dayCount,
            'peak'   => (float) $validated['daily_hours']['peak'] * $dayCount,
            'low'    => (float) $validated['daily_hours']['low'] * $dayCount,
            'friday' => (float) $validated['daily_hours']['friday'] * $fridayCount,
        ];

        $validated['allowed'] = [
            'flat'      => $request->boolean('allowed.flat'),
            'slot'      => $request->boolean('allowed.slot'),
            'renewable' => $request->boolean('allowed.renewable'),
        ];
        $validated['include_friday_in_flat'] = $request->boolean('include_friday_in_flat');
        $validated['enforce_basket']         = $request->boolean('enforce_basket');

        $result = $optimizer->optimize($customer, $baseRates, $validated);

        return view('procurement.advisor', compact(
            'customers',
            'periods',
            'customer',
            'period',
            'result',
            'validated'
        ));
    }

    private function stripCommas(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->stripCommas($value);
            } elseif (is_string($value)) {
                $data[$key] = str_replace(',', '', $value);
            }
        }
        return $data;
    }
}
