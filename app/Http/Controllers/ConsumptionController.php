<?php

namespace App\Http\Controllers;

use App\Models\Consumption;
use App\Models\Customer;
use App\Models\Period;
use App\Models\Purchase;
use App\Models\OfficialBill;
use App\Services\PeriodRateService;
use App\Services\AiExtractors\BillExtractorManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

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
        $customers = Customer::select('id', 'name', 'bill_identifier', 'contracted_demand')->orderBy('name')->get();
        $activePeriods = Period::where('status', 1)->orderBy('year', 'desc')->orderBy('month', 'desc')->get();

        $periodFlags = [];
        $periodHours = [];

        foreach ($activePeriods as $period) {
            $periodFlags[$period->id] = [
                'has_peak'   => $period->has_peak ?? 1,
                'has_friday' => $period->has_friday ?? 1,
            ];

            $periodHours[$period->id] = [
                'mid'    => $period->mid_hours ?? 240,
                'peak'   => $period->peak_hours ?? 120,
                'low'    => $period->low_hours ?? 240,
                'friday' => $period->friday_hours ?? 120,
            ];
        }

        return view('consumptions.create', compact('customers', 'activePeriods', 'periodFlags', 'periodHours'));
    }

    /**
     * ذخیره اطلاعات مصرف جدید در دیتابیس
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'period_id'   => 'required|exists:periods,id',
            'all_mid_use' => 'required',
            'all_pik_use' => 'required',
            'all_low_use' => 'required',
        ], [
            'customer_id.required' => 'انتخاب مشترک الزامی است.',
            'period_id.required'   => 'انتخاب دوره مصرف الزامی است.',
            'all_mid_use.required' => 'درج مصرف میان‌بار الزامی است.',
            'all_pik_use.required' => 'درج مصرف اوج‌بار الزامی است.',
            'all_low_use.required' => 'درج مصرف کم‌بار الزامی است.',
        ]);

        $clean = fn($val) => $this->cleanNumber($val);

        DB::beginTransaction();
        try {
            $customerId = (int) $request->customer_id;
            $periodId   = (int) $request->period_id;

            // جستجو حتی میان رکوردهای Soft Delete شده
            $consumption = Consumption::withTrashed()
                ->where('customer_id', $customerId)
                ->where('period_id', $periodId)
                ->first();

            $consumptionData = [
                'customer_id'     => $customerId,
                'period_id'       => $periodId,
                'user_id'         => auth()->id(),
                'all_mid_use'     => $clean($request->all_mid_use),
                'all_pik_use'     => $clean($request->all_pik_use),
                'all_low_use'     => $clean($request->all_low_use),
                'all_friday_use'  => $clean($request->all_friday_use),
                'reactive_use'    => $clean($request->reactive_use),
                'contract_power'  => $clean($request->contract_power),
                'use_power'       => $clean($request->use_power),
                'debt'            => $clean($request->debt),
                'adjustment'      => $clean($request->adjustment),
                'adjustment_type' => $request->adjustment_type ?? 1,
            ];

            if ($consumption) {
                if ($consumption->trashed()) {
                    $consumption->restore();
                }
                $consumption->update($consumptionData);
                $actionMsg = 'اطلاعات مصرف دوره با موفقیت به‌روزرسانی و جایگزین رکورد پیشین گردید.';
            } else {
                $consumption = Consumption::create($consumptionData);
                $actionMsg = 'اطلاعات کارکرد مصرف دوره با موفقیت ثبت شد.';
            }

            // ۱. جابجایی و مدیریت فایل‌های پیوست صورتحساب‌ها
            $energyFilePath = $this->resolveAndStoreBillFile(
                $request->file('manual_energy_file'),
                $request->input('temp_energy_bill_file'),
                $customerId,
                $periodId,
                'energy'
            );

            $transitFilePath = $this->resolveAndStoreBillFile(
                $request->file('manual_transit_file'),
                $request->input('temp_transit_bill_file'),
                $customerId,
                $periodId,
                'transit'
            );

            $consumption->update([
                'energy_bill_file'  => $energyFilePath ?? $consumption->energy_bill_file,
                'transit_bill_file' => $transitFilePath ?? $consumption->transit_bill_file,
            ]);

            // ۲. ثبت / به‌روزرسانی رکوردهای رابطه‌ای رسمی در official_bills و official_bill_items
            if ($request->filled('official_energy_data')) {
                $energyData = is_array($request->official_energy_data)
                    ? $request->official_energy_data
                    : json_decode($request->official_energy_data, true);

                if (is_array($energyData)) {
                    $this->saveOfficialBill($consumption, 'energy', $energyData, $consumption->energy_bill_file);
                }
            }

            if ($request->filled('official_transit_data')) {
                $transitData = is_array($request->official_transit_data)
                    ? $request->official_transit_data
                    : json_decode($request->official_transit_data, true);

                if (is_array($transitData)) {
                    $this->saveOfficialBill($consumption, 'transit', $transitData, $consumption->transit_bill_file);
                }
            }

            // ۳. همگام‌سازی ردیف‌های قراردادهای خرید (Purchases)
            $this->syncPurchases($request, $consumption, $customerId, $periodId, $clean);

            DB::commit();

            return redirect()->route('consumptions.index')->with('success', $actionMsg);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Consumption Store Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'خطا در ثبت اطلاعات: ' . $e->getMessage());
        }
    }

    /**
     * نمایش فرم ویرایش
     */
    public function edit(Consumption $consumption)
    {
        if ($consumption->is_locked) {
            return redirect()->route('consumptions.index')
                ->with('error', 'این رکورد به دلیل صدور صورتحساب نهایی قفل شده و غیرقابل ویرایش است.');
        }

        $consumption->load('purchases');

        $customers = Customer::select('id', 'name', 'bill_identifier', 'contracted_demand')->orderBy('name')->get();
        $activePeriods = Period::where('status', 1)->orderBy('year', 'desc')->orderBy('month', 'desc')->get();

        $energyBill = OfficialBill::where('consumption_id', $consumption->id)
            ->where('bill_type', 'energy')
            ->with('items')
            ->first();

        $transitBill = OfficialBill::where('consumption_id', $consumption->id)
            ->where('bill_type', 'transit')
            ->with('items')
            ->first();

        $existingEnergyFinancials = $energyBill
            ? $energyBill->items->pluck('amount', 'key_name')->toArray()
            : [];

        $existingTransitFinancials = $transitBill
            ? $transitBill->items->pluck('amount', 'key_name')->toArray()
            : [];

        if ($energyBill && !isset($existingEnergyFinancials['total_payable'])) {
            $existingEnergyFinancials['total_payable'] = $energyBill->total_amount;
        }
        if ($transitBill && !isset($existingTransitFinancials['transit_total_payable'])) {
            $existingTransitFinancials['transit_total_payable'] = $transitBill->total_amount;
        }

        $periodFlags = [];
        $periodHours = [];

        foreach ($activePeriods as $period) {
            $periodFlags[$period->id] = [
                'has_peak'   => $period->has_peak ?? 1,
                'has_friday' => $period->has_friday ?? 1,
            ];
            $periodHours[$period->id] = [
                'mid'    => $period->mid_hours ?? 240,
                'peak'   => $period->peak_hours ?? 120,
                'low'    => $period->low_hours ?? 240,
                'friday' => $period->friday_hours ?? 120,
                'total'  => ($period->mid_hours ?? 240) + ($period->peak_hours ?? 120) + ($period->low_hours ?? 240) + ($period->friday_hours ?? 120),
            ];
        }

        return view('consumptions.edit', compact(
            'consumption',
            'customers',
            'activePeriods',
            'energyBill',
            'transitBill',
            'existingEnergyFinancials',
            'existingTransitFinancials',
            'periodFlags',
            'periodHours'
        ));
    }

    /**
     * بروزرسانی اطلاعات در دیتابیس
     */
    public function update(Request $request, Consumption $consumption)
    {
        $request->validate([
            'customer_id'  => 'required|exists:customers,id',
            'period_id'    => 'required|exists:periods,id',
            'all_mid_use'  => 'required',
            'all_pik_use'  => 'nullable',
            'all_low_use'  => 'required',
        ]);

        $clean = fn($val) => $this->cleanNumber($val);

        DB::beginTransaction();
        try {
            $customerId = (int) $request->customer_id;
            $periodId   = (int) $request->period_id;

            // ۱. به‌روزرسانی مقادیر مصرف فیزیکی
            $consumption->update([
                'customer_id'    => $customerId,
                'period_id'      => $periodId,
                'all_mid_use'    => $clean($request->all_mid_use),
                'all_pik_use'    => $clean($request->all_pik_use),
                'all_low_use'    => $clean($request->all_low_use),
                'all_friday_use' => $clean($request->all_friday_use),
                'reactive_use'   => $clean($request->reactive_use),
                'contract_power' => $clean($request->contract_power),
                'use_power'      => $clean($request->use_power),
                'debt'           => $clean($request->debt),
                'adjustment'     => $clean($request->adjustment),
            ]);

            // ۲. جابجایی فایل‌های احتمالی جدید
            $energyFilePath = $this->resolveAndStoreBillFile(
                $request->file('manual_energy_file'),
                $request->input('temp_energy_bill_file'),
                $customerId,
                $periodId,
                'energy'
            );

            $transitFilePath = $this->resolveAndStoreBillFile(
                $request->file('manual_transit_file'),
                $request->input('temp_transit_bill_file'),
                $customerId,
                $periodId,
                'transit'
            );

            if ($energyFilePath) {
                $consumption->update(['energy_bill_file' => $energyFilePath]);
            }
            if ($transitFilePath) {
                $consumption->update(['transit_bill_file' => $transitFilePath]);
            }

            // ۳. همگام‌سازی خریدها
            $this->syncPurchases($request, $consumption, $customerId, $periodId, $clean);

            // ۴. به‌روزرسانی اقلام صورتحساب‌های رسمی
            if ($request->filled('official_energy_data')) {
                $energyData = is_array($request->official_energy_data)
                    ? $request->official_energy_data
                    : json_decode($request->official_energy_data, true);

                if (is_array($energyData)) {
                    $this->saveOfficialBill($consumption, 'energy', $energyData, $consumption->energy_bill_file);
                }
            }

            if ($request->filled('official_transit_data')) {
                $transitData = is_array($request->official_transit_data)
                    ? $request->official_transit_data
                    : json_decode($request->official_transit_data, true);

                if (is_array($transitData)) {
                    $this->saveOfficialBill($consumption, 'transit', $transitData, $consumption->transit_bill_file);
                }
            }

            DB::commit();

            return redirect()->route('consumptions.index')->with('success', 'اطلاعات کارکرد مصرف و صورتحساب‌ها با موفقیت ویرایش شد.');

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Consumption Update Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return back()->withInput()->with('error', 'خطا در ویرایش اطلاعات: ' . $e->getMessage());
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

    /**
     * ایجاد یا به‌روزرسانی یکپارچه مدل OfficialBill و ردیف‌های OfficialBillItem
     */
    protected function saveOfficialBill(Consumption $consumption, string $type, array $data, ?string $filePath): ?OfficialBill
    {
        try {
            $serial = !empty($data['bill_number'])
                ? (string) $data['bill_number']
                : strtoupper($type) . '-' . $consumption->id . '-' . time();

            $totalAmount = (float) ($type === 'energy'
                ? ($data['total_payable'] ?? $data['current_total'] ?? 0)
                : ($data['transit_total_payable'] ?? $data['transit_base_price'] ?? 0));

            // ذخیره یا ویرایش با شرط دقیق bill_type
            $officialBill = OfficialBill::updateOrCreate(
                [
                    'consumption_id' => $consumption->id,
                    'bill_type'      => $type,
                ],
                [
                    'customer_id'    => $consumption->customer_id,
                    'period_id'      => $consumption->period_id,
                    'bill_serial'    => $serial,
                    'file_path'      => $filePath,
                    'total_amount'   => $totalAmount,
                    'raw_ai_payload' => $data, // با کستینگ اتوماتیک لاراول
                ]
            );

            // پاکسازی آیتم‌های قبلی و ساخت دوباره
            $officialBill->items()->delete();

            $itemsMap = ($type === 'energy') ? [
                'energy_price'       => 'بهای انرژی تامین شده شبکه (نیابت)',
                'difference_price'   => 'مابه‌التفاوت اجرای مقررات',
                'renewable_price'    => 'ماده ۱۶ جهش تولید (تجدیدپذیر)',
                'fuel_price'         => 'سوخت نیروگاهی (تبصره ۱۴)',
                'abonman'            => 'آبونمان',
                'abuse_power_price'  => 'تجاوز از قدرت (دیماند)',
                'reactive_price'     => 'بهای توان راکتیو',
                'unused_deduction'   => 'بستانکاری بازخرید عدم مصرف',
                'tax'                => 'مالیات بر ارزش افزوده (۱۰٪)',
                'charge'             => 'عوارض برق (۱۰٪)',
                'debt'               => 'بدهی / بستانکاری قبلی انرژی',
                'adjustment'         => 'تعدیلات صورتحساب انرژی',
                'current_total'      => 'صورتحساب دوره جاری',
                'total_payable'      => 'مبلغ نهایی قابل پرداخت',
            ] : [
                'transit_kwh'           => 'انرژی مشمول ترانزیت (kWh)',
                'transit_rate'          => 'نرخ مصوب ترانزیت',
                'transit_base_price'    => 'هزینه ترانزیت خالص',
                'transit_tax'           => 'مالیات و عوارض ترانزیت (۱۰٪)',
                'transit_debt'          => 'بدهی / بستانکاری قبلی ترانزیت',
                'transit_adjustment'    => 'تعدیلات فاکتور ترانزیت',
                'transit_total_payable' => 'مبلغ کل قابل پرداخت ترانزیت',
            ];

            foreach ($itemsMap as $key => $title) {
                if (isset($data[$key]) && $data[$key] !== '' && $data[$key] !== null) {
                    $officialBill->items()->create([
                        'key_name'    => $key,
                        'title'       => $title,
                        'amount'      => $this->cleanNumber($data[$key]),
                        'description' => $type === 'energy' ? 'اقلام صورتحساب رسمی انرژی' : 'اقلام فاکتور رسمی ترانزیت',
                    ]);
                }
            }

            return $officialBill;

        } catch (\Throwable $e) {
            Log::error("Direct Error in saveOfficialBill [{$type}]: " . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            throw $e;
        }
    }

    /**
     * همگام‌سازی و ذخیره ردیف‌های خرید انرژی
     */
    protected function syncPurchases(Request $request, Consumption $consumption, int $customerId, int $periodId, callable $clean): void
    {
        $consumption->purchases()->delete();

        if ($request->has('purchases') && is_array($request->purchases)) {
            $validTypes = array_keys(Purchase::TYPE_TITLE ?? []);

            foreach ($request->purchases as $idx => $p) {
                $midUsage    = $clean($p['mid_usage'] ?? 0);
                $peakUsage   = $clean($p['peak_usage'] ?? 0);
                $lowUsage    = $clean($p['low_usage'] ?? 0);
                $fridayUsage = $clean($p['friday_usage'] ?? 0);
                $sum         = $midUsage + $peakUsage + $lowUsage + $fridayUsage;

                if ($sum <= 0) {
                    continue;
                }

                $documentPath = $p['existing_document_path'] ?? null;
                if ($request->hasFile("purchases.{$idx}.document")) {
                    $docDir = "purchases_docs/{$customerId}/period_{$periodId}";
                    $documentPath = $request->file("purchases.{$idx}.document")->store($docDir, 'public');
                }

                $rawType = (int) ($p['type'] ?? Purchase::TYPE_BILATERAL);
                $type    = in_array($rawType, $validTypes, true) ? $rawType : Purchase::TYPE_BILATERAL;

                Purchase::create([
                    'consumption_id' => $consumption->id,
                    'type'           => $type,
                    'document_path'  => $documentPath,
                    'description'    => !empty($p['description']) ? trim((string) $p['description']) : null,
                    'mid_usage'      => $midUsage,
                    'mid_rate'       => $clean($p['mid_rate'] ?? 0),
                    'peak_usage'     => $peakUsage,
                    'peak_rate'      => $clean($p['peak_rate'] ?? 0),
                    'low_usage'      => $lowUsage,
                    'low_rate'       => $clean($p['low_rate'] ?? 0),
                    'friday_usage'   => $fridayUsage,
                    'friday_rate'    => $clean($p['friday_rate'] ?? 0),
                    'all_usage'      => $sum,
                ]);
            }
        }
    }

    /**
     * جابجایی امن فایل از پوشه موقت یا ذخیره فایل جدید دستی
     */
    protected function resolveAndStoreBillFile($manualFile, ?string $tempPath, int $customerId, int $periodId, string $type): ?string
    {
        $storageDir = "bills/{$customerId}/period_{$periodId}";

        if ($manualFile) {
            return $manualFile->store($storageDir, 'public');
        }

        if (!empty($tempPath) && Storage::disk('public')->exists($tempPath)) {
            $ext = pathinfo($tempPath, PATHINFO_EXTENSION) ?: 'png';
            $finalPath = "{$storageDir}/{$type}_bill_" . time() . ".{$ext}";
            Storage::disk('public')->move($tempPath, $finalPath);
            return $finalPath;
        }

        return null;
    }

    /**
     * پاک‌سازی کاراکترهای اضافه و تبدیل ارقام فارسی به اعشاری انگلیسی
     */
    protected function cleanNumber($val): float
    {
        if ($val === null || $val === '') return 0.0;
        $val = str_replace([',', ' '], '', (string) $val);
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $val = str_replace($fa, $en, $val);
        return is_numeric($val) ? (float) $val : 0.0;
    }

    /**
     * استخراج هوشمند اطلاعات صورتحساب انرژی یا ترانزیت
     */
    public function extractBill(Request $request, BillExtractorManager $manager)
    {
        $request->validate([
            'bill_file'      => 'required|file|mimes:pdf,jpg,jpeg,png|max:15360',
            'rendered_image' => 'nullable|file|mimes:png,jpg,jpeg|max:15360',
            'bill_type'      => 'nullable|in:energy,transit',
            'provider'       => 'nullable|in:gemini,openai,openrouter',
        ]);

        $billType  = $request->input('bill_type', 'energy');
        $driver    = $request->input('provider');
        $extractor = $driver ? $manager->driver($driver) : $manager->driver();
        $traceId   = (string) Str::uuid();
        $fileHash  = hash_file('sha256', $request->file('bill_file')->getRealPath());

        Log::info('Bill extraction started', [
            'trace_id' => $traceId,
            'file_sha256' => $fileHash,
            'bill_type' => $billType,
            'provider' => $driver ?: 'default',
        ]);

        $fileForAi = $request->hasFile('rendered_image')
            ? $request->file('rendered_image')
            : $request->file('bill_file');

        $result = $extractor->extract($fileForAi, $billType);

        if (!$result['success']) {
            Log::warning('Bill extraction failed', [
                'trace_id' => $traceId,
                'file_sha256' => $fileHash,
                'bill_type' => $billType,
                'message' => $result['message'] ?? 'Extraction failed',
            ]);
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'خطا در پردازش صورتحساب',
                'trace_id' => $traceId,
            ], 422);
        }

        Log::info('Bill extraction completed', [
            'trace_id' => $traceId,
            'file_sha256' => $fileHash,
            'bill_type' => $billType,
            'model' => $result['model_used'] ?? 'configured-default',
            'warning_count' => count($result['quality_warnings'] ?? []),
        ]);

        $tempPath = $request->file('bill_file')->store('temp_bills', 'public');
        $result['temp_file_path'] = $tempPath;
        $result['bill_type']      = $billType;
        $result['trace_id']       = $traceId;

        return response()->json($result);
    }

    /**
     * دریافت داینامیک نرخ‌ها و ساعات دوره
     */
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

    /**
     * بررسی لحظه‌ای تکراری بودن رکورد مصرف
     */
    public function checkDuplicate(Request $request)
    {
        try {
            $customerId = $request->query('customer_id');
            $periodId   = $request->query('period_id');
            $ignoreId   = $request->query('ignore_id');

            if (empty($customerId) || empty($periodId)) {
                return response()->json([
                    'exists'   => false,
                    'edit_url' => null,
                    'message'  => null,
                ]);
            }

            $query = Consumption::where('customer_id', $customerId)
                ->where('period_id', $periodId);

            if (!empty($ignoreId)) {
                $query->where('id', '!=', $ignoreId);
            }

            $existing = $query->first();

            $editUrl = null;
            if ($existing) {
                $editUrl = Route::has('consumptions.edit')
                    ? route('consumptions.edit', $existing->id)
                    : url("/consumptions/{$existing->id}/edit");
            }

            return response()->json([
                'exists'   => (bool) $existing,
                'edit_url' => $editUrl,
                'message'  => 'برای این مشترک در این دوره قبلاً اطلاعات مصرف ثبت شده است.',
            ]);

        } catch (\Throwable $e) {
            Log::error('CheckDuplicate Error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'exists'   => false,
                'error'    => $e->getMessage(),
            ], 200);
        }
    }
}
