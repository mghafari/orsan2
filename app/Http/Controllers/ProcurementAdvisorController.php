<?php

namespace App\Http\Controllers;

use App\Models\Consumption;
use App\Models\Customer;
use App\Models\Period;
use App\Services\PeriodRateService;
use App\Services\Procurement\OptimalProcurementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use InvalidArgumentException;
use App\Services\Procurement\ScenarioComparisonService;

class ProcurementAdvisorController extends Controller
{
    public function index(Request $request, ?string $resultId = null)
    {
        return $this->showForm($request, 'advisor', $resultId);
    }

    private function showForm(Request $request, string $view, ?string $resultId)
    {
        $data = [];
        if ($resultId !== null) {
            $data = Cache::get($this->resultKey($request, $view, $resultId));
            if ($data === null) {
                return redirect()->route($view === 'advisor' ? 'procurement.index' : 'procurement.compare')
                    ->withErrors(['result' => 'این نتیجه دیگر در دسترس نیست. برای مشاهدهٔ نتیجه، محاسبه را دوباره اجرا کنید.']);
            }
        }
        $customers = Customer::select('id', 'name', 'bill_identifier', 'contracted_demand')->orderBy('name')->get();
        $periods   = Period::where('status', 1)->orderBy('year', 'desc')->orderBy('month', 'desc')->get();

        return view('procurement.'.$view, $data + compact('customers', 'periods'));
    }

    private function resultKey(Request $request, string $view, string $resultId): string
    {
        return 'procurement:'.$request->session()->getId().':'.$view.':'.$resultId;
    }

