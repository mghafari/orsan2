<?php

namespace App\Http\Controllers;

use App\Models\Consumption;
use App\Models\Customer;
use App\Models\OfficialBill;
use App\Models\Period;
use App\Models\Purchase;
use App\Services\AiExtractors\BillExtractorManager;
use App\Services\PeriodRateService;
use Hekmatinasser\Verta\Verta;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ConsumptionController extends Controller
{
    /**
     * نمایش لیست مصارف همراه با فیلترها و اعمال سطح دسترسی کاربر
     */
    public function index(Request $request)
    {
        $accessibleIds = $this->getAccessibleCustomerIds();

        $query = Consumption::with(['customer', 'period']);

        // در صورت نداشتن دسترسی کامل، فقط مصارف مشترکین زیرمجموعه کاربر نمایش داده می‌شود
        if ($accessibleIds !== null) {
            $query->whereIn('customer_id', $accessibleIds);
        }

        if ($request->filled('customer_id')) {
            $requestedCustomerId = (int) $request->customer_id;

            if ($accessibleIds !== null && !in_array($requestedCustomerId, $accessibleIds, true)) {
                abort(403, 'شما مجوز مشاهده مصارف این مشترک را ندارید.');
            }

            $query->where('customer_id', $requestedCustomerId);
        }

        if ($request->filled('period_id')) {
            $query->where('period_id', $request->period_id);
        }

        $consumptions = $query->latest()->paginate(15)->withQueryString();

        // فیلتر لیست مشترکین در باکس جستجوی بالای صفحه بر اساس سطح دسترسی
        $customersQuery = Customer::select('id', 'name', 'bill_identifier')->orderBy('name');
        if ($accessibleIds !== null) {
            $customersQuery->whereIn('id', $accessibleIds);
        }
        $customers = $customersQuery->get();

        $periods = Period::orderBy('year', 'desc')->orderBy('month', 'desc')->get();

        return view('consumptions.index', compact('consumptions', 'customers', 'periods'));
    }

    /**
     * نمایش فرم ثبت مصرف جدید
     */
    public function create()
    {
        $consumption = new Consumption([
            'billing_structure_type' => Consumption::STRUCTURE_SEPARATE ?? 1, // 1: دو قبض مجزا, 2: قبض واحد
            'adjustment_type'        => 1,
            'apply_abuse_penalty'    => 1,
            'debt'                   => 0,
            'adjustment'             => 0,
            'transit_debt'           => 0,
            'transit_adjustment'     => 0,
        ]);

        return $this->renderFormView($consumption);
    }

    /**
     * نمایش فرم ویرایش
     */
    public function edit(Consumption $consumption)
    {
        $this->authorizeCustomerAccess((int) $consumption->customer_id);

        if ($consumption->is_locked) {
            return redirect()->route('consumptions.index')
                ->with('error', 'این رکورد به دلیل صدور صورتحساب نهایی قفل شده و امکان ویرایش ندارد.');
        }

        $consumption->load('purchases');

        return $this->renderFormView($consumption);
    }

    /**
     * آماده‌سازی متغیرها برای Blade
     */
    protected function renderFormView(Consumption $consumption)
    {
        $accessibleIds = $this->getAccessibleCustomerIds();

        $customersQuery = Customer::select('id', 'name', 'bill_identifier', 'contracted_demand', 'billing_structure_type')
            ->orderBy('name');

        if ($accessibleIds !== null) {
            $customersQuery->whereIn('id', $accessibleIds);
        }

        $customers     = $customersQuery->get();
        $activePeriods = Period::orderBy('year', 'desc')->orderBy('month', 'desc')->get();

        $energyBill  = null;
        $transitBill = null;
        $existingEnergyFinancials  = [];
        $existingTransitFinancials = [];

        if ($consumption->exists) {
            $structureType = (int) ($consumption->billing_structure_type ?? 1);

            if ($structureType === 2) {
                // در حالت قبض واحد، نوع قبض ذخیره‌شده unified یا energy است
                $energyBill = OfficialBill::where('consumption_id', $consumption->id)
                    ->whereIn('bill_type', ['unified', 'energy'])
                    ->with('items')
                    ->latest('id')
                    ->first();

                $existingEnergyFinancials = $energyBill ? $energyBill->items->pluck('amount', 'key_name')->toArray() : [];
                if ($energyBill && !isset($existingEnergyFinancials['total_payable'])) {
                    $existingEnergyFinancials['total_payable'] = $energyBill->total_amount;
                }
            } else {
                // در حالت دو قبض مجزا
                $energyBill = OfficialBill::where('consumption_id', $consumption->id)
                    ->where('bill_type', 'energy')
                    ->with('items')
                    ->latest('id')
                    ->first();

                $transitBill = OfficialBill::where('consumption_id', $consumption->id)
                    ->where('bill_type', 'transit')
                    ->with('items')
                    ->latest('id')
                    ->first();

                $existingEnergyFinancials  = $energyBill ? $energyBill->items->pluck('amount', 'key_name')->toArray() : [];
                $existingTransitFinancials = $transitBill ? $transitBill->items->pluck('amount', 'key_name')->toArray() : [];

                if ($energyBill && !isset($existingEnergyFinancials['total_payable'])) {
                    $existingEnergyFinancials['total_payable'] = $energyBill->total_amount;
                }
                if ($transitBill && !isset($existingTransitFinancials['transit_total_payable'])) {
                    $existingTransitFinancials['transit_total_payable'] = $transitBill->total_amount;
                }
            }
        }

        return view('consumptions.form', compact(
            'consumption',
            'customers',
            'activePeriods',
            'energyBill',
            'transitBill',
            'existingEnergyFinancials',
            'existingTransitFinancials'
        ));
    }

    /**
     * ذخیره اطلاعات مصرف جدید در دیتابیس
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_id'            => 'required|exists:customers,id',
            'period_id'              => 'required|exists:periods,id',
            'billing_structure_type' => 'required|in:1,2',
            'all_mid_use'            => 'required',
            'all_pik_use'            => 'required',
            'all_low_use'            => 'required',
        ], [
            'customer_id.required'            => 'انتخاب مشترک الزامی است.',
            'period_id.required'              => 'انتخاب دوره مصرف الزامی است.',
            'billing_structure_type.required' => 'تعیین ساختار صدور صورتحساب الزامی است.',
            'all_mid_use.required'            => 'درج مصرف میان‌بار الزامی است.',
            'all_pik_use.required'            => 'درج مصرف اوج‌بار الزامی است.',
            'all_low_use.required'            => 'درج مصرف کم‌بار الزامی است.',
        ]);

        $customerId = (int) $request->customer_id;
        $this->authorizeCustomerAccess($customerId);

        $extraItems = $this->validatedExtraItems($request);

        $clean = fn($val) => $this->cleanNumber($val);

        DB::beginTransaction();
        try {
            $periodId      = (int) $request->period_id;
            $structureType = (int) $request->billing_structure_type;

            $consumption = Consumption::withTrashed()
                ->where('customer_id', $customerId)
                ->where('period_id', $periodId)
                ->lockForUpdate()
                ->first();

            if ($consumption?->is_locked) {
                throw new \RuntimeException('این رکورد مصرف قفل شده است.');
            }

            $consumptionData = [
                'customer_id'            => $customerId,
                'period_id'              => $periodId,
                'user_id'                => auth()->id(),
                'billing_structure_type' => $structureType,
                'all_mid_use'            => $clean($request->all_mid_use),
                'all_pik_use'            => $clean($request->all_pik_use),
                'all_low_use'            => $clean($request->all_low_use),
                'all_friday_use'         => $clean($request->all_friday_use),
                'reactive_use'           => $clean($request->reactive_use),
                'contract_power'         => $clean($request->contract_power),
                'use_power'              => $clean($request->use_power),
                'debt'                   => $clean($request->debt),
                'adjustment'             => $clean($request->adjustment),
                'adjustment_type'        => $request->adjustment_type ?? 1,
                'transit_debt'           => $clean($request->transit_debt ?? 0),
                'transit_adjustment'     => $clean($request->transit_adjustment ?? 0),
                'apply_abuse_penalty'    => $request->boolean('apply_abuse_penalty', true),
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

            // ۱. جابجایی فایل‌های پیوست صورتحساب‌ها
            $this->syncExtraItems($consumption, $extraItems);
            $energyFilePath = $this->resolveAndStoreBillFile(
                $request->file('manual_energy_file'),
                $request->input('temp_energy_bill_file'),
                $customerId,
                $periodId,
                $structureType === 2 ? 'unified' : 'energy'
            );

            $transitFilePath = null;
            if ($structureType === 1) {
                $transitFilePath = $this->resolveAndStoreBillFile(
                    $request->file('manual_transit_file'),
                    $request->input('temp_transit_bill_file'),
                    $customerId,
                    $periodId,
                    'transit'
                );
            }

            $consumption->update([
                'energy_bill_file'  => $energyFilePath ?? $consumption->energy_bill_file,
                'transit_bill_file' => $transitFilePath ?? ($structureType === 2 ? null : $consumption->transit_bill_file),
            ]);

            // ۲. ثبت یا به‌روزرسانی داده‌های مالی
            $this->syncOfficialBillsData($request, $consumption, $structureType);

            // ۳. همگام‌سازی ردیف‌های قراردادهای خرید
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
     * بروزرسانی اطلاعات در دیتابیس
     */
    public function update(Request $request, Consumption $consumption)
    {
        $this->authorizeCustomerAccess((int) $consumption->customer_id);

        if ($consumption->is_locked) {
            return back()->with('error', 'این رکورد به دلیل صدور صورتحساب نهایی قفل شده و امکان ویرایش ندارد.');
        }

        $request->validate([
            'customer_id'            => 'required|exists:customers,id',
            'period_id'              => 'required|exists:periods,id',
            'billing_structure_type' => 'required|in:1,2',
            'all_mid_use'            => 'required',
            'all_pik_use'            => 'nullable',
            'all_low_use'            => 'required',
        ]);

        $customerId = (int) $request->customer_id;
        $this->authorizeCustomerAccess($customerId);

        $extraItems = $this->validatedExtraItems($request);

        $clean = fn($val) => $this->cleanNumber($val);

        DB::beginTransaction();
        try {
            $periodId      = (int) $request->period_id;
            $structureType = (int) $request->billing_structure_type;

            // ۱. به‌روزرسانی مقادیر مصرف فیزیکی
            $consumption->update([
                'customer_id'            => $customerId,
                'period_id'              => $periodId,
                'billing_structure_type' => $structureType,
                'all_mid_use'            => $clean($request->all_mid_use),
                'all_pik_use'            => $clean($request->all_pik_use),
                'all_low_use'            => $clean($request->all_low_use),
                'all_friday_use'         => $clean($request->all_friday_use),
                'reactive_use'           => $clean($request->reactive_use),
                'contract_power'         => $clean($request->contract_power),
                'use_power'              => $clean($request->use_power),
                'debt'                   => $clean($request->debt),
                'adjustment'             => $clean($request->adjustment),
                'adjustment_type'        => $request->has('adjustment_type') ? 1 : 0,
                'transit_debt'           => $clean($request->transit_debt ?? $consumption->transit_debt ?? 0),
                'transit_adjustment'     => $clean($request->transit_adjustment ?? 0),
                'apply_abuse_penalty'    => $request->boolean('apply_abuse_penalty'),
            ]);

            // ۲. جابجایی فایل‌های بارگذاری شده
            $energyFilePath = $this->resolveAndStoreBillFile(
                $request->file('manual_energy_file'),
                $request->input('temp_energy_bill_file'),
                $customerId,
                $periodId,
                $structureType === 2 ? 'unified' : 'energy'
            );

            $transitFilePath = null;
            if ($structureType === 1) {
                $transitFilePath = $this->resolveAndStoreBillFile(
                    $request->file('manual_transit_file'),
                    $request->input('temp_transit_bill_file'),
                    $customerId,
                    $periodId,
                    'transit'
                );
            }

            if ($energyFilePath) {
                $consumption->update(['energy_bill_file' => $energyFilePath]);
            }

            if ($structureType === 1 && $transitFilePath) {
                $consumption->update(['transit_bill_file' => $transitFilePath]);
            } elseif ($structureType === 2) {
                // اگر از دو قبضه به تک قبضه تغییر یافت، فایل ترانزیت قبلی نال می‌شود
                $consumption->update(['transit_bill_file' => null]);
            }

            // ۳. همگام‌سازی خریدها
            $this->syncPurchases($request, $consumption, $customerId, $periodId, $clean);

            // ۴. به‌روزرسانی داده‌های مالی
            $this->syncExtraItems($consumption, $extraItems);
            $this->syncOfficialBillsData($request, $consumption, $structureType);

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

    private function validatedExtraItems(Request $request): ?array
    {
        if (!$request->hasAny(['extra_items_present', 'extra_items'])) {
            return null;
        }
        $types = $request->integer('billing_structure_type') === 2 ? 'unified' : 'energy,transit';
        $data = $request->validate([
            'extra_items' => ['sometimes', 'array'],
            'extra_items.*' => ['array'],
            'extra_items.*.id' => ['nullable', 'integer', 'min:1', 'distinct'],
            'extra_items.*.bill_type' => ['required', 'in:'.$types],
            'extra_items.*.title' => ['required', 'string', 'max:255'],
            'extra_items.*.direction' => ['required', 'in:add,subtract'],
            'extra_items.*.amount' => ['required', 'string', 'max:32'],
            'extra_items.*.source_key' => ['nullable', 'in:adjustment,transit_adjustment'],
        ], [
            'extra_items.*.bill_type.*' => 'برای هر قلم، قبض مقصد را انتخاب کنید.',
            'extra_items.*.title.required' => 'عنوان قلم موردی را وارد کنید.',
        ]);
        $items = [];
        $sources = [];
        foreach ($data['extra_items'] ?? [] as $i => $row) {
            $digits = Verta::faToEnNumbers(Verta::arToEnNumbers($row['amount']));
            $digits = str_replace([',', '٬'], '', $digits);
            if (!preg_match('/^[0-9]{1,18}$/D', $digits) || (int) $digits === 0) {
                throw ValidationException::withMessages(["extra_items.$i.amount" => 'مبلغ قلم باید عدد صحیح و مثبت به ریال باشد.']);
            }
            $source = $row['source_key'] ?? null;
            if ($source !== null) {
                $key = $row['bill_type'].'.'.$source;
                if (isset($sources[$key]) || ($row['bill_type'] === 'energy' && $source !== 'adjustment')
                    || ($row['bill_type'] === 'transit' && $source !== 'transit_adjustment')) {
                    throw ValidationException::withMessages(["extra_items.$i.source_key" => 'ردیف رسمی تکراری است یا به قبض دیگری تعلق دارد.']);
                }
                $sources[$key] = true;
            }
            $items[] = [
                'id' => $row['id'] ?? null,
                'title' => $row['title'], 'bill_type' => $row['bill_type'], 'source_key' => $source,
                'amount' => ($row['direction'] === 'subtract' ? -1 : 1) * (int) $digits,
            ];
        }
        return $items;
    }

    private function syncExtraItems(Consumption $consumption, ?array $items): void
    {
        if ($items === null) {
            $types = (int) $consumption->billing_structure_type === 2 ? ['unified'] : ['energy', 'transit'];
            if ($consumption->extraItems()->whereNotIn('bill_type', $types)->exists()) {
                throw new \RuntimeException('برای تغییر ساختار قبض، مقصد اقلام موردی قبلی را مشخص کنید.');
            }
            return;
        }
        $existing = $consumption->extraItems()->lockForUpdate()->get()->keyBy('id');
        $keep = array_filter(array_column($items, 'id'));
        if (array_diff($keep, $existing->keys()->all())) {
            throw new \RuntimeException('ردیف موردی متعلق به این مصرف نیست یا قبلاً حذف شده است.');
        }
        $consumption->extraItems()->whereNotIn('id', $keep)->delete();
        // Release changed source links before assigning them to another row in this transaction.
        foreach ($items as $item) {
            $saved = $existing->get($item['id']);
            if ($saved && $saved->source_key !== null
                && ($saved->source_key !== $item['source_key'] || $saved->bill_type !== $item['bill_type'])) {
                $saved->update(['source_key' => null]);
            }
        }
        foreach ($items as $item) {
            $record = $existing->get($item['id']) ?? $consumption->extraItems()->make();
            unset($item['id']);
            $record->fill($item)->save();
        }
    }

    protected function syncOfficialBillsData(Request $request, Consumption $consumption, int $structureType): void
    {
        if ($structureType === 2) {
            // حالت قبض واحد تجمیعی: حذف کامل هر دو نوع قدیمی (energy و transit) به همراه آیتم‌هایشان
            $obsoleteBills = OfficialBill::where('consumption_id', $consumption->id)
                ->whereIn('bill_type', ['energy', 'transit'])
                ->get();

            foreach ($obsoleteBills as $oldBill) {
                $oldBill->items()->delete();
                $oldBill->delete();
            }

            // ثبت یا به‌روزرسانی قبض واحد تجمیعی
            if ($request->filled('official_energy_data')) {
                $unifiedData = is_array($request->official_energy_data)
                    ? $request->official_energy_data
                    : json_decode($request->official_energy_data, true);

                if (is_array($unifiedData)) {
                    $this->saveOfficialBill($consumption, 'unified', $unifiedData, $consumption->energy_bill_file);
                }
            }
        } else {
            // حالت اول (دو قبض مجزا): حذف کامل قبض واحد قدیمی (unified) به همراه آیتم‌هایش
            $obsoleteUnified = OfficialBill::where('consumption_id', $consumption->id)
                ->where('bill_type', 'unified')
                ->get();

            foreach ($obsoleteUnified as $oldBill) {
                $oldBill->items()->delete();
                $oldBill->delete();
            }

            // ثبت یا به‌روزرسانی قبض انرژی
            if ($request->filled('official_energy_data')) {
                $energyData = is_array($request->official_energy_data)
                    ? $request->official_energy_data
                    : json_decode($request->official_energy_data, true);

                if (is_array($energyData)) {
                    $this->saveOfficialBill($consumption, 'energy', $energyData, $consumption->energy_bill_file);
                }
            }

            // ثبت یا به‌روزرسانی قبض ترانزیت
            if ($request->filled('official_transit_data')) {
                $transitData = is_array($request->official_transit_data)
                    ? $request->official_transit_data
                    : json_decode($request->official_transit_data, true);

                if (is_array($transitData)) {
                    $this->saveOfficialBill($consumption, 'transit', $transitData, $consumption->transit_bill_file);
                }
            }
        }
    }

    /**
     * حذف فاکتور مصرفی (حذف نرم)
     */
    public function destroy(Consumption $consumption)
    {
        $this->authorizeCustomerAccess((int) $consumption->customer_id);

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
            // ادغام داده‌های تودرتو (در صورتی که خروجی خام AI مستقیماً پاس داده شده باشد)
            if (isset($data['official_financials']) && is_array($data['official_financials'])) {
                $data = array_merge($data, $data['official_financials']);
            }
            if (isset($data['transit_data']) && is_array($data['transit_data'])) {
                $data = array_merge($data, $data['transit_data']);
            }

            // نرمال‌سازی کلید هزینه ترانزیت در قبض واحد برای جلوگیری از هرگونه اختلاف نام‌گذاری
            if ($type === 'unified' && !isset($data['transit_cost'])) {
                $data['transit_cost'] = $data['transit_base_price'] ?? $data['transit_price'] ?? null;
            }

            $serial = !empty($data['bill_number'])
                ? (string) $data['bill_number']
                : strtoupper($type) . '-' . $consumption->id . '-' . time();

            $totalAmount = (float) match ($type) {
                'energy', 'unified' => $this->cleanNumber($data['total_payable'] ?? $data['current_total'] ?? 0),
                'transit'           => $this->cleanNumber($data['transit_total_payable'] ?? $data['transit_base_price'] ?? 0),
                default             => 0,
            };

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
                    'raw_ai_payload' => $data,
                ]
            );

            $officialBill->items()->delete();

            $itemsMap = match ($type) {
                'energy' => [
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
                ],
                'transit' => [
                    'transit_kwh'           => 'انرژی مشمول ترانزیت (kWh)',
                    'transit_rate'          => 'نرخ مصوب ترانزیت',
                    'transit_base_price'    => 'هزینه ترانزیت خالص',
                    'transit_tax'           => 'مالیات و عوارض ترانزیت (۱۰٪)',
                    'transit_debt'          => 'بدهی / بستانکاری قبلی ترانزیت',
                    'transit_adjustment'    => 'تعدیلات فاکتور ترانزیت',
                    'transit_total_payable' => 'مبلغ کل قابل پرداخت ترانزیت',
                ],
                'unified' => [
                    'energy_price'          => 'بهای انرژی تامین شده شبکه (نیابت)',
                    'difference_price'      => 'مابه‌التفاوت اجرای مقررات',
                    'renewable_price'       => 'ماده ۱۶ جهش تولید (تجدیدپذیر)',
                    'fuel_price'            => 'سوخت نیروگاهی (تبصره ۱۴)',
                    'transit_cost'          => 'هزینه ترانزیت درج‌شده در قبض',
                    'transit_rate'          => 'نرخ ترانزیت',
                    'abonman'               => 'آبونمان',
                    'abuse_power_price'     => 'تجاوز از قدرت (دیماند)',
                    'reactive_price'        => 'بهای توان راکتیو',
                    'unused_deduction'      => 'بستانکاری بازخرید عدم مصرف',
                    'tax'                   => 'مالیات بر ارزش افزوده تجمیعی (۱۰٪)',
                    'charge'                => 'عوارض برق تجمیعی (۱۰٪)',
                    'debt'                  => 'بدهی قبلی انرژی یا مانده تفکیک‌نشده',
                    'transit_debt'          => 'بدهی / بستانکاری قبلی ترانزیت',
                    'adjustment'            => 'تعدیلات صورتحساب انرژی',
                    'transit_adjustment'    => 'تعدیلات ترانزیت در قبض واحد',
                    'current_total'         => 'صورتحساب دوره جاری',
                    'total_payable'         => 'مبلغ نهایی قابل پرداخت قبض واحد',
                ],
            };

            $description = match ($type) {
                'energy'  => 'اقلام صورتحساب رسمی انرژی',
                'transit' => 'اقلام فاکتور رسمی ترانزیت',
                'unified' => 'اقلام صورتحساب واحد تجمیعی',
            };

            foreach ($itemsMap as $key => $title) {
                if (array_key_exists($key, $data) && $data[$key] !== '' && $data[$key] !== null) {
                    $officialBill->items()->create([
                        'key_name'    => $key,
                        'title'       => $title,
                        'amount'      => $this->cleanNumber($data[$key]),
                        'description' => $description,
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
                    $docDir       = "purchases_docs/{$customerId}/period_{$periodId}";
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
            $ext       = pathinfo($tempPath, PATHINFO_EXTENSION) ?: 'png';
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
        $fa  = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $en  = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $val = str_replace($fa, $en, $val);

        return is_numeric($val) ? (float) $val : 0.0;
    }

    /**
     * استخراج هوشمند اطلاعات صورتحساب
     */
    public function extractBill(Request $request, BillExtractorManager $manager)
    {
        $request->validate([
            'bill_file'      => 'required|file|mimes:pdf,jpg,jpeg,png|max:15360',
            'rendered_image' => 'nullable|file|mimes:png,jpg,jpeg|max:15360',
            'bill_type'      => 'nullable|in:energy,transit,unified',
            'provider'       => 'nullable|in:gemini,openai,openrouter',
        ]);

        $billType  = $request->input('bill_type', 'energy');
        $driver    = $request->input('provider');
        $extractor = $driver ? $manager->driver($driver) : $manager->driver();
        $traceId   = (string) Str::uuid();
        $fileHash  = hash_file('sha256', $request->file('bill_file')->getRealPath());

        Log::info('Bill extraction started', [
            'trace_id'    => $traceId,
            'file_sha256' => $fileHash,
            'bill_type'   => $billType,
            'provider'    => $driver ?: 'default',
        ]);

        $fileForAi = $request->hasFile('rendered_image')
            ? $request->file('rendered_image')
            : $request->file('bill_file');

        $result = $extractor->extract($fileForAi, $billType);

        if (!$result['success']) {
            Log::warning('Bill extraction failed', [
                'trace_id'    => $traceId,
                'file_sha256' => $fileHash,
                'bill_type'   => $billType,
                'message'     => $result['message'] ?? 'Extraction failed',
            ]);

            return response()->json([
                'success'  => false,
                'message'  => $result['message'] ?? 'خطا در پردازش صورتحساب',
                'trace_id' => $traceId,
            ], 422);
        }

        Log::info('Bill extraction completed', [
            'trace_id'      => $traceId,
            'file_sha256'   => $fileHash,
            'bill_type'     => $billType,
            'model'         => $result['model_used'] ?? 'configured-default',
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

        $customerId = (int) $request->customer_id;
        $this->authorizeCustomerAccess($customerId);

        $data = $rateService->getRatesForCustomerAndPeriod(
            $customerId,
            (int) $request->period_id
        );

        return response()->json([
            'success' => true,
            'hours'   => $data['hours'] ?? [],
            'flags'   => $data['flags'] ?? [],
            'rates'   => $data['rates'] ?? [],
        ]);
    }

    /**
     * بررسی لحظه‌ای تکراری بودن رکورد مصرف
     */
    public function checkDuplicate(Request $request)
    {
        $customerId = $request->customer_id;
        $periodId   = $request->period_id;
        $currentId  = $request->current_id;

        if (!$customerId || !$periodId) {
            return response()->json(['exists' => false]);
        }

        $this->authorizeCustomerAccess((int) $customerId);

        $query = Consumption::where('customer_id', $customerId)
            ->where('period_id', $periodId);

        if (!empty($currentId)) {
            $query->where('id', '!=', $currentId);
        }

        $existing = $query->first();

        if ($existing) {
            return response()->json([
                'exists'   => true,
                'edit_url' => route('consumptions.edit', $existing->id),
            ]);
        }

        return response()->json(['exists' => false]);
    }

    /**
     * واکشی شناسه مشترکین مجاز برای کاربر جاری (null به معنای دسترسی کامل)
     */
    protected function getAccessibleCustomerIds(): ?array
    {
        $user = auth()->user();

        if (!$user || !method_exists($user, 'accessibleCustomerIds')) {
            return null;
        }

        return $user->accessibleCustomerIds();
    }

    /**
     * بررسی مجوز دسترسی کاربر به یک مشترک مشخص
     */
    protected function authorizeCustomerAccess(int $customerId): void
    {
        $accessibleIds = $this->getAccessibleCustomerIds();

        if ($accessibleIds !== null && !in_array($customerId, $accessibleIds, true)) {
            abort(403, 'شما مجوز دسترسی به اطلاعات این مشترک را ندارید.');
        }
    }
}
