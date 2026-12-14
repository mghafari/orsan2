<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\AdjustmentCalculation;
use App\Models\AdjustmentRule;
use App\Models\BillingLedgerEntry;
use App\Models\BillingPayment;
use App\Models\Customer;
use App\Services\Finance\AdjustmentEngineService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class FinanceAdjustmentController extends Controller
{
    public function __construct(
        private readonly AdjustmentEngineService $engine
    ) {}

    /**
     * صفحه اصلی داشبورد مدیریت پرداخت‌ها، دفتر کل و محاسبه تعدیل
     */
    public function index(Request $request): View
    {
        $customers = Customer::orderBy('name')->get();

        $selectedCustomer = $request->filled('customer_id')
            ? Customer::findOrFail($request->integer('customer_id'))
            : $customers->first();

        $accountType = in_array($request->get('account_type'), ['energy', 'transit'], true)
            ? $request->get('account_type')
            : 'energy';

        $activeRule        = null;
        $periodRules       = collect();
        $ledgerEntries     = collect();
        $payments          = collect();
        $calculations      = collect();
        $latestCalculation = null;
        $explanationsById  = [];
        $latestExplanation = null;
        $kpi               = [
            'remaining_eligible'     => '0',
            'remaining_non_eligible' => '0',
            'total_open_debt'        => '0',
            'next_bill_projected'    => '0',
        ];

        if ($selectedCustomer) {
            $periodRules = AdjustmentRule::where(function ($q) use ($selectedCustomer) {
                $q->where('customer_id', $selectedCustomer->id)
                    ->orWhereNull('customer_id');
            })
                ->orderByDesc('period_code')
                ->orderByRaw('customer_id IS NULL ASC')
                ->get();

            $activeRule = $periodRules->first();

            $ledgerEntries = BillingLedgerEntry::where('customer_id', $selectedCustomer->id)
                ->where('account_type', $accountType)
                ->orderByDesc('period_start_date')
                ->orderByDesc('id')
                ->get();

            $payments = BillingPayment::with(['allocations.ledgerEntry'])
                ->where('customer_id', $selectedCustomer->id)
                ->whereIn('account_type', [$accountType, 'combined'])
                ->orderByDesc('effective_date')
                ->orderByDesc('id')
                ->get();

            $calculations = AdjustmentCalculation::where('customer_id', $selectedCustomer->id)
                ->where('account_type', $accountType)
                ->orderByDesc('period_start_date')
                ->get();

            foreach ($calculations as $calc) {
                $explanationsById[$calc->id] = $this->engine->explainCalculation($calc);
            }

            $latestCalculation = $calculations->first();
            $latestExplanation = $latestCalculation
                ? ($explanationsById[$latestCalculation->id] ?? null)
                : null;

            $activeEntries  = $ledgerEntries->whereIn('status', ['open', 'partially_paid', 'credit']);
            $remEligible    = '0.0000';
            $remNonEligible = '0.0000';

            foreach ($activeEntries as $entry) {
                $remEligible    = bcadd($remEligible, (string) $entry->remaining_eligible_amount, 4);
                $remNonEligible = bcadd($remNonEligible, (string) $entry->remaining_non_eligible_amount, 4);
            }

            $kpi = [
                'remaining_eligible'     => $remEligible,
                'remaining_non_eligible' => $remNonEligible,
                'total_open_debt'        => bcadd($remEligible, $remNonEligible, 4),
                'next_bill_projected'    => $latestCalculation?->next_bill_total_carried_forward
                    ?? bcadd($remEligible, $remNonEligible, 0),
            ];
        }

        return view('finance.adjustments.index', compact(
            'customers',
            'selectedCustomer',
            'accountType',
            'activeRule',
            'periodRules',
            'ledgerEntries',
            'payments',
            'calculations',
            'latestCalculation',
            'explanationsById',
            'latestExplanation',
            'kpi'
        ));
    }

    /**
     * نسخه چاپی گزارش تعدیل بهای برق، دفتر کل و سوابق پرداخت‌ها (A4)
     */
    public function print(Request $request): View
    {
        $customers = Customer::orderBy('name')->get();

        $selectedCustomer = $request->filled('customer_id')
            ? Customer::findOrFail($request->integer('customer_id'))
            : $customers->firstOrFail();

        $accountType = in_array($request->get('account_type'), ['energy', 'transit'], true)
            ? $request->get('account_type')
            : 'energy';

        $ledgerEntries = BillingLedgerEntry::where('customer_id', $selectedCustomer->id)
            ->where('account_type', $accountType)
            ->orderBy('period_start_date')
            ->orderBy('id')
            ->get();

        $payments = BillingPayment::with(['allocations.ledgerEntry'])
            ->where('customer_id', $selectedCustomer->id)
            ->whereIn('account_type', [$accountType, 'combined'])
            ->orderBy('effective_date')
            ->orderBy('id')
            ->get();

        $calculations = AdjustmentCalculation::where('customer_id', $selectedCustomer->id)
            ->where('account_type', $accountType)
            ->orderByDesc('period_start_date')
            ->get();

        $explanationsById = [];
        foreach ($calculations as $calc) {
            $explanationsById[$calc->id] = $this->engine->explainCalculation($calc);
        }

        $targetCalculation = $request->filled('period_code')
            ? ($calculations->firstWhere('period_code', trim($request->get('period_code'))) ?? $calculations->first())
            : $calculations->first();

        $targetExplanation = $targetCalculation
            ? ($explanationsById[$targetCalculation->id] ?? null)
            : null;

        $activeEntries  = $ledgerEntries->whereIn('status', ['open', 'partially_paid', 'credit']);
        $remEligible    = '0.0000';
        $remNonEligible = '0.0000';

        foreach ($activeEntries as $entry) {
            $remEligible    = bcadd($remEligible, (string) $entry->remaining_eligible_amount, 4);
            $remNonEligible = bcadd($remNonEligible, (string) $entry->remaining_non_eligible_amount, 4);
        }

        $kpi = [
            'remaining_eligible'     => $remEligible,
            'remaining_non_eligible' => $remNonEligible,
            'total_open_debt'        => bcadd($remEligible, $remNonEligible, 4),
            'next_bill_projected'    => $targetCalculation?->next_bill_total_carried_forward
                ?? bcadd($remEligible, $remNonEligible, 0),
        ];

        return view('finance.adjustments.print', compact(
            'selectedCustomer',
            'accountType',
            'ledgerEntries',
            'payments',
            'calculations',
            'targetCalculation',
            'explanationsById',
            'targetExplanation',
            'kpi'
        ));
    }

    /**
     * ثبت ضریب و قانون تعدیل به تفکیک هر دوره
     */
    public function storeRule(Request $request, Customer $customer): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'scope'                     => ['required', 'in:customer_period,global_period'],
            'period_id'                 => ['nullable', 'integer'],
            'period_code'               => ['required', 'string', 'max:30'],
            'regime_type'               => ['required', 'in:clause_9,budget_penalty'],
            'divisor'                   => ['required', 'integer', 'min:1'],
            'is_taxable'                => ['required', 'boolean'],
            'grace_months'              => ['nullable', 'integer', 'min:0', 'max:12'],
            'end_of_period_cutoff_days' => ['nullable', 'integer', 'min:0', 'max:10'],
        ]);

        $targetCustomerId = $validated['scope'] === 'global_period' ? null : $customer->id;
        $periodCode       = trim($validated['period_code']);

        $rule = AdjustmentRule::updateOrCreate(
            [
                'customer_id' => $targetCustomerId,
                'period_code' => $periodCode,
            ],
            [
                'period_id'                 => $validated['period_id'] ?? null,
                'regime_type'               => $validated['regime_type'],
                'divisor'                   => $validated['divisor'],
                'is_taxable'                => $validated['is_taxable'],
                'grace_months'              => $validated['grace_months'] ?? 0,
                'end_of_period_cutoff_days' => $validated['end_of_period_cutoff_days'] ?? 1,
            ]
        );

        $this->recalculateCalculationsForRule($rule);

        return $this->respond($request, "ضریب تعدیل دوره {$rule->period_code} با موفقیت ذخیره شد.", ['rule' => $rule]);
    }

    /**
     * ویرایش قانون و ضریب یک دوره و بازمحاسبه خودکار محاسبات مرتبط
     */
    public function updateRule(Request $request, AdjustmentRule $rule): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'customer_id'               => ['nullable', 'integer', 'exists:customers,id'],
            'scope'                     => ['required', 'in:customer_period,global_period'],
            'period_code'               => ['required', 'string', 'max:30'],
            'regime_type'               => ['required', 'in:clause_9,budget_penalty'],
            'divisor'                   => ['required', 'integer', 'min:1'],
            'is_taxable'                => ['required', 'boolean'],
            'grace_months'              => ['nullable', 'integer', 'min:0', 'max:12'],
            'end_of_period_cutoff_days' => ['nullable', 'integer', 'min:0', 'max:10'],
        ]);

        $periodCode = trim($validated['period_code']);
        $targetCustomerId = $validated['scope'] === 'global_period'
            ? null
            : ($rule->customer_id ?? ($validated['customer_id'] ?? null));

        $duplicateExists = AdjustmentRule::where('id', '!=', $rule->id)
            ->where('period_code', $periodCode)
            ->when($targetCustomerId === null, fn($q) => $q->whereNull('customer_id'), fn($q) => $q->where('customer_id', $targetCustomerId))
            ->exists();

        if ($duplicateExists) {
            $msg = "برای دوره {$periodCode} در این سطح اعمال، قبلاً ضریب دیگری ثبت شده است.";
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $oldPeriodCode = $rule->period_code;

        $rule->update([
            'customer_id'               => $targetCustomerId,
            'period_code'               => $periodCode,
            'regime_type'               => $validated['regime_type'],
            'divisor'                   => $validated['divisor'],
            'is_taxable'                => $validated['is_taxable'],
            'grace_months'              => $validated['grace_months'] ?? 0,
            'end_of_period_cutoff_days' => $validated['end_of_period_cutoff_days'] ?? 1,
        ]);

        $this->recalculateCalculationsForRule($rule, $oldPeriodCode);

        return $this->respond($request, "قانون و ضریب تعدیل دوره {$rule->period_code} ویرایش شد.", ['rule' => $rule]);
    }

    /**
     * حذف قانون / ضریب یک دوره
     */
    public function destroyRule(Request $request, AdjustmentRule $rule): JsonResponse|RedirectResponse
    {
        $periodCode = $rule->period_code;
        $rule->delete();

        return $this->respond($request, "ضریب تعدیل دوره {$periodCode} حذف شد.");
    }

    /**
     * ثبت بدهی صورتحساب جدید یا مانده افتتاحیه در دفتر کل انرژی یا ترانزیت
     */
    public function storeLedgerEntry(Request $request, Customer $customer): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'account_type'          => ['required', 'in:energy,transit'],
            'official_bill_id'      => ['nullable', 'integer'],
            'period_code'           => ['required', 'string', 'max:30'],
            'period_start_date'     => ['required', 'string'],
            'period_end_date'       => ['required', 'string'],
            'issue_date'            => ['required', 'string'],
            'due_date'              => ['required', 'string'],
            'eligible_from_date'    => ['nullable', 'string'],
            'period_power_cost'     => ['nullable', 'numeric', 'min:0'],
            'article_3_principal'   => ['nullable', 'numeric', 'min:0'],
            'current_invoice_total' => ['nullable', 'numeric', 'min:0'],
            'article_3_tax_duties'  => ['nullable', 'numeric', 'min:0'],
            'eligible_amount'       => ['nullable', 'numeric', 'min:0'],
            'non_eligible_amount'   => ['nullable', 'numeric', 'min:0'],
        ]);

        $payload = array_merge($validated, [
            'customer_id'        => $customer->id,
            'period_code'        => trim($validated['period_code']),
            'period_start_date'  => $this->normalizeDate($validated['period_start_date']),
            'period_end_date'    => $this->normalizeDate($validated['period_end_date']),
            'issue_date'         => $this->normalizeDate($validated['issue_date']),
            'due_date'           => $this->normalizeDate($validated['due_date']),
            'eligible_from_date' => $this->normalizeDate($validated['eligible_from_date'] ?? null),
        ]);

        $entry = $this->engine->registerInvoiceFromBillComponents($payload);

        $this->recalculateSavedCalculations($customer->id, $entry->account_type);

        return $this->respond($request, 'بدهی صورتحساب در دفتر کل ثبت شد.', ['entry' => $entry]);
    }

    /**
     * ویرایش یک ردیف دفتر کل (صورتحساب، مانده افتتاحیه یا اصلاحیه بستانکار)
     */
    public function updateLedgerEntry(Request $request, BillingLedgerEntry $entry): JsonResponse|RedirectResponse
    {
        if ($entry->entry_type === 'credit_adjustment') {
            $validated = $request->validate([
                'period_code'                => ['required', 'string', 'max:30'],
                'effective_date'             => ['required', 'string'],
                'credit_eligible_amount'     => ['nullable', 'numeric', 'min:0'],
                'credit_non_eligible_amount' => ['nullable', 'numeric', 'min:0'],
                'description'                => ['nullable', 'string', 'max:1000'],
            ]);

            $elig    = (float) ($validated['credit_eligible_amount'] ?? 0);
            $nonElig = (float) ($validated['credit_non_eligible_amount'] ?? 0);

            if ($elig <= 0 && $nonElig <= 0) {
                if ($request->expectsJson()) {
                    return response()->json(['status' => false, 'message' => 'حداقل یکی از مبالغ بستانکاری باید بزرگ‌تر از صفر باشد.'], 422);
                }
                return back()->with('error', 'حداقل یکی از مبالغ بستانکاری مشمول یا غیرمشمول باید بزرگ‌تر از صفر باشد.');
            }

            $updated = $this->engine->updateLedgerEntry($entry, [
                'period_code'                => trim($validated['period_code']),
                'effective_date'             => $this->normalizeDate($validated['effective_date']),
                'credit_eligible_amount'     => $elig,
                'credit_non_eligible_amount' => $nonElig,
                'description'                => $validated['description'] ?? null,
            ]);

            return $this->respond($request, 'اصلاحیه بستانکار ویرایش شد و تراز دفتر کل بازمحاسبه گردید.', ['entry' => $updated]);
        }

        $validated = $request->validate([
            'entry_type'          => ['nullable', 'in:invoice,opening_balance'],
            'period_code'         => ['required', 'string', 'max:30'],
            'period_start_date'   => ['required', 'string'],
            'period_end_date'     => ['required', 'string'],
            'issue_date'          => ['required', 'string'],
            'due_date'            => ['required', 'string'],
            'eligible_from_date'  => ['nullable', 'string'],
            'eligible_amount'     => ['required', 'numeric', 'min:0'],
            'non_eligible_amount' => ['required', 'numeric', 'min:0'],
            'description'         => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->engine->updateLedgerEntry($entry, [
            'entry_type'          => $validated['entry_type'] ?? $entry->entry_type,
            'period_code'         => trim($validated['period_code']),
            'period_start_date'   => $this->normalizeDate($validated['period_start_date']),
            'period_end_date'     => $this->normalizeDate($validated['period_end_date']),
            'issue_date'          => $this->normalizeDate($validated['issue_date']),
            'due_date'            => $this->normalizeDate($validated['due_date']),
            'eligible_from_date'  => $this->normalizeDate($validated['eligible_from_date'] ?? null),
            'eligible_amount'     => $validated['eligible_amount'],
            'non_eligible_amount' => $validated['non_eligible_amount'],
            'description'         => $validated['description'] ?? null,
        ]);

        return $this->respond($request, 'ردیف دفتر کل ویرایش شد و مانده بدهی‌ها و تعدیل‌ها بازمحاسبه گردید.', ['entry' => $updated]);
    }

    /**
     * ثبت اصلاحیه بستانکار / کسر بدهی ادوار قبل
     */
    public function storeCreditAdjustment(Request $request, Customer $customer): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'account_type'               => ['required', 'in:energy,transit'],
            'period_code'                => ['required', 'string', 'max:30'],
            'effective_date'             => ['required', 'string'],
            'credit_eligible_amount'     => ['nullable', 'numeric', 'min:0'],
            'credit_non_eligible_amount' => ['nullable', 'numeric', 'min:0'],
            'description'                => ['nullable', 'string', 'max:1000'],
        ]);

        $elig    = (float) ($validated['credit_eligible_amount'] ?? 0);
        $nonElig = (float) ($validated['credit_non_eligible_amount'] ?? 0);

        if ($elig <= 0 && $nonElig <= 0) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => 'حداقل یکی از مبالغ بستانکاری باید بزرگ‌تر از صفر باشد.'], 422);
            }
            return back()->withInput()->with('error', 'حداقل یکی از مبالغ بستانکاری مشمول یا غیرمشمول باید بزرگ‌تر از صفر باشد.');
        }

        $entry = $this->engine->registerCreditAdjustment([
            'customer_id'                => $customer->id,
            'account_type'               => $validated['account_type'],
            'period_code'                => trim($validated['period_code']),
            'effective_date'             => $this->normalizeDate($validated['effective_date']),
            'credit_eligible_amount'     => $elig,
            'credit_non_eligible_amount' => $nonElig,
            'description'                => $validated['description'] ?? null,
        ]);

        $this->recalculateSavedCalculations($customer->id, $validated['account_type']);

        return $this->respond($request, 'اصلاحیه بستانکار ثبت و در تراز دفتر کل لحاظ شد.', ['entry' => $entry]);
    }

    /**
     * حذف یک ردیف از دفتر کل و بازمحاسبه زنجیره
     */
    public function destroyLedgerEntry(Request $request, BillingLedgerEntry $entry): JsonResponse|RedirectResponse
    {
        $customerId  = $entry->customer_id;
        $accountType = $entry->account_type;

        DB::transaction(function () use ($entry, $customerId, $accountType) {
            $entry->delete();
            $this->engine->recalculateCustomerLedger($customerId, $accountType);
            $this->recalculateSavedCalculations($customerId, $accountType);
        });

        return $this->respond($request, 'ردیف دفتر کل حذف شد و تراز بدهی‌ها بازمحاسبه گردید.');
    }

    /**
     * ثبت پرداخت جدید و اجرای تخصیص روی بدهی‌های باز
     */
    public function storePayment(Request $request, Customer $customer): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'account_type'    => ['required', 'in:energy,transit,combined'],
            'payment_method'  => ['required', 'in:cash_bank,commodity_offset,tax_office_collection'],
            'allocation_mode' => ['nullable', 'in:pro_rata,direct_eligible'],
            'payment_date'    => ['required', 'string'],
            'effective_date'  => ['nullable', 'string'],
            'amount'          => ['required', 'numeric', 'gt:0'],
            'tracking_code'   => ['nullable', 'string', 'max:100'],
            'description'     => ['nullable', 'string', 'max:1000'],
        ]);

        $paymentDate   = $this->normalizeDate($validated['payment_date']);
        $effectiveDate = $this->normalizeDate($validated['effective_date'] ?? null) ?? $paymentDate;

        $latestEffective = BillingPayment::where('customer_id', $customer->id)
            ->whereIn('account_type', $validated['account_type'] === 'combined'
                ? ['energy', 'transit', 'combined']
                : [$validated['account_type'], 'combined'])
            ->max('effective_date');

        $payment = $this->engine->registerPayment([
            'customer_id'     => $customer->id,
            'account_type'    => $validated['account_type'],
            'payment_method'  => $validated['payment_method'],
            'allocation_mode' => $validated['allocation_mode'] ?? 'pro_rata',
            'payment_date'    => $paymentDate,
            'effective_date'  => $effectiveDate,
            'amount'          => $validated['amount'],
            'tracking_code'   => $validated['tracking_code'] ?? null,
            'description'     => $validated['description'] ?? null,
        ]);

        if ($latestEffective && $effectiveDate < $latestEffective) {
            $accountsToRecalc = $validated['account_type'] === 'combined'
                ? ['energy', 'transit']
                : [$validated['account_type']];

            foreach ($accountsToRecalc as $acc) {
                $this->engine->recalculateCustomerLedger($customer->id, $acc);
                $this->recalculateSavedCalculations($customer->id, $acc);
            }
        }

        $payment->load('allocations.ledgerEntry');

        return $this->respond($request, 'پرداخت ثبت و روی بدهی‌های دفتر کل اعمال شد.', ['payment' => $payment]);
    }

    /**
     * ویرایش اطلاعات یک پرداخت و بازمحاسبه خودکار دفتر کل و تعدیل‌های ثبت‌شده
     */
    public function updatePayment(Request $request, BillingPayment $payment): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'account_type'    => ['required', 'in:energy,transit,combined'],
            'payment_method'  => ['required', 'in:cash_bank,commodity_offset,tax_office_collection'],
            'allocation_mode' => ['nullable', 'in:pro_rata,direct_eligible'],
            'payment_date'    => ['required', 'string'],
            'effective_date'  => ['nullable', 'string'],
            'amount'          => ['required', 'numeric', 'gt:0'],
            'tracking_code'   => ['nullable', 'string', 'max:100'],
            'description'     => ['nullable', 'string', 'max:1000'],
        ]);

        $paymentDate   = $this->normalizeDate($validated['payment_date']);
        $effectiveDate = $this->normalizeDate($validated['effective_date'] ?? null) ?? $paymentDate;

        $updatedPayment = $this->engine->updatePayment($payment, [
            'account_type'    => $validated['account_type'],
            'payment_method'  => $validated['payment_method'],
            'allocation_mode' => $validated['allocation_mode'] ?? $payment->allocation_mode ?? 'pro_rata',
            'payment_date'    => $paymentDate,
            'effective_date'  => $effectiveDate,
            'amount'          => $validated['amount'],
            'tracking_code'   => $validated['tracking_code'] ?? null,
            'description'     => $validated['description'] ?? null,
        ]);

        return $this->respond(
            $request,
            'اطلاعات پرداخت ویرایش شد و مانده بدهی‌ها و تعدیل‌های مرتبط بازمحاسبه گردید.',
            ['payment' => $updatedPayment]
        );
    }

    /**
     * محاسبه تعدیل دوره با ضریب همان دوره، مغایرت‌گیری با قبض و خروجی بدهی صورتحساب بعدی
     */
    public function calculateAdjustment(Request $request, Customer $customer): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'account_type'             => ['required', 'in:energy,transit'],
            'period_code'              => ['required', 'string', 'max:30'],
            'period_start_date'        => ['required', 'string'],
            'period_end_date'          => ['required', 'string'],
            'divisor'                  => ['required', 'integer', 'min:1'],
            'official_bill_adjustment' => ['nullable', 'numeric', 'min:0'],
        ]);

        $periodCode = trim($validated['period_code']);
        $divisor    = (int) $validated['divisor'];

        AdjustmentRule::updateOrCreate(
            [
                'customer_id' => $customer->id,
                'period_code' => $periodCode,
            ],
            [
                'divisor' => $divisor,
            ]
        );

        try {
            $calculation = $this->engine->calculatePeriodAndNextDebt(
                customerId: $customer->id,
                accountType: $validated['account_type'],
                periodCode: $periodCode,
                periodStart: $this->normalizeDate($validated['period_start_date']),
                periodEnd: $this->normalizeDate($validated['period_end_date']),
                officialAdjustment: isset($validated['official_bill_adjustment'])
                    ? (float) $validated['official_bill_adjustment']
                    : null,
                customDivisor: $divisor
            );

            $explanation = $this->engine->explainCalculation($calculation);

            return $this->respond(
                $request,
                "محاسبه تعدیل دوره {$periodCode} (با ضریب {$divisor}) انجام شد.",
                [
                    'calculation' => $calculation,
                    'explanation' => $explanation,
                ]
            );
        } catch (Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * بازمحاسبه کامل دفتر کل، تخصیص پرداخت‌ها و تعدیل تمام ادوار ذخیره‌شده مشترک
     */
    public function recalculateAll(Request $request, Customer $customer): JsonResponse|RedirectResponse
    {
        foreach (['energy', 'transit'] as $acc) {
            $this->engine->recalculateCustomerLedger($customer->id, $acc);
            $this->recalculateSavedCalculations($customer->id, $acc);
        }

        return $this->respond($request, 'کل دفتر کل، تخصیص پرداخت‌ها و محاسبات تعدیل تمام ادوار بازمحاسبه شد.');
    }

    /**
     * حذف یک پرداخت و بازمحاسبه خودکار دفتر کل و تعدیل‌های ثبت‌شده
     */
    public function destroyPayment(Request $request, BillingPayment $payment): JsonResponse|RedirectResponse
    {
        $customerId  = $payment->customer_id;
        $accountType = $payment->account_type;

        DB::transaction(function () use ($payment, $customerId, $accountType) {
            $payment->delete();

            $accounts = $accountType === 'combined' ? ['energy', 'transit'] : [$accountType];
            foreach ($accounts as $acc) {
                $this->engine->recalculateCustomerLedger($customerId, $acc);
                $this->recalculateSavedCalculations($customerId, $acc);
            }
        });

        return $this->respond($request, 'پرداخت حذف شد و مانده بدهی‌های دفتر کل و تعدیل‌ها بازمحاسبه گردید.');
    }

    /**
     * همگام‌سازی مجدد محاسبات تعدیل پس از ویرایش قانون یا ضریب یک دوره
     */
    private function recalculateCalculationsForRule(AdjustmentRule $rule, ?string $oldPeriodCode = null): void
    {
        $codes = array_values(array_unique(array_filter([$rule->period_code, $oldPeriodCode])));

        $query = AdjustmentCalculation::whereIn('period_code', $codes);
        if ($rule->customer_id) {
            $query->where('customer_id', $rule->customer_id);
        }

        foreach ($query->get() as $calc) {
            $this->engine->calculatePeriodAndNextDebt(
                customerId: $calc->customer_id,
                accountType: $calc->account_type,
                periodCode: $calc->period_code,
                periodStart: $calc->period_start_date->toDateString(),
                periodEnd: $calc->period_end_date->toDateString(),
                officialAdjustment: $calc->official_bill_adjustment !== null
                    ? (float) $calc->official_bill_adjustment
                    : null,
                customDivisor: (int) $rule->divisor
            );
        }
    }

    /**
     * همگام‌سازی مجدد محاسبات تعدیلی که قبلاً برای یک مشترک و سرفصل ذخیره شده‌اند
     */
    private function recalculateSavedCalculations(int $customerId, string $accountType): void
    {
        $existingCalculations = AdjustmentCalculation::where('customer_id', $customerId)
            ->where('account_type', $accountType)
            ->orderBy('period_start_date')
            ->get();

        foreach ($existingCalculations as $calc) {
            $this->engine->calculatePeriodAndNextDebt(
                customerId: $customerId,
                accountType: $accountType,
                periodCode: $calc->period_code,
                periodStart: $calc->period_start_date->toDateString(),
                periodEnd: $calc->period_end_date->toDateString(),
                officialAdjustment: $calc->official_bill_adjustment !== null
                    ? (float) $calc->official_bill_adjustment
                    : null,
                customDivisor: (int) $calc->divisor_used
            );
        }
    }

    /**
     * تبدیل تاریخ شمسی (با ارقام فارسی، عربی یا انگلیسی) یا میلادی به فرمت استاندارد Y-m-d
     */
    private function normalizeDate(?string $date): ?string
    {
        if (!$date) {
            return null;
        }

        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $normalized = str_replace($arabic, $english, str_replace($persian, $english, trim($date)));
        $clean      = str_replace('/', '-', $normalized);
        $year       = (int) explode('-', $clean)[0];

        if ($year > 1300 && $year < 1500) {
            if (class_exists(\Morilog\Jalali\Jalalian::class)) {
                return \Morilog\Jalali\Jalalian::fromFormat('Y-m-d', $clean)->toCarbon()->toDateString();
            }
            if (class_exists(\Hekmatinasser\Verta\Verta::class)) {
                return \Hekmatinasser\Verta\Verta::parseFormat('Y-m-d', $clean)->datetime()->format('Y-m-d');
            }
        }

        return Carbon::parse($clean)->toDateString();
    }

    private function respond(Request $request, string $message, array $data = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(array_merge(['status' => true, 'message' => $message], $data));
        }

        return back()->with('success', $message);
    }
}
