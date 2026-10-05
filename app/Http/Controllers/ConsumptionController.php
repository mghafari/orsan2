<?php

namespace App\Http\Controllers;

use App\Models\Consumption;
use App\Models\Customer;
use App\Models\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\PeriodRateService;
use App\Services\AiBillExtractorService;
use App\Services\AiExtractors\BillExtractorManager;


class ConsumptionController extends Controller
{
    /**
     * نمایش لیست مصارف همراه با فیلترها
     */
    public function index(Request $request)
    {
        $query = Consumption::with(['customer', 'period']);

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('period_id')) {
            $query->where('period_id', $request->period_id);
        }

        $consumptions = $query->latest()->paginate(15);
        $customers = Customer::select('id', 'name', 'bill_identifier')->orderBy('name')->get();
        $periods = Period::orderBy('year', 'desc')->orderBy('month', 'desc')->get();

        return view('consumptions.index', compact('consumptions', 'customers', 'periods'));
    }

    /**
     * نمایش فرم ثبت مصرف جدید
     */
    public function create()
    {
        // 1. واکشی مشترکین همراه با 'قدرت قراردادی' برای پر شدن خودکار در فرم
        // استفاده از نام صحیح فیلد (contracted_demand) که شما در مایگریشن مشترکین قرار دادید
        $customers = Customer::select('id', 'name', 'bill_identifier', 'contracted_demand')->orderBy('name')->get();

        // 2. واکشی دوره‌های فعال
        $activePeriods = Period::where('status', 1)->orderBy('year', 'desc')->orderBy('month', 'desc')->get();

        // 3. آماده‌سازی آرایه‌های هوشمند برای جاوااسکریپت فرم
        $periodFlags = [];
        $periodHours = [];

        foreach ($activePeriods as $period) {
            // نکته مهم: این مقادیر در آینده باید از جدول period_terms خوانده شوند.
            $periodFlags[$period->id] = [
                'has_peak' => 1,
                'has_friday' => 1,
            ];

            $periodHours[$period->id] = [
                'mid' => 240,    // مثال
                'peak' => 120,   // مثال
                'low' => 240,    // مثال
                'friday' => 120, // مثال
            ];
        }

        return view('consumptions.create', compact('customers', 'activePeriods', 'periodFlags', 'periodHours'));
    }

    /**
     * ذخیره اطلاعات مصرف جدید در دیتابیس
     */
    public function store(Request $request)
    {
        $this->sanitizeCommas($request); // پاک‌سازی کاماهای اعداد قبل از اعتبارسنجی
        $validated = $this->validateConsumption($request);

        // جلوگیری از ثبت فاکتور تکراری برای یک مشترک در یک ماه مشخص
        $exists = Consumption::where('customer_id', $validated['customer_id'])
            ->where('period_id', $validated['period_id'])
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'برای این مشترک در این دوره زمانی، قبلاً اطلاعات مصرفی ثبت شده است.');
        }

        $validated['user_id'] = auth()->id();

        try {
            DB::beginTransaction();

            // ذخیره داده‌های مصرف
            $consumption = Consumption::create($validated);

            // ذخیره ردیف‌های خریدهای خارج از شبکه
            if (!empty($validated['purchases'])) {
                foreach ($validated['purchases'] as $purchaseData) {
                    $consumption->purchases()->create($purchaseData);
                }
            }

            DB::commit();
            return redirect()->route('consumptions.index')->with('success', 'اطلاعات مصرف و خرید با موفقیت ثبت شد.');

        } catch (\Exception $e) {
            DB::rollBack();
            // پیشنهاد: در محیط Development می‌توانید پیام خطای لاراول را چاپ کنید تا راحت‌تر دیباگ شود:
            // return back()->withInput()->with('error', 'خطا در ثبت اطلاعات دیتابیس: ' . $e->getMessage());
            return back()->withInput()->with('error', 'خطا در ثبت اطلاعات دیتابیس. لطفا مجدداً تلاش کنید.');
        }
    }

    /**
     * نمایش فرم ویرایش
     */
    public function edit(Consumption $consumption)
    {
        // جلوگیری از ویرایش فاکتورهای قفل شده (مثلاً آنهایی که قبض صادر شده)
        if ($consumption->is_locked) {
            return redirect()->route('consumptions.index')->with('error', 'این فاکتور صادر شده و غیرقابل ویرایش است.');
        }

        $consumption->load('purchases');
        $customers = Customer::select('id', 'name', 'bill_identifier', 'contracted_demand')->orderBy('name')->get();
        $activePeriods = Period::where('status', 1)->orderBy('year', 'desc')->orderBy('month', 'desc')->get();

        $periodFlags = [];
        $periodHours = [];

        foreach ($activePeriods as $period) {
            $periodFlags[$period->id] = ['has_peak' => 1, 'has_friday' => 1];
            $periodHours[$period->id] = ['mid' => 240, 'peak' => 120, 'low' => 240, 'friday' => 120];
        }

        return view('consumptions.create', compact('consumption', 'customers', 'activePeriods', 'periodFlags', 'periodHours'));
    }

    /**
     * بروزرسانی اطلاعات در دیتابیس
     */
    public function update(Request $request, Consumption $consumption)
    {
        if ($consumption->is_locked) {
            return redirect()->route('consumptions.index')->with('error', 'این فاکتور صادر شده و غیرقابل ویرایش است.');
        }

        $this->sanitizeCommas($request);
        $validated = $this->validateConsumption($request, $consumption->id);

        try {
            DB::beginTransaction();

            // آپدیت اطلاعات اصلی
            $consumption->update($validated);

            // حذف خریدهای قبلی و ثبت مجدد (راهکار ساده و مطمئن برای همگام‌سازی)
            $consumption->purchases()->delete();

            if (!empty($validated['purchases'])) {
                foreach ($validated['purchases'] as $purchaseData) {
                    $consumption->purchases()->create($purchaseData);
                }
            }

            DB::commit();
            return redirect()->route('consumptions.index')->with('success', 'اطلاعات مصرف با موفقیت بروزرسانی شد.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'خطا در بروزرسانی دیتابیس.');
        }
    }

    /**
     * حذف فاکتور مصرفی (حذف نرم)
     */
    public function destroy(Consumption $consumption)
    {
        if ($consumption->is_locked) {
            return back()->with('error', 'رکورد قفل شده امکان حذف ندارد.');
        }

        $consumption->delete();
        return redirect()->route('consumptions.index')->with('success', 'رکورد مصرفی با موفقیت حذف شد.');
    }

    /* ---------------------------------------------------------
     * متدهای کمکی (Helper Methods)
     * --------------------------------------------------------- */

    /**
     * اعتبارسنجی قوانین فرم
     */
    private function validateConsumption(Request $request, $ignoreId = null)
    {
        return $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'period_id' => 'required|exists:periods,id',

            'all_mid_use' => 'nullable|numeric',
            'all_pik_use' => 'nullable|numeric',
            'all_low_use' => 'nullable|numeric',
            'all_friday_use' => 'nullable|numeric',

            'reactive_use' => 'nullable|numeric',
            // تغییر نام این فیلد به contracted_demand
            'contract_power' => 'required|numeric',
            'use_power' => 'required|numeric',

            'debt' => 'required|numeric',
            'adjustment' => 'required|numeric',
            'adjustment_type' => 'required|boolean',

            'purchases' => 'nullable|array',
            'purchases.*.type' => 'required|integer',
            'purchases.*.peak_usage' => 'nullable|numeric',
            'purchases.*.peak_rate' => 'nullable|numeric',
            'purchases.*.mid_usage' => 'nullable|numeric',
            'purchases.*.mid_rate' => 'nullable|numeric',
            'purchases.*.low_usage' => 'nullable|numeric',
            'purchases.*.low_rate' => 'nullable|numeric',
            'purchases.*.friday_usage' => 'nullable|numeric',
            'purchases.*.friday_rate' => 'nullable|numeric',
        ]);
    }

    /**
     * حذف کاما از اعداد ارسالی (جهت جلوگیری از خطای دیتابیس حتی اگر JS غیرفعال باشد)
     */
    private function sanitizeCommas(Request $request)
    {
        $input = $request->all();
        $fieldsToSanitize = [
            'all_mid_use', 'all_pik_use', 'all_low_use', 'all_friday_use',
            'reactive_use', 'use_power', 'contract_power', 'debt', 'adjustment'
        ];

        foreach ($fieldsToSanitize as $field) {
            if (isset($input[$field])) {
                $input[$field] = str_replace(',', '', $input[$field]);
            }
        }

        if (isset($input['purchases']) && is_array($input['purchases'])) {
            foreach ($input['purchases'] as &$purchase) {
                $purchaseFields = [
                    'peak_usage', 'peak_rate', 'mid_usage', 'mid_rate',
                    'low_usage', 'low_rate', 'friday_usage', 'friday_rate'
                ];
                foreach ($purchaseFields as $pf) {
                    if (isset($purchase[$pf])) {
                        $purchase[$pf] = str_replace(',', '', $purchase[$pf]);
                    }
                }
            }
        }

        $request->replace($input);
    }



    public function getDynamicRates(Request $request, PeriodRateService $rateService)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'period_id'   => 'required|exists:periods,id',
        ]);

        $data = $rateService->getRatesForCustomerAndPeriod(
            (int) $request->customer_id,
            (int) $request->period_id
        );

        return response()->json([
            'success' => true,
            'hours'   => $data['hours'] ?? [],
            'flags'   => $data['flags'] ?? [],
            'rates'   => $data['rates'] ?? []
        ]);
    }



    public function extractBill(Request $request, BillExtractorManager $manager)
    {
        $request->validate([
            'bill_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'provider'  => 'nullable|string' // امکان انتخاب درایور از فرانت‌اند در صورت نیاز
        ]);

        // استفاده از درایور مشخص‌شده یا درایور پیش‌فرض
        $driver = $request->input('provider');
        $extractor = $driver ? $manager->driver($driver) : $manager->driver();

        $result = $extractor->extract($request->file('bill_file'));

        if (!$result['success']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'خطا در پردازش صورتحساب'
            ], 422);
        }

        return response()->json($result);
    }
}