    private function redirectToResult(Request $request, string $view, array $data)
    {
        $resultId = (string) Str::uuid();
        Cache::put($this->resultKey($request, $view, $resultId), $data, now()->addMinutes((int) config('session.lifetime')));
        return redirect()->route($view === 'advisor' ? 'procurement.result' : 'procurement.compare.result', ['resultId' => $resultId], 303);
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
        $rates    = $rateData['rates'] ?? [];

        $dayCount    = max(1, (int) ($rates['day_count'] ?? 30));
        $fridayCount = max(1, (int) ($rates['friday_count'] ?? 4));

        $rawMid    = (float) ($rates['mid_hour_count'] ?? 12);
        $rawPeak   = (float) ($rates['peak_hour_count'] ?? 5);
        $rawLow    = (float) ($rates['low_hour_count'] ?? 7);
        $rawFriday = (float) ($rates['friday_hour_count'] ?? 0);

        // تشخیص خودکار روزانه یا ماهانه بودن ساعات در آرایه rates
        $isMonthly = ($rawMid > 24 || $rawPeak > 24 || $rawLow > 24);

        if ($isMonthly) {
            $dailyFriday = $rawFriday > 0 ? round($rawFriday / $fridayCount, 2) : 0;
            $dailyMid    = round($rawMid / $dayCount, 2);
            $dailyLow    = round($rawLow / $dayCount, 2);
            $dailyPeak   = round(($rawPeak + $rawFriday) / $dayCount, 2);
        } else {
            $dailyMid    = $rawMid;
            $dailyPeak   = $rawPeak;
            $dailyLow    = $rawLow;
            $dailyFriday = $rawFriday > 24 ? round($rawFriday / $fridayCount, 2) : $rawFriday;
        }

        $existingConsumption = Consumption::with('purchases')
            ->where('customer_id', $customerId)
            ->where('period_id', $periodId)
            ->first();

        return response()->json([
            'success'     => true,
            'rates'       => $rates,
            'daily_hours' => [
                'mid'          => $dailyMid,
                'peak'         => $dailyPeak,
                'low'          => $dailyLow,
                'friday'       => $dailyFriday,
                'day_count'    => $dayCount,
                'friday_count' => $fridayCount,
            ],
            'consumption' => $existingConsumption ? [
                'mid'                 => (float) $existingConsumption->all_mid_use,
                'peak'                => (float) $existingConsumption->all_pik_use,
                'low'                 => (float) $existingConsumption->all_low_use,
                'friday'              => (float) $existingConsumption->all_friday_use,
                'reactive_use'        => (float) $existingConsumption->reactive_use,
                'contract_power'      => (float) $existingConsumption->contract_power,
                'use_power'           => (float) $existingConsumption->use_power,
                'apply_abuse_penalty' => (bool) $existingConsumption->apply_abuse_penalty,
            ] : null,
            'existing_purchases' => $existingConsumption ? $existingConsumption->purchases->map(fn($p) => [
                'type'         => $p->type,
                'mid_usage'    => (float) $p->mid_usage,
                'peak_usage'   => (float) $p->peak_usage,
                'low_usage'    => (float) $p->low_usage,
                'friday_usage' => (float) $p->friday_usage,
                'rate'         => (float) ($p->rate ?: $p->mid_rate ?: 0),
                'mid_rate'     => (float) ($p->mid_rate ?? $p->rate ?? 0),
                'peak_rate'    => (float) ($p->peak_rate ?? $p->rate ?? 0),
                'low_rate'     => (float) ($p->low_rate ?? $p->rate ?? 0),
                'friday_rate'  => (float) ($p->friday_rate ?? $p->rate ?? 0),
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
            'customer_id'         => 'required|exists:customers,id',
            'period_id'           => 'required|exists:periods,id',
            'contract_power'      => 'nullable|numeric|min:0',
            'use_power'           => 'nullable|numeric|min:0',
            'reactive_use'        => 'nullable|numeric|min:0',
            'apply_abuse_penalty' => 'nullable|boolean',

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
            'existing_purchases.*.mid_rate'     => 'nullable|numeric|min:0',
            'existing_purchases.*.peak_rate'    => 'nullable|numeric|min:0',
            'existing_purchases.*.low_rate'     => 'nullable|numeric|min:0',
            'existing_purchases.*.friday_rate'  => 'nullable|numeric|min:0',
            'flat_purchase_type'                => 'nullable|integer',
            'slot_purchase_type'                => 'nullable|integer',

            'custom_rates'          => 'nullable|array',
            'offer_rates.flat'      => 'nullable|numeric|gt:0|required_if:allowed.flat,1',
            'offer_rates.mid'       => 'nullable|numeric|gt:0|required_if:allowed.slot,1',
            'offer_rates.peak'      => 'nullable|numeric|gt:0|required_if:allowed.slot,1',
            'offer_rates.low'       => 'nullable|numeric|gt:0|required_if:allowed.slot,1',
            'offer_rates.renewable' => 'nullable|numeric|gt:0|required_if:allowed.renewable,1',

            'include_friday_in_flat' => 'nullable|boolean',
            'enforce_basket'         => 'nullable|boolean',
            'zero_grid_supply'       => 'nullable|boolean',
        ], [
            'offer_rates.flat.required_if'      => 'در صورت مجاز بودن بار ثابت، وارد کردن نرخ پیشنهادی بار ثابت الزامی است.',
            'offer_rates.mid.required_if'       => 'در صورت مجاز بودن بار بازه‌ای، وارد کردن نرخ بازه‌ای میان‌باری الزامی است.',
            'offer_rates.peak.required_if'      => 'در صورت مجاز بودن بار بازه‌ای، وارد کردن نرخ بازه‌ای اوج‌بار الزامی است.',
            'offer_rates.low.required_if'       => 'در صورت مجاز بودن بار بازه‌ای، وارد کردن نرخ بازه‌ای کم‌باری الزامی است.',
            'offer_rates.renewable.required_if' => 'در صورت مجاز بودن تجدیدپذیر، وارد کردن نرخ پیشنهادی تجدیدپذیر الزامی است.',
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);
        $period   = Period::findOrFail($validated['period_id']);

        $ratePackage = $rateService->getRatesForCustomerAndPeriod($customer->id, $period->id);
        $baseRates   = $ratePackage['rates'] ?? [];

        $dayCount    = (int) ($validated['custom_rates']['day_count'] ?? $baseRates['day_count'] ?? 30);
        $fridayCount = (int) ($validated['custom_rates']['friday_count'] ?? $baseRates['friday_count'] ?? 4);

        $dailyMid    = (float) $validated['daily_hours']['mid'];
        $dailyPeak   = (float) $validated['daily_hours']['peak'];
        $dailyLow    = (float) $validated['daily_hours']['low'];
        $dailyFriday = (float) $validated['daily_hours']['friday'];

        // محاسبه کل ساعات ماهانه بدون هم‌پوشانی ساعات اوج جمعه با اوج روزهای عادی
        $fridayMonthlyHours = $dailyFriday * $fridayCount;
        $peakMonthlyHours   = max(0.0, ($dailyPeak * $dayCount) - $fridayMonthlyHours);

        $validated['hours'] = [
            'mid'    => $dailyMid * $dayCount,
            'peak'   => $peakMonthlyHours,
            'low'    => $dailyLow * $dayCount,
            'friday' => $fridayMonthlyHours,
        ];

        $validated['allowed'] = [
            'flat'      => $request->boolean('allowed.flat'),
            'slot'      => $request->boolean('allowed.slot'),
            'renewable' => $request->boolean('allowed.renewable'),
        ];
        $validated['include_friday_in_flat'] = $request->boolean('include_friday_in_flat');
        $validated['enforce_basket']         = $request->boolean('enforce_basket');
        $validated['zero_grid_supply']       = $request->boolean('zero_grid_supply');

        try {
            $result = $optimizer->optimize($customer, $baseRates, $validated);
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['zero_grid_supply' => $e->getMessage()]);
        }

        return $this->redirectToResult($request, 'advisor', compact(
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

    public function compareIndex(Request $request, ?string $resultId = null)
    {
        return $this->showForm($request, 'compare', $resultId);
    }

    public function compareRun(
        Request $request,
        ScenarioComparisonService $comparator,
        PeriodRateService $rateService
    ) {
        $request->replace($this->stripCommas($request->all()));

        $validated = $request->validate([
            'customer_id'         => 'required|exists:customers,id',
            'period_id'           => 'required|exists:periods,id',
            'contract_power'      => 'nullable|numeric|min:0',
            'use_power'           => 'nullable|numeric|min:0',
            'reactive_use'        => 'nullable|numeric|min:0',
            'apply_abuse_penalty' => 'nullable|boolean',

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
            'existing_purchases.*.mid_rate'     => 'nullable|numeric|min:0',
            'existing_purchases.*.peak_rate'    => 'nullable|numeric|min:0',
            'existing_purchases.*.low_rate'     => 'nullable|numeric|min:0',
            'existing_purchases.*.friday_rate'  => 'nullable|numeric|min:0',

            'custom_rates'           => 'nullable|array',
            'offer_rates.flat'       => 'nullable|numeric|min:0',
            'offer_rates.mid'        => 'nullable|numeric|min:0',
            'offer_rates.peak'       => 'nullable|numeric|min:0',
            'offer_rates.low'        => 'nullable|numeric|min:0',
            'offer_rates.renewable'  => 'nullable|numeric|min:0|required_if:include_renewable,1',
            'include_friday_in_flat' => 'nullable|boolean',
            'include_renewable'      => 'nullable|boolean',
        ], [
            'offer_rates.renewable.required_if' => 'در صورت فعال بودن گزینه «لحاظ کردن برق تجدیدپذیر»، وارد کردن نرخ پیشنهادی تجدیدپذیر الزامی است.',
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);
        $period   = Period::findOrFail($validated['period_id']);

        $ratePackage = $rateService->getRatesForCustomerAndPeriod($customer->id, $period->id);
        $baseRates   = $ratePackage['rates'] ?? [];

        $dayCount    = (int) ($validated['custom_rates']['day_count'] ?? $baseRates['day_count'] ?? 30);
        $fridayCount = (int) ($validated['custom_rates']['friday_count'] ?? $baseRates['friday_count'] ?? 4);

        $dailyMid    = (float) $validated['daily_hours']['mid'];
        $dailyPeak   = (float) $validated['daily_hours']['peak'];
        $dailyLow    = (float) $validated['daily_hours']['low'];
        $dailyFriday = (float) $validated['daily_hours']['friday'];

        $fridayMonthlyHours = $dailyFriday * $fridayCount;
        $peakMonthlyHours   = max(0.0, ($dailyPeak * $dayCount) - $fridayMonthlyHours);

        $validated['hours'] = [
            'mid'    => $dailyMid * $dayCount,
            'peak'   => $peakMonthlyHours,
            'low'    => $dailyLow * $dayCount,
            'friday' => $fridayMonthlyHours,
        ];

        $validated['include_friday_in_flat'] = $request->boolean('include_friday_in_flat');
        $validated['include_renewable']      = $request->boolean('include_renewable');

        $comparison = $comparator->compare($customer, $baseRates, $validated);

        return $this->redirectToResult($request, 'compare', compact(
            'customer',
            'period',
            'comparison',
            'validated'
        ));
    }
}
