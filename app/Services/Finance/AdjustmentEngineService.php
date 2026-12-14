<?php

namespace App\Services\Finance;

use App\Models\AdjustmentCalculation;
use App\Models\BillingLedgerEntry;
use App\Models\BillingPayment;
use App\Models\BillingPaymentAllocation;
use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdjustmentEngineService
{
    /**
     * ثبت بدهی صورتحساب یا مانده افتتاحیه در دفتر کل
     */
    public function registerInvoiceFromBillComponents(array $data): BillingLedgerEntry
    {
        $periodPowerCost     = (string) ($data['period_power_cost'] ?? 0);
        $article3Principal   = (string) ($data['article_3_principal'] ?? 0);
        $eligibleAmount      = bcadd($periodPowerCost, $article3Principal, 4);

        $currentInvoiceTotal = (string) ($data['current_invoice_total'] ?? $eligibleAmount);
        $article3TaxDuties   = (string) ($data['article_3_tax_duties'] ?? 0);
        $nonEligibleBase     = bcsub($currentInvoiceTotal, $periodPowerCost, 4);
        $nonEligibleAmount   = bcadd($nonEligibleBase, $article3TaxDuties, 4);

        if (isset($data['eligible_amount'])) {
            $eligibleAmount = (string) $data['eligible_amount'];
        }
        if (isset($data['non_eligible_amount'])) {
            $nonEligibleAmount = (string) $data['non_eligible_amount'];
        }

        $dueDate = Carbon::parse($data['due_date']);
        $eligibleFrom = isset($data['eligible_from_date'])
            ? Carbon::parse($data['eligible_from_date'])
            : $dueDate->copy()->addDay();

        $entryType = $data['entry_type']
            ?? (str_contains((string) $data['period_code'], '-op') ? 'opening_balance' : 'invoice');

        return DB::transaction(function () use ($data, $entryType, $dueDate, $eligibleFrom, $eligibleAmount, $nonEligibleAmount) {
            $entry = BillingLedgerEntry::create([
                'customer_id'                   => $data['customer_id'],
                'official_bill_id'              => $data['official_bill_id'] ?? null,
                'account_type'                  => $data['account_type'],
                'entry_type'                    => $entryType,
                'period_code'                   => $data['period_code'],
                'period_start_date'             => $data['period_start_date'],
                'period_end_date'               => $data['period_end_date'],
                'issue_date'                    => $data['issue_date'],
                'due_date'                      => $dueDate->toDateString(),
                'eligible_from_date'            => $eligibleFrom->toDateString(),
                'initial_eligible_amount'       => $eligibleAmount,
                'initial_non_eligible_amount'   => $nonEligibleAmount,
                'remaining_eligible_amount'     => $eligibleAmount,
                'remaining_non_eligible_amount' => $nonEligibleAmount,
                'status'                        => 'open',
                'description'                   => $data['description'] ?? null,
            ]);

            // اگر از قبل بستانکاری باز در دفتر کل وجود داشته باشد، روی این صورتحساب اعمال می‌شود
            $this->recalculateCustomerLedger((int) $data['customer_id'], $data['account_type']);

            return $entry->fresh();
        });
    }

    /**
     * ثبت اصلاحیه بستانکار / کسر بدهی ادوار قبل (مقادیر منفی در دفتر کل)
     */
    public function registerCreditAdjustment(array $data): BillingLedgerEntry
    {
        $creditEligible    = bcmul((string) abs((float) ($data['credit_eligible_amount'] ?? 0)), '-1', 4);
        $creditNonEligible = bcmul((string) abs((float) ($data['credit_non_eligible_amount'] ?? 0)), '-1', 4);
        $effectiveDate     = Carbon::parse($data['effective_date'])->toDateString();

        return DB::transaction(function () use ($data, $creditEligible, $creditNonEligible, $effectiveDate) {
            $entry = BillingLedgerEntry::create([
                'customer_id'                   => $data['customer_id'],
                'official_bill_id'              => $data['official_bill_id'] ?? null,
                'account_type'                  => $data['account_type'],
                'entry_type'                    => 'credit_adjustment',
                'period_code'                   => $data['period_code'],
                'period_start_date'             => $effectiveDate,
                'period_end_date'               => $effectiveDate,
                'issue_date'                    => $effectiveDate,
                'due_date'                      => $effectiveDate,
                'eligible_from_date'            => $effectiveDate,
                'initial_eligible_amount'       => $creditEligible,
                'initial_non_eligible_amount'   => $creditNonEligible,
                'remaining_eligible_amount'     => $creditEligible,
                'remaining_non_eligible_amount' => $creditNonEligible,
                'status'                        => 'credit',
                'description'                   => $data['description'] ?? 'اصلاحیه بستانکار / کسر بدهی ادوار قبل',
            ]);

            $this->recalculateCustomerLedger((int) $data['customer_id'], $data['account_type']);

            return $entry->fresh();
        });
    }

    /**
     * ثبت پرداخت جدید و اجرای تخصیص روی ردیف‌های باز دفتر کل
     */
    public function registerPayment(array $data): BillingPayment
    {
        return DB::transaction(function () use ($data) {
            $payment = BillingPayment::create([
                'customer_id'     => $data['customer_id'],
                'account_type'    => $data['account_type'],
                'payment_method'  => $data['payment_method'] ?? 'cash_bank',
                'allocation_mode' => $data['allocation_mode'] ?? 'pro_rata',
                'payment_date'    => $data['payment_date'],
                'effective_date'  => $data['effective_date'] ?? $data['payment_date'],
                'amount'          => $data['amount'],
                'tracking_code'   => $data['tracking_code'] ?? null,
                'description'     => $data['description'] ?? null,
            ]);

            $this->allocatePayment($payment);

            return $payment;
        });
    }

    /**
     * ویرایش پرداخت موجود و بازمحاسبه خودکار دفتر کل و تعدیل‌های ثبت‌شده
     */
    public function updatePayment(BillingPayment $payment, array $data): BillingPayment
    {
        return DB::transaction(function () use ($payment, $data) {
            $oldAccountType = $payment->account_type;

            $payment->update([
                'account_type'    => $data['account_type'],
                'payment_method'  => $data['payment_method'],
                'allocation_mode' => $data['allocation_mode'] ?? $payment->allocation_mode ?? 'pro_rata',
                'payment_date'    => $data['payment_date'],
                'effective_date'  => $data['effective_date'] ?? $data['payment_date'],
                'amount'          => $data['amount'],
                'tracking_code'   => $data['tracking_code'] ?? null,
                'description'     => $data['description'] ?? null,
            ]);

            $affectedAccounts = ($oldAccountType === 'combined' || $payment->account_type === 'combined')
                ? ['energy', 'transit']
                : array_values(array_unique([$oldAccountType, $payment->account_type]));

            foreach ($affectedAccounts as $acc) {
                $this->recalculateCustomerLedger($payment->customer_id, $acc);

                $existingCalculations = AdjustmentCalculation::where('customer_id', $payment->customer_id)
                    ->where('account_type', $acc)
                    ->orderBy('period_start_date')
                    ->get();

                foreach ($existingCalculations as $calc) {
                    $this->calculatePeriodAndNextDebt(
                        customerId: $payment->customer_id,
                        accountType: $acc,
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

            return $payment->fresh(['allocations.ledgerEntry']);
        });
    }

    /**
     * بازمحاسبه کامل دفتر کل (تهاتر بستانکاری‌ها + تخصیص پرداخت‌ها به ترتیب زمانی)
     */
    public function recalculateCustomerLedger(int $customerId, string $accountType): void
    {
        DB::transaction(function () use ($customerId, $accountType) {
            $entries = BillingLedgerEntry::where('customer_id', $customerId)
                ->where('account_type', $accountType)
                ->lockForUpdate()
                ->get();

            $entryIds = $entries->pluck('id');
            BillingPaymentAllocation::whereIn('billing_ledger_entry_id', $entryIds)->delete();

            // ۱. بازگردانی تمام ردیف‌ها به مانده اولیه
            foreach ($entries as $entry) {
                $entry->remaining_eligible_amount     = $entry->initial_eligible_amount;
                $entry->remaining_non_eligible_amount = $entry->initial_non_eligible_amount;
                $entry->status = $entry->entry_type === 'credit_adjustment' ? 'credit' : 'open';
                $entry->save();
            }

            // ۲. اعمال اصلاحیه‌های بستانکار روی صورتحساب‌های باز (FIFO)
            $this->applyCreditAdjustmentsToInvoices($customerId, $accountType);

            // ۳. اعمال پرداخت‌ها به ترتیب تاریخ مؤثر
            $payments = BillingPayment::where('customer_id', $customerId)
                ->whereIn('account_type', [$accountType, 'combined'])
                ->orderBy('effective_date')
                ->orderBy('id')
                ->get();

            foreach ($payments as $payment) {
                $this->allocatePayment($payment);
            }
        });
    }

    /**
     * محاسبه تعدیل دوره، مغایرت‌گیری با قبض و خروجی بدهی/بستانکاری صورتحساب بعدی
     */
    public function calculatePeriodAndNextDebt(
        int $customerId,
        string $accountType,
        string $periodCode,
        string $periodStart,
        string $periodEnd,
        ?float $officialAdjustment = null,
        ?int $customDivisor = null,
        ?int $periodId = null
    ): AdjustmentCalculation {
        $customer = Customer::findOrFail($customerId);
        $rule = $customer->adjustmentRuleForPeriod($periodCode, $periodId, $periodEnd);

        if (!$rule && !$customDivisor) {
            throw new RuntimeException("ضریب تعدیلی برای دوره {$periodCode} تعریف نشده است.");
        }

        $start      = Carbon::parse($periodStart);
        $end        = Carbon::parse($periodEnd);
        $divisorInt = $customDivisor ?? $rule->divisor;
        $divisor    = (string) $divisorInt;
        $isTaxable  = $rule ? $rule->is_taxable : true;

        // ۱. دریافت پرداخت‌های مؤثر داخل بازه برای شکستن خط زمان (Checkpoints)
        $payments = BillingPayment::where('customer_id', $customerId)
            ->whereIn('account_type', [$accountType, 'combined'])
            ->whereBetween('effective_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('effective_date')
            ->get();

        $intervals = [];
        $cursor = $start->copy();

        foreach ($payments as $pay) {
            $payDate = Carbon::parse($pay->effective_date);
            if ($payDate->gte($cursor) && $payDate->lt($end)) {
                $intervals[] = [
                    'from'       => $cursor->copy(),
                    'to'         => $payDate->copy(),
                    'payment_id' => $pay->id,
                ];
                $cursor = $payDate->copy()->addDay();
            }
        }

        if ($cursor->lte($end)) {
            $intervals[] = [
                'from'       => $cursor->copy(),
                'to'         => $end->copy(),
                'payment_id' => null,
            ];
        }

        // ۲. محاسبه روز-ریال در هر زیربازه با لحاظ بستانکاری‌های اصلاحی (FIFO)
        $totalAdjustment = '0';
        $stepsLog = [];

        $positiveEntries = BillingLedgerEntry::where('customer_id', $customerId)
            ->where('account_type', $accountType)
            ->where('entry_type', '!=', 'credit_adjustment')
            ->orderBy('period_start_date')
            ->orderBy('id')
            ->get();

        $creditEntries = BillingLedgerEntry::where('customer_id', $customerId)
            ->where('account_type', $accountType)
            ->where('entry_type', 'credit_adjustment')
            ->orderBy('issue_date')
            ->orderBy('id')
            ->get();

        foreach ($intervals as $idx => $interval) {
            $subDayRial   = '0.0000';
            $layerDetails = [];

            // مجموع بستانکاری مشمول ثبت‌شده تا شروع این زیربازه
            $availableCreditPool = '0.0000';
            foreach ($creditEntries as $cred) {
                if (Carbon::parse($cred->issue_date)->lte($interval['from'])) {
                    $availableCreditPool = bcadd(
                        $availableCreditPool,
                        (string) abs((float) $cred->initial_eligible_amount),
                        4
                    );
                }
            }

            foreach ($positiveEntries as $entry) {
                if (Carbon::parse($entry->eligible_from_date)->gt($interval['to'])) {
                    continue;
                }

                $balanceAtInterval = $this->getEligibleBalanceBeforeDate($entry, $interval['from']);
                if (bccomp($balanceAtInterval, '0', 4) <= 0) {
                    continue;
                }

                // کسر بستانکاری‌های اصلاحی از قدیمی‌ترین لایه‌های بدهی
                if (bccomp($availableCreditPool, '0', 4) > 0) {
                    $deduct = bccomp($availableCreditPool, $balanceAtInterval, 4) >= 0
                        ? $balanceAtInterval
                        : $availableCreditPool;

                    $balanceAtInterval   = bcsub($balanceAtInterval, $deduct, 4);
                    $availableCreditPool = bcsub($availableCreditPool, $deduct, 4);
                }

                if (bccomp($balanceAtInterval, '0', 4) <= 0) {
                    continue;
                }

                $effectiveStart = Carbon::parse($entry->eligible_from_date)->max($interval['from']);
                $days = $effectiveStart->diffInDays($interval['to']) + 1;

                if ($days > 0) {
                    $dayRial    = bcmul($balanceAtInterval, (string) $days, 4);
                    $subDayRial = bcadd($subDayRial, $dayRial, 4);

                    $layerDetails[] = [
                        'period_code'      => $entry->period_code,
                        'eligible_balance' => $balanceAtInterval,
                        'days'             => $days,
                        'day_rial'         => $dayRial,
                    ];
                }
            }

            $intervalAdj     = (string) round((float) bcdiv($subDayRial, $divisor, 6));
            $totalAdjustment = bcadd($totalAdjustment, $intervalAdj, 0);

            $stepsLog[] = [
                'interval_index' => $idx + 1,
                'from'           => $interval['from']->toDateString(),
                'to'             => $interval['to']->toDateString(),
                'layers'         => $layerDetails,
                'adjustment'     => $intervalAdj,
            ];
        }

        // ۳. محاسبه عوارض و مالیات متعلق به تعدیل
        $adjDuties = $isTaxable ? (string) round((float) $totalAdjustment * 0.10) : '0';
        $adjVat    = $isTaxable ? (string) round((float) $totalAdjustment * 0.10) : '0';

        // ۴. محاسبه تراز بدهی یا بستانکاری انتقالی به صورتحساب بعدی
        $openOrCreditAfterPeriod = BillingLedgerEntry::where('customer_id', $customerId)
            ->where('account_type', $accountType)
            ->whereIn('status', ['open', 'partially_paid', 'credit'])
            ->get();

        $nextOverdueEligible   = '0.0000';
        $nextUnmaturedEligible = '0.0000';
        $nextNonEligible       = bcadd(bcadd($totalAdjustment, $adjDuties, 4), $adjVat, 4);

        foreach ($openOrCreditAfterPeriod as $entry) {
            if ($entry->entry_type === 'credit_adjustment') {
                $nextOverdueEligible = bcadd($nextOverdueEligible, (string) $entry->remaining_eligible_amount, 4);
                $nextNonEligible     = bcadd($nextNonEligible, (string) $entry->remaining_non_eligible_amount, 4);
                continue;
            }

            if (Carbon::parse($entry->eligible_from_date)->lte($end)) {
                $nextOverdueEligible = bcadd($nextOverdueEligible, (string) $entry->remaining_eligible_amount, 4);
            } else {
                $nextUnmaturedEligible = bcadd($nextUnmaturedEligible, (string) $entry->remaining_eligible_amount, 4);
            }
            $nextNonEligible = bcadd($nextNonEligible, (string) $entry->remaining_non_eligible_amount, 4);
        }

        $nextTotalCarriedForward = (string) round(
            (float) bcadd(bcadd($nextOverdueEligible, $nextUnmaturedEligible, 4), $nextNonEligible, 4)
        );

        $discrepancy = $officialAdjustment !== null
            ? bcsub($totalAdjustment, (string) round($officialAdjustment), 0)
            : null;

        return AdjustmentCalculation::updateOrCreate(
            [
                'customer_id'  => $customerId,
                'account_type' => $accountType,
                'period_code'  => $periodCode,
            ],
            [
                'period_start_date'               => $start->toDateString(),
                'period_end_date'                 => $end->toDateString(),
                'divisor_used'                    => $divisorInt,
                'calculated_adjustment'           => $totalAdjustment,
                'adjustment_duties'               => $adjDuties,
                'adjustment_vat'                  => $adjVat,
                'official_bill_adjustment'        => $officialAdjustment,
                'discrepancy_amount'              => $discrepancy,
                'next_bill_overdue_eligible'      => $nextOverdueEligible,
                'next_bill_unmatured_eligible'    => $nextUnmaturedEligible,
                'next_bill_non_eligible'          => $nextNonEligible,
                'next_bill_total_carried_forward' => $nextTotalCarriedForward,
                'calculation_steps'               => $stepsLog,
            ]
        );
    }

    /**
     * تولید هم‌زمان روایت متنی محاسبه و تحلیل خودکار ریشه مغایرت برای یک دوره محاسبه‌شده
     */
    public function explainCalculation(AdjustmentCalculation $calculation): array
    {
        $start   = Carbon::parse($calculation->period_start_date);
        $end     = Carbon::parse($calculation->period_end_date);
        $divisor = (int) $calculation->divisor_used;
        $steps   = is_array($calculation->calculation_steps)
            ? $calculation->calculation_steps
            : (json_decode((string) $calculation->calculation_steps, true) ?: []);

        // استخراج رویدادهای مؤثر (پرداخت‌ها، تسویه‌های مالیاتی و اصلاحیه‌های بستانکار) در بازه دوره
        $eventsInPeriod = [];

        $payments = BillingPayment::where('customer_id', $calculation->customer_id)
            ->whereIn('account_type', [$calculation->account_type, 'combined'])
            ->whereBetween('effective_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('effective_date')
            ->get();

        foreach ($payments as $pay) {
            $allocations = BillingPaymentAllocation::where('billing_payment_id', $pay->id)->get();
            $deductedElig = '0.0000';
            foreach ($allocations as $alloc) {
                $deductedElig = bcadd($deductedElig, (string) $alloc->allocated_to_eligible, 4);
            }

            $eventsInPeriod[] = [
                'type'                   => 'payment',
                'jalali_date'            => $this->toJalaliDate(Carbon::parse($pay->effective_date)),
                'amount'                 => (string) $pay->amount,
                'deducted_from_eligible' => $deductedElig,
                'allocation_mode'        => $pay->allocation_mode,
                'payment_method'         => $pay->payment_method,
                'title'                  => $pay->description ?: ($pay->payment_method === 'tax_office_collection' ? 'تسویه اداره مالیاتی / اجراییه' : 'واریز نقدی'),
            ];
        }

        $credits = BillingLedgerEntry::where('customer_id', $calculation->customer_id)
            ->where('account_type', $calculation->account_type)
            ->where('entry_type', 'credit_adjustment')
            ->whereBetween('issue_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('issue_date')
            ->get();

        foreach ($credits as $cred) {
            $eligAbs = (string) abs((float) $cred->initial_eligible_amount);
            $totAbs  = bcadd($eligAbs, (string) abs((float) $cred->initial_non_eligible_amount), 4);

            $eventsInPeriod[] = [
                'type'                   => 'credit_adjustment',
                'jalali_date'            => $this->toJalaliDate(Carbon::parse($cred->issue_date)),
                'amount'                 => $totAbs,
                'deducted_from_eligible' => $eligAbs,
                'allocation_mode'        => 'credit_adjustment',
                'payment_method'         => 'credit_adjustment',
                'title'                  => $cred->description ?: 'اصلاحیه بستانکار ادوار قبل',
            ];
        }

        $narrative = $this->buildCalculationNarrative(
            accountType: $calculation->account_type,
            periodCode: $calculation->period_code,
            divisor: $divisor,
            steps: $steps,
            eventsInPeriod: $eventsInPeriod,
            totalAdjustment: (string) $calculation->calculated_adjustment
        );

        $totalPeriodDays = $start->diffInDays($end) + 1;

        $discrepancyAnalysis = $this->analyzeDiscrepancy(
            calculation: $calculation,
            divisor: $divisor,
            totalPeriodDays: $totalPeriodDays,
            steps: $steps,
            eventsInPeriod: $eventsInPeriod
        );

        return [
            'narrative'            => $narrative,
            'discrepancy_analysis' => $discrepancyAnalysis,
        ];
    }

    /**
     * ساخت روایت فارسی گام‌به‌گام محاسبه تعدیل (مشابه برگ راهنمای صورتحساب)
     */
    public function buildCalculationNarrative(
        string $accountType,
        string $periodCode,
        int $divisor,
        array $steps,
        array $eventsInPeriod,
        string $totalAdjustment
    ): array {
        $accountLabel = $accountType === 'transit' ? 'ترانزیت' : 'انرژی';
        $lines = [];

        if (empty($eventsInPeriod)) {
            $lines[] = "در طول دوره {$periodCode} هیچ واریزی یا سند بستانکاری جدیدی که در میانه دوره از مانده مشمول {$accountLabel} کسر شود ثبت نشده است.";
        } else {
            foreach ($eventsInPeriod as $event) {
                $amountFmt   = number_format((float) $event['amount']);
                $deductedFmt = number_format((float) $event['deducted_from_eligible']);
                $lines[] = "در تاریخ {$event['jalali_date']}، مبلغ {$amountFmt} ریال ({$event['title']}) اعمال شد که {$deductedFmt} ریال از مانده مشمول {$accountLabel} را کاهش داد.";
            }
        }

        $intervalCount = count($steps);
        if ($intervalCount > 1) {
            $lines[] = "به دلیل تغییر مانده مشمول در میانه دوره، محاسبه به {$intervalCount} بازه زمانی مجزا تقسیم شده است:";
        }

        $formulaTerms = [];

        foreach ($steps as $step) {
            $fromJalali = $this->toJalaliDate(Carbon::parse($step['from']));
            $toJalali   = $this->toJalaliDate(Carbon::parse($step['to']));
            $layers     = $step['layers'] ?? [];

            if (empty($layers)) {
                $lines[] = "بازه {$step['interval_index']} ({$fromJalali} تا {$toJalali}): مانده مشمول سررسیدگذشته صفر بوده و تعدیلی تعلق نگرفته است.";
                continue;
            }

            // تفکیک لایه‌های با تعداد روز یکسان (مانده معوق قدیمی) از لایه‌هایی که در میانه بازه سررسید شده‌اند
            $maxDays = max(array_column($layers, 'days'));
            $fullSpanSum = 0.0;
            $partialLayers = [];

            foreach ($layers as $layer) {
                if ((int) $layer['days'] === $maxDays) {
                    $fullSpanSum += (float) $layer['eligible_balance'];
                } else {
                    $partialLayers[] = $layer;
                }
            }

            if ($fullSpanSum > 0) {
                $fullSpanFmt = number_format(round($fullSpanSum));
                $formulaTerms[] = "({$maxDays} × {$fullSpanFmt})";
            }

            foreach ($partialLayers as $pLayer) {
                $pBalFmt = number_format(round((float) $pLayer['eligible_balance']));
                $formulaTerms[] = "({$pLayer['days']} × {$pBalFmt})";
            }

            $stepAdjFmt = number_format((float) ($step['adjustment'] ?? 0));

            if (empty($partialLayers)) {
                $fullSpanFmt = number_format(round($fullSpanSum));
                $lines[] = sprintf(
                    "بازه %d (%s تا %s — %d روز): مانده مشمول %s ریال × %d روز ÷ %d = %s ریال.",
                    $step['interval_index'],
                    $fromJalali,
                    $toJalali,
                    $maxDays,
                    $fullSpanFmt,
                    $maxDays,
                    $divisor,
                    $stepAdjFmt
                );
            } else {
                $partialDesc = [];
                foreach ($partialLayers as $pLayer) {
                    $partialDesc[] = sprintf(
                        "بدهی دوره %s به مبلغ %s ریال به مدت %d روز پس از پایان مهلت پرداخت",
                        $pLayer['period_code'],
                        number_format(round((float) $pLayer['eligible_balance'])),
                        $pLayer['days']
                    );
                }
                $lines[] = sprintf(
                    "بازه %d (%s تا %s): مانده معوق قدیمی به مبلغ %s ریال برای %d روز و %s وارد محاسبه شده و جمع تعدیل این بازه %s ریال است.",
                    $step['interval_index'],
                    $fromJalali,
                    $toJalali,
                    number_format(round($fullSpanSum)),
                    $maxDays,
                    implode(' و ', $partialDesc),
                    $stepAdjFmt
                );
            }
        }

        $totalFmt = number_format((float) $totalAdjustment);
        $summaryFormula = !empty($formulaTerms)
            ? "{$totalFmt} = {$divisor} ÷ [" . implode(' + ', $formulaTerms) . "]"
            : "{$totalFmt} ریال";

        return [
            'narrative_lines' => $lines,
            'summary_formula' => $summaryFormula,
        ];
    }

    /**
     * تشخیص خودکار علت مغایرت بین تعدیل محاسبه‌شده نرم‌افزار و قبض رسمی
     */
    public function analyzeDiscrepancy(
        AdjustmentCalculation $calculation,
        int $divisor,
        int $totalPeriodDays,
        array $steps,
        array $eventsInPeriod
    ): array {
        if ($calculation->official_bill_adjustment === null) {
            return [
                'status'  => 'pending',
                'badge'   => 'در انتظار قبض رسمی',
                'color'   => 'secondary',
                'reasons' => [],
            ];
        }

        $calcAdj     = (string) $calculation->calculated_adjustment;
        $officialAdj = (string) round((float) $calculation->official_bill_adjustment);
        $diff        = bcsub($calcAdj, $officialAdj, 0);
        $absDiff     = ltrim($diff, '-');

        // ۱. تطابق کامل یا اختلاف ناچیز گرد کردن اعشار (کمتر از ۱۰,۰۰۰ ریال)
        if (bccomp($absDiff, '10000', 0) <= 0) {
            return [
                'status'  => 'matched',
                'badge'   => 'تطابق کامل',
                'color'   => 'success',
                'reasons' => [[
                    'title'       => 'تطابق کامل با صورتحساب رسمی',
                    'severity'    => 'success',
                    'description' => $absDiff === '0'
                        ? 'محاسبه نرم‌افزار بدون هیچ‌گونه اختلافی با رقم صورتحساب رسمی منطبق است.'
                        : "اختلاف ناچیز ({$diff} ریال) صرفاً ناشی از گرد کردن ارقام اعشاری در تقسیم لایه‌های بدهی است.",
                ]],
            ];
        }

        $reasons         = [];
        $diffFloat       = (float) $diff;
        $impliedBaseDiff = ($totalPeriodDays > 0) ? abs($diffFloat) * $divisor / $totalPeriodDays : 0;

        // ۲. بررسی وجود تسویه مالیاتی یا اصلاحیه بستانکار در آستانه دوره یا داخل دوره
        $startBoundary = Carbon::parse($calculation->period_start_date)->subDays(3)->toDateString();
        $endBoundary   = Carbon::parse($calculation->period_end_date)->addDays(3)->toDateString();

        $boundaryTaxOrCredits = BillingPayment::where('customer_id', $calculation->customer_id)
            ->whereIn('account_type', [$calculation->account_type, 'combined'])
            ->where('payment_method', 'tax_office_collection')
            ->whereBetween('effective_date', [$startBoundary, $endBoundary])
            ->exists();

        if ($boundaryTaxOrCredits && bccomp($diff, '0', 0) > 0) {
            $reasons[] = [
                'title'       => 'تفاوت در نحوه تخصیص تسویه‌های مالیاتی یا برش ابتدای دوره',
                'severity'    => 'warning',
                'description' => sprintf(
                    'پایه مشمول نرم‌افزار حدود %s ریال بیشتر از مبنای قبض رسمی است. این تفاوت معمولاً ناشی از نحوه توزیع اسناد تسویه اداره امور مالیاتی یا اجراییه ثبت بین لایه‌های قدیمی‌تر در سامانه توانیر (یا یک روز اختلاف در تاریخ برش ابتدای دوره) است.',
                    number_format(round($impliedBaseDiff))
                ),
            ];
        }

        // ۳. حالتی که نرم‌افزار بیشتر از قبض رسمی حساب کرده (calculated > official)
        if (bccomp($diff, '0', 0) > 0 && !$boundaryTaxOrCredits) {
            $totalDayRial = 0.0;
            foreach ($steps as $step) {
                foreach (($step['layers'] ?? []) as $layer) {
                    $totalDayRial += (float) $layer['eligible_balance'] * (int) $layer['days'];
                }
            }
            $avgDailyAdj = ($totalPeriodDays > 0) ? ($totalDayRial / $divisor) / $totalPeriodDays : 0;
            $frozenDays  = ($avgDailyAdj > 0) ? round($diffFloat / $avgDailyAdj, 1) : 0;

            $reasons[] = [
                'title'       => 'توقف موقت محاسبه یا کسر موقت پایه در سامانه توانیر',
                'severity'    => 'info',
                'description' => sprintf(
                    'تعدیل قبض رسمی %s ریال کمتر از محاسبه استاندارد است (معادل حدود %s روز توقف موقت محاسبه دیرکرد یا کسر %s ریال از پایه مشمول در این ماه). در صورت بازگشت مبلغ در ماه بعد، اصل بدهی تسویه نشده و صرفاً یک توقف موقت رخ داده است.',
                    number_format($diffFloat),
                    $frozenDays,
                    number_format(round($impliedBaseDiff))
                ),
            ];
        }

        // ۴. حالتی که قبض رسمی بیشتر از نرم‌افزار حساب کرده (official > calculated)
        if (bccomp($diff, '0', 0) < 0) {
            $reasons[] = [
                'title'       => 'تفاوت مخرج تسهیم نسبی پرداخت یا اصلاحیه عطف‌به‌ماسبق',
                'severity'    => 'warning',
                'description' => sprintf(
                    'پایه مشمول در قبض رسمی حدود %s ریال بیشتر از محاسبه استاندارد نرم‌افزار است. این اختلاف معمولاً زمانی رخ می‌دهد که فیش واریزی با تأخیر (هم‌زمان با صدور قبض بعدی) در سامانه توانیر ثبت شده و قبض جدید نیز وارد مخرج تسهیم نسبی شده باشد، یا مبلغ قبوض قبلی به صورت عطف‌به‌ماسبق افزایش یافته باشد.',
                    number_format(round($impliedBaseDiff))
                ),
            ];

            if (bccomp($diff, '-100000000', 0) < 0) {
                $reasons[] = [
                    'title'       => 'اضافه‌محاسبه در صورتحساب رسمی (مستند قابل پیگیری)',
                    'severity'    => 'danger',
                    'description' => sprintf(
                        'مبلغ تعدیل درج‌شده در قبض رسمی %s ریال بیشتر از محاسبه استاندارد بر اساس تاریخ واقعی واریزهاست و می‌تواند به عنوان مستند مغایرت‌گیری به شرکت برق ارائه شود.',
                        number_format(abs($diffFloat))
                    ),
                ];
            }
        }

        return [
            'status'  => 'discrepancy',
            'badge'   => $reasons[0]['title'] ?? 'نیازمند بررسی',
            'color'   => bccomp($diff, '0', 0) < 0 ? 'danger' : 'warning',
            'reasons' => $reasons,
        ];
    }

    /**
     * اعمال اصلاحیه‌های بستانکار روی بدهی‌های باز دفتر کل به ترتیب زمانی (FIFO)
     */
    private function applyCreditAdjustmentsToInvoices(int $customerId, string $accountType): void
    {
        $credits = BillingLedgerEntry::where('customer_id', $customerId)
            ->where('account_type', $accountType)
            ->where('entry_type', 'credit_adjustment')
            ->where('status', 'credit')
            ->orderBy('issue_date')
            ->orderBy('id')
            ->get();

        foreach ($credits as $credit) {
            $availElig    = (string) abs((float) $credit->remaining_eligible_amount);
            $availNonElig = (string) abs((float) $credit->remaining_non_eligible_amount);

            if (bccomp($availElig, '0', 4) <= 0 && bccomp($availNonElig, '0', 4) <= 0) {
                continue;
            }

            $invoices = BillingLedgerEntry::where('customer_id', $customerId)
                ->where('account_type', $accountType)
                ->where('entry_type', '!=', 'credit_adjustment')
                ->whereIn('status', ['open', 'partially_paid'])
                ->orderBy('period_start_date')
                ->orderBy('id')
                ->get();

            foreach ($invoices as $inv) {
                if (bccomp($availElig, '0', 4) > 0 && bccomp((string) $inv->remaining_eligible_amount, '0', 4) > 0) {
                    $useElig = bccomp($availElig, (string) $inv->remaining_eligible_amount, 4) >= 0
                        ? (string) $inv->remaining_eligible_amount
                        : $availElig;

                    $inv->remaining_eligible_amount = bcsub((string) $inv->remaining_eligible_amount, $useElig, 4);
                    $availElig = bcsub($availElig, $useElig, 4);
                }

                if (bccomp($availNonElig, '0', 4) > 0 && bccomp((string) $inv->remaining_non_eligible_amount, '0', 4) > 0) {
                    $useNonElig = bccomp($availNonElig, (string) $inv->remaining_non_eligible_amount, 4) >= 0
                        ? (string) $inv->remaining_non_eligible_amount
                        : $availNonElig;

                    $inv->remaining_non_eligible_amount = bcsub((string) $inv->remaining_non_eligible_amount, $useNonElig, 4);
                    $availNonElig = bcsub($availNonElig, $useNonElig, 4);
                }

                $invRemTotal = bcadd((string) $inv->remaining_eligible_amount, (string) $inv->remaining_non_eligible_amount, 4);
                if (bccomp($invRemTotal, '0.0100', 4) <= 0) {
                    $inv->status = 'settled';
                } elseif (bccomp($invRemTotal, bcadd((string) $inv->initial_eligible_amount, (string) $inv->initial_non_eligible_amount, 4), 4) < 0) {
                    $inv->status = 'partially_paid';
                }
                $inv->save();
            }

            // ذخیره مانده بستانکاری مصرف‌نشده برای قبوض آینده
            $credit->remaining_eligible_amount     = bcmul($availElig, '-1', 4);
            $credit->remaining_non_eligible_amount = bcmul($availNonElig, '-1', 4);
            $remCreditTotal = bcadd($availElig, $availNonElig, 4);
            $credit->status = bccomp($remCreditTotal, '0.0100', 4) <= 0 ? 'settled' : 'credit';
            $credit->save();
        }
    }

    private function allocatePayment(BillingPayment $payment): void
    {
        $baseQuery = BillingLedgerEntry::where('customer_id', $payment->customer_id)
            ->where('entry_type', '!=', 'credit_adjustment')
            ->where('issue_date', '<=', $payment->effective_date)
            ->whereIn('status', ['open', 'partially_paid'])
            ->orderBy('period_start_date')
            ->orderBy('id')
            ->lockForUpdate();

        if ($payment->account_type !== 'combined') {
            $baseQuery->where('account_type', $payment->account_type);
        }

        $allOpenEntries = $baseQuery->get();

        if ($allOpenEntries->isEmpty()) {
            return;
        }

        // در اسناد اجراییه ثبت و وصول مالیاتی، ابتدا فقط بدهی‌های سررسیدگذشته مبنای تسویه قرار می‌گیرند
        if ($payment->payment_method === 'tax_office_collection') {
            $overdueEntries = $allOpenEntries->filter(
                fn(BillingLedgerEntry $entry) => $entry->due_date->lt($payment->effective_date)
            )->values();

            $openEntries = $overdueEntries->isNotEmpty()
                ? $overdueEntries
                : $allOpenEntries;
        } else {
            $openEntries = $allOpenEntries;
        }

        // حالت الف: کسر مستقیم از اصل بدهی مشمول (مانند تسویه‌های اداره مالیاتی و اجراییه ثبت)
        if ($payment->allocation_mode === 'direct_eligible') {
            $remainingPayment = (string) $payment->amount;

            $targetEntries = $payment->payment_method === 'tax_office_collection'
                ? $openEntries->concat($allOpenEntries->diff($openEntries))
                : $openEntries;

            foreach ($targetEntries as $entry) {
                if (bccomp($remainingPayment, '0', 4) <= 0) {
                    break;
                }

                $allocElig    = '0.0000';
                $allocNonElig = '0.0000';

                if (bccomp((string) $entry->remaining_eligible_amount, '0', 4) > 0) {
                    $allocElig = bccomp($remainingPayment, (string) $entry->remaining_eligible_amount, 4) >= 0
                        ? (string) $entry->remaining_eligible_amount
                        : $remainingPayment;

                    $entry->remaining_eligible_amount = bcsub((string) $entry->remaining_eligible_amount, $allocElig, 4);
                    $remainingPayment = bcsub($remainingPayment, $allocElig, 4);
                }

                if (bccomp($remainingPayment, '0', 4) > 0 && bccomp((string) $entry->remaining_non_eligible_amount, '0', 4) > 0) {
                    $allocNonElig = bccomp($remainingPayment, (string) $entry->remaining_non_eligible_amount, 4) >= 0
                        ? (string) $entry->remaining_non_eligible_amount
                        : $remainingPayment;

                    $entry->remaining_non_eligible_amount = bcsub((string) $entry->remaining_non_eligible_amount, $allocNonElig, 4);
                    $remainingPayment = bcsub($remainingPayment, $allocNonElig, 4);
                }

                $entryInitialTotal = bcadd((string) $entry->initial_eligible_amount, (string) $entry->initial_non_eligible_amount, 4);
                $allocSum          = bcadd($allocElig, $allocNonElig, 4);

                if (bccomp($allocSum, '0', 4) > 0) {
                    $ratio = bccomp($entryInitialTotal, '0', 4) > 0
                        ? bcdiv($allocSum, $entryInitialTotal, 12)
                        : '1.000000000000';

                    BillingPaymentAllocation::create([
                        'billing_payment_id'        => $payment->id,
                        'billing_ledger_entry_id'   => $entry->id,
                        'allocated_to_eligible'     => $allocElig,
                        'allocated_to_non_eligible' => $allocNonElig,
                        'allocation_ratio'          => $ratio,
                    ]);
                }

                $remTotal      = bcadd((string) $entry->remaining_eligible_amount, (string) $entry->remaining_non_eligible_amount, 4);
                $entry->status = bccomp($remTotal, '0.0100', 4) <= 0 ? 'settled' : 'partially_paid';
                $entry->save();
            }

            return;
        }

        // حالت ب: تسهیم نسبی (Pro-Rata) استاندارد بین مولفه‌های باز
        $totalOpenDebt = '0.0000';
        foreach ($openEntries as $entry) {
            $entryTotal    = bcadd((string) $entry->remaining_eligible_amount, (string) $entry->remaining_non_eligible_amount, 4);
            $totalOpenDebt = bcadd($totalOpenDebt, $entryTotal, 4);
        }

        if (bccomp($totalOpenDebt, '0', 4) <= 0) {
            return;
        }

        $alpha = bccomp((string) $payment->amount, $totalOpenDebt, 4) >= 0
            ? '1.000000000000'
            : bcdiv((string) $payment->amount, $totalOpenDebt, 12);

        foreach ($openEntries as $entry) {
            $allocEligible    = bcmul((string) $entry->remaining_eligible_amount, $alpha, 4);
            $allocNonEligible = bcmul((string) $entry->remaining_non_eligible_amount, $alpha, 4);

            BillingPaymentAllocation::create([
                'billing_payment_id'        => $payment->id,
                'billing_ledger_entry_id'   => $entry->id,
                'allocated_to_eligible'     => $allocEligible,
                'allocated_to_non_eligible' => $allocNonEligible,
                'allocation_ratio'          => $alpha,
            ]);

            $entry->remaining_eligible_amount     = bcsub((string) $entry->remaining_eligible_amount, $allocEligible, 4);
            $entry->remaining_non_eligible_amount = bcsub((string) $entry->remaining_non_eligible_amount, $allocNonEligible, 4);

            $remTotal      = bcadd((string) $entry->remaining_eligible_amount, (string) $entry->remaining_non_eligible_amount, 4);
            $entry->status = bccomp($remTotal, '0.0100', 4) <= 0 ? 'settled' : 'partially_paid';
            $entry->save();
        }
    }

    private function getEligibleBalanceBeforeDate(BillingLedgerEntry $entry, Carbon $date): string
    {
        $allocations = BillingPaymentAllocation::where('billing_ledger_entry_id', $entry->id)
            ->whereHas('payment', fn($q) => $q->where('effective_date', '<', $date->toDateString()))
            ->pluck('allocated_to_eligible');

        $paidBefore = '0.0000';
        foreach ($allocations as $amount) {
            $paidBefore = bcadd($paidBefore, (string) $amount, 4);
        }

        return bcsub((string) $entry->initial_eligible_amount, $paidBefore, 4);
    }

    /**
     * ویرایش یک ردیف دفتر کل (صورتحساب، مانده افتتاحیه یا اصلاحیه بستانکار) و بازمحاسبه زنجیره
     */
    public function updateLedgerEntry(BillingLedgerEntry $entry, array $data): BillingLedgerEntry
    {
        return DB::transaction(function () use ($entry, $data) {
            if ($entry->entry_type === 'credit_adjustment') {
                $effectiveDate     = Carbon::parse($data['effective_date'])->toDateString();
                $creditEligible    = bcmul((string) abs((float) ($data['credit_eligible_amount'] ?? 0)), '-1', 4);
                $creditNonEligible = bcmul((string) abs((float) ($data['credit_non_eligible_amount'] ?? 0)), '-1', 4);

                $entry->update([
                    'period_code'                   => $data['period_code'],
                    'period_start_date'             => $effectiveDate,
                    'period_end_date'               => $effectiveDate,
                    'issue_date'                    => $effectiveDate,
                    'due_date'                      => $effectiveDate,
                    'eligible_from_date'            => $effectiveDate,
                    'initial_eligible_amount'       => $creditEligible,
                    'initial_non_eligible_amount'   => $creditNonEligible,
                    'remaining_eligible_amount'     => $creditEligible,
                    'remaining_non_eligible_amount' => $creditNonEligible,
                    'description'                   => $data['description'] ?? $entry->description,
                ]);
            } else {
                $dueDate = Carbon::parse($data['due_date']);
                $eligibleFrom = !empty($data['eligible_from_date'])
                    ? Carbon::parse($data['eligible_from_date'])
                    : $dueDate->copy()->addDay();

                $initialEligible    = (string) ($data['eligible_amount'] ?? 0);
                $initialNonEligible = (string) ($data['non_eligible_amount'] ?? 0);

                $entry->update([
                    'entry_type'                    => $data['entry_type'] ?? $entry->entry_type,
                    'period_code'                   => $data['period_code'],
                    'period_start_date'             => $data['period_start_date'],
                    'period_end_date'               => $data['period_end_date'],
                    'issue_date'                    => $data['issue_date'],
                    'due_date'                      => $dueDate->toDateString(),
                    'eligible_from_date'            => $eligibleFrom->toDateString(),
                    'initial_eligible_amount'       => $initialEligible,
                    'initial_non_eligible_amount'   => $initialNonEligible,
                    'remaining_eligible_amount'     => $initialEligible,
                    'remaining_non_eligible_amount' => $initialNonEligible,
                    'description'                   => $data['description'] ?? $entry->description,
                ]);
            }

            // بازمحاسبه کامل دفتر کل (تهاتر بستانکاری‌ها و تخصیص مجدد پرداخت‌ها)
            $this->recalculateCustomerLedger((int) $entry->customer_id, $entry->account_type);

            // بازمحاسبه خودکار تمام دوره‌های ثبت‌شده این حساب پس از تغییر دفتر کل
            $existingCalculations = AdjustmentCalculation::where('customer_id', $entry->customer_id)
                ->where('account_type', $entry->account_type)
                ->orderBy('period_start_date')
                ->get();

            foreach ($existingCalculations as $calc) {
                $this->calculatePeriodAndNextDebt(
                    customerId: (int) $entry->customer_id,
                    accountType: $entry->account_type,
                    periodCode: $calc->period_code,
                    periodStart: $calc->period_start_date->toDateString(),
                    periodEnd: $calc->period_end_date->toDateString(),
                    officialAdjustment: $calc->official_bill_adjustment !== null
                        ? (float) $calc->official_bill_adjustment
                        : null,
                    customDivisor: (int) $calc->divisor_used
                );
            }

            return $entry->fresh();
        });
    }

    /**
     * تبدیل تاریخ میلادی به شمسی (YYYY/MM/DD) بدون وابستگی اجباری به پکیج خارجی
     */
    private function toJalaliDate(Carbon $date): string
    {
        if (class_exists(\Morilog\Jalali\Jalalian::class)) {
            return \Morilog\Jalali\Jalalian::fromCarbon($date)->format('Y/m/d');
        }

        $gy = $date->year;
        $gm = $date->month;
        $gd = $date->day;

        $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + ((int) (($gy2 + 3) / 4)) - ((int) (($gy2 + 99) / 100)) + ((int) (($gy2 + 399) / 400)) + $gd + $gdm[$gm - 1];
        $jy = -1595 + (33 * ((int) ($days / 12053)));
        $days %= 12053;
        $jy += 4 * ((int) ($days / 1461));
        $days %= 1461;
        if ($days > 365) {
            $jy += (int) (($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        $jm = ($days < 186) ? 1 + (int) ($days / 31) : 7 + (int) (($days - 186) / 30);
        $jd = 1 + (($days < 186) ? ($days % 31) : (($days - 186) % 30));

        return sprintf('%04d/%02d/%02d', $jy, $jm, $jd);
    }
}
