<?php

namespace App\Services\AiExtractors;

use App\Contracts\BillExtractorInterface;
use App\Models\Customer;
use App\Models\Period;
use App\Models\Purchase;
use Illuminate\Support\Facades\Log;

abstract class BaseExtractor implements BillExtractorInterface
{
    /**
     * تطبیق خودکار مشترک، دوره، اعتبارسنجی سند و آماده‌سازی داده‌های خرید
     */
    protected function matchEntities(array $data, string $requestedBillType = 'energy'): array
    {
        // ۱. بررسی پرچم هوش مصنوعی مبنی بر نامعتبر بودن سند
        if (isset($data['is_valid_bill']) && $data['is_valid_bill'] === false) {
            return [
                'success' => false,
                'message' => $data['invalid_reason'] ?? 'تصویر بارگذاری‌شده یک صورتحساب برق معتبر تشخیص داده نشد.'
            ];
        }

        // استخراج و نرمال‌سازی شناسه قبض به همراه ممیزی ماژول ۱۱ توانیر
        $rawBillId = $data['bill_identifier'] ?? null;
        $billId = !empty($rawBillId) ? $this->fixAndValidateBillIdentifier($this->normalizeIdentifier($rawBillId)) : null;

        // ۲. تشخیص خودکار ساختار صورتحساب (مجزا یا واحد تجمیعی)
        $structureType = (int) ($data['billing_structure_type'] ?? 1);
        $billType = $requestedBillType;

        $officialFin = $data['official_financials'] ?? [];
        $transitData = $data['transit_data'] ?? [];

        // اگر در قبض انرژی، آیتم یا هزینه ترانزیت مندرج شده باشد -> تبدیل به قبض واحد تجمیعی
        $hasTransitInEnergy = (!empty($officialFin['transit_cost']) && (float) $this->cleanNumber($officialFin['transit_cost']) > 0)
            || (!empty($officialFin['transit_rate']) && (float) $this->cleanNumber($officialFin['transit_rate']) > 0)
            || (!empty($data['transit_cost']) && (float) $this->cleanNumber($data['transit_cost']) > 0);

        if ($hasTransitInEnergy || $requestedBillType === 'unified' || $structureType === 2) {
            $structureType = 2;
            $billType = 'unified';
        }

        $data['billing_structure_type'] = $structureType;
        $data['bill_type'] = $billType;

        // ۳. پاک‌سازی ارقام و کنترل کیفیت
        $data = $this->cleanDataRecursive($data);
        $data = $this->auditAndCrossCheckData($data, $billType);
        $qualityWarnings = $this->qualityWarnings($data, $billType);

        // ۴. بررسی گاردریل ثانویه بر اساس نوع صورتحساب
        if ($billType === 'transit') {
            $transitKwh     = (float) ($data['transit_data']['transit_kwh'] ?? 0);
            $transitPayable = (float) ($data['transit_data']['transit_total_payable'] ?? 0);

            if (empty($billId) && $transitKwh == 0 && $transitPayable == 0) {
                return [
                    'success' => false,
                    'message' => 'هیچ اطلاعاتی از صورتحساب ترانزیت در این تصویر یافت نشد. لطفاً از کیفیت و وضوح سند مطمئن شوید.'
                ];
            }
        } else {
            $totalConsumption = (float) ($data['all_mid_use'] ?? 0)
                + (float) ($data['all_pik_use'] ?? 0)
                + (float) ($data['all_low_use'] ?? 0)
                + (float) ($data['all_friday_use'] ?? 0);

            if (empty($billId) && $totalConsumption == 0) {
                return [
                    'success' => false,
                    'message' => 'هیچ اطلاعاتی از صورتحساب در این تصویر یافت نشد. لطفاً از وضوح تصویر و مرتبط بودن سند مطمئن شوید.'
                ];
            }
        }

        // ۵. تطبیق مشترک صنعتی بر اساس شناسه قبض + جستجوی چندمرحله‌ای
        $customerId = null;
        $matchedCustomer = null;

        if (!empty($billId)) {
            // الف) تطبیق مستقیم دقیق
            $matchedCustomer = Customer::where('bill_identifier', $billId)->first();

            // ب) تطبیق بدون صفر ابتدایی و بدون فاصله‌ها
            if (!$matchedCustomer) {
                $trimmedId = ltrim($billId, '0');
                $matchedCustomer = Customer::whereRaw("TRIM(LEADING '0' FROM TRIM(bill_identifier)) = ?", [$trimmedId])->first();
            }

            // ج) تطبیق ۱۲ رقمی در صورت ۱۳ رقمی بودن استخراج (برش رقم کنترل انتهایی)
            if (!$matchedCustomer && strlen($billId) === 13) {
                $twelveDigit = substr($billId, 0, 12);
                $matchedCustomer = Customer::where('bill_identifier', $twelveDigit)->first();
            }

            // د) تطبیق معکوس (اگر در دیتابیس ۱۳ رقمی است و استخراج ۱۲ رقمی شده)
            if (!$matchedCustomer && strlen($billId) === 12) {
                $matchedCustomer = Customer::where('bill_identifier', 'LIKE', $billId . '%')->first();
            }

            // ه) اگر شناسه طولانی و دارای ارقام نامربوط بود
            if (!$matchedCustomer && strlen($billId) > 13) {
                $candidateRight = substr($billId, -13);
                $candidateLeft  = substr($billId, 0, 13);
                $matchedCustomer = Customer::where('bill_identifier', $candidateRight)
                    ->orWhere('bill_identifier', $candidateLeft)
                    ->first();
                if ($matchedCustomer) {
                    $billId = $matchedCustomer->bill_identifier;
                }
            }

            $customerId = $matchedCustomer?->id;

            Log::info(static::class . " Bill Identifier Match Audit:", [
                'raw_from_ai'        => $rawBillId,
                'normalized_id'      => $billId,
                'customer_found_id'  => $customerId,
                'customer_name'      => $matchedCustomer?->name,
                'db_bill_identifier' => $matchedCustomer?->bill_identifier,
            ]);
        } else {
            Log::warning(static::class . " Bill Identifier is EMPTY in AI payload!");
        }

        // ۶. استخراج و تطبیق هوشمند دوره صورتحساب (سال و ماه)
        $year  = $this->parseYear($data['year'] ?? null);
        $month = $this->parseMonth($data['month'] ?? null);

        $periodId = null;
        if ($year && $month) {
            $period = Period::where('year', $year)->where('month', $month)->first();
            $periodId = $period?->id;
        }

        // ۷. پالایش، تمیزکاری دقیق ارقام و نگاشت نوع خریدها
        $rawPurchases = $data['purchases'] ?? $data['contracts'] ?? [];
        if (!empty($rawPurchases) && is_array($rawPurchases)) {
            $filteredPurchases = [];

            foreach ($rawPurchases as $purchase) {
                $title = trim((string) ($purchase['title'] ?? $purchase['description'] ?? ''));

                if (
                    str_contains($title, 'نیابت') ||
                    str_contains($title, 'تامین شده توسط شرکت') ||
                    str_contains($title, 'تأمین شده') ||
                    str_contains($title, 'مصرف کل') ||
                    str_contains($title, 'کل مصرف')
                ) {
                    continue;
                }

                $midUsage    = (float) $this->cleanNumber($purchase['mid_usage'] ?? $purchase['mid_use'] ?? $purchase['all_mid_use'] ?? 0);
                $peakUsage   = (float) $this->cleanNumber($purchase['peak_usage'] ?? $purchase['peak_use'] ?? $purchase['all_pik_use'] ?? $purchase['all_peak_use'] ?? 0);
                $lowUsage    = (float) $this->cleanNumber($purchase['low_usage'] ?? $purchase['low_use'] ?? $purchase['all_low_use'] ?? 0);
                $fridayUsage = (float) $this->cleanNumber($purchase['friday_usage'] ?? $purchase['friday_use'] ?? $purchase['all_friday_use'] ?? 0);

                $sumUsage = $midUsage + $peakUsage + $lowUsage + $fridayUsage;

                if (isset($purchase['column_total']) && abs($sumUsage - (float) $purchase['column_total']) > 1) {
                    $qualityWarnings[] = "جمع بازه‌های خرید «{$title}» با جمع چاپی آن تطابق ندارد. این خرید را دستی بررسی و وارد کنید.";
                    continue;
                }

                if ($sumUsage <= 0) {
                    continue;
                }

                $type = match (true) {
                    str_contains($title, 'جهش تولید') => Purchase::TYPE_GREEN_BOURSE,
                    str_contains($title, 'ماده ۱۶')
                    || str_contains($title, 'ماده 16')
                    || str_contains($title, 'ماده۱۶')
                    || str_contains($title, 'ماده16')
                    || str_contains($title, 'تابلوی سبز')
                    || str_contains($title, 'تابلو سبز')
                    || (str_contains($title, 'بورس') && (str_contains($title, 'سبز') || str_contains($title, 'تجدیدپذیر')))
                    => Purchase::TYPE_GREEN_BOURSE,

                    str_contains($title, 'غیر تحت مالکیت') || str_contains($title, 'غیر مالکیت')
                    => Purchase::TYPE_RENEWABLE_NON_OWNED,

                    str_contains($title, 'تحت مالکیت') || str_contains($title, 'احداث') || str_contains($title, 'سرمایه‌گذار')
                    => Purchase::TYPE_RENEWABLE_INVESTOR,

                    str_contains($title, 'دوجانبه') || str_contains($title, 'دو جانبه')
                    => Purchase::TYPE_BILATERAL,

                    str_contains($title, 'قطع')
                    => Purchase::TYPE_CUT_IMMUNE,

                    str_contains($title, 'صرفه') || str_contains($title, 'گواهی')
                    => Purchase::TYPE_SAVING_CERTIFICATE,

                    str_contains($title, 'آزاد')
                    => Purchase::TYPE_FREE_BOARD,

                    str_contains($title, 'تضمینی')
                    => Purchase::TYPE_GUARANTEED,

                    str_contains($title, 'مقیاس کوچک') || str_contains($title, 'DG')
                    => Purchase::TYPE_SMALL_SCALE,

                    str_contains($title, 'بورس')
                    => Purchase::TYPE_BOURSE,

                    default => (int) ($purchase['type'] ?? Purchase::TYPE_BILATERAL),
                };

                $filteredPurchases[] = [
                    'type'         => $type,
                    'title'        => $title,
                    'description'  => $title,
                    'mid_usage'    => $midUsage,
                    'peak_usage'   => $peakUsage,
                    'low_usage'    => $lowUsage,
                    'friday_usage' => $fridayUsage,
                    'mid_rate'     => (float) $this->cleanNumber($purchase['mid_rate'] ?? 0),
                    'peak_rate'    => (float) $this->cleanNumber($purchase['peak_rate'] ?? 0),
                    'low_rate'     => (float) $this->cleanNumber($purchase['low_rate'] ?? 0),
                    'friday_rate'  => (float) $this->cleanNumber($purchase['friday_rate'] ?? 0),
                ];
            }

            $data['purchases'] = $filteredPurchases;
        } else {
            $data['purchases'] = [];
        }

        Log::info(static::class . " Match Result: Customer ID=[{$customerId}], Year=[{$year}], Month=[{$month}] => Period ID=[{$periodId}], Structure=[{$structureType}], Purchases Count=[" . count($data['purchases']) . "]");

        return [
            'success'           => true,
            'customer_id'       => $customerId,
            'period_id'         => $periodId,
            'billing_structure' => $structureType,
            'bill_type'         => $billType,
            'extracted_year'    => $year,
            'extracted_month'   => $month,
            'quality_warnings'  => $qualityWarnings,
            'data'              => $data
        ];
    }

    /**
     * کنترل‌های غیرتغییردهنده و هشدارهای مغایرت ارقام
     */
    protected function qualityWarnings(array $data, string $billType): array
    {
        $warnings = [];

        if ($billType === 'transit') {
            $required = [
                'شناسه قبض' => $data['bill_identifier'] ?? null,
                'سال صورتحساب' => $data['year'] ?? null,
                'ماه صورتحساب' => $data['month'] ?? null,
                'نرخ ترانزیت' => $data['transit_data']['transit_rate'] ?? null,
                'مبلغ پایه ترانزیت' => $data['transit_data']['transit_base_price'] ?? null,
                'مالیات ترانزیت' => $data['transit_data']['transit_tax'] ?? null,
                'بدهی ترانزیت' => $data['transit_data']['transit_debt'] ?? null,
                'تعدیلات ترانزیت' => $data['transit_data']['transit_adjustment'] ?? null,
                'مبلغ قابل پرداخت ترانزیت' => $data['transit_data']['transit_total_payable'] ?? null,
            ];
        } else {
            $required = [
                'شناسه قبض' => $data['bill_identifier'] ?? null,
                'سال صورتحساب' => $data['year'] ?? null,
                'ماه صورتحساب' => $data['month'] ?? null,
                'قدرت قراردادی' => $data['contract_power'] ?? null,
                'قدرت مصرفی' => $data['use_power'] ?? null,
                'مصرف میان‌بار' => $data['all_mid_use'] ?? null,
                'مصرف اوج‌بار' => $data['all_pik_use'] ?? $data['all_peak_use'] ?? null,
                'مصرف کم‌بار' => $data['all_low_use'] ?? null,
                'بدهی قبلی' => $data['debt'] ?? null,
                'مالیات بر ارزش افزوده دوره جاری' => $data['official_financials']['tax'] ?? null,
                'مبلغ جاری' => $data['official_financials']['current_total'] ?? null,
                'مبلغ قابل پرداخت' => $data['official_financials']['total_payable'] ?? null,
            ];

            if ($billType === 'unified' && empty($data['official_financials']['transit_cost'])) {
                $warnings[] = 'صورتحساب به عنوان قبض واحد تشخیص داده شد اما ردیف هزینه ترانزیت در اقلام مالی خالی است.';
            }
        }

        if (($billType === 'energy' || $billType === 'unified') && !array_key_exists('purchases', $data)) {
            $warnings[] = 'فهرست خریدها در پاسخ مدل مشخص نشده است؛ جدول خریدهای قبض را دستی بررسی کنید.';
        }

        foreach ($required as $label => $value) {
            if ($value === null || $value === '') {
                $warnings[] = "مقدار «{$label}» خوانده نشد؛ پیش از ثبت آن را با قبض تطبیق دهید.";
            }
        }

        if ($billType === 'transit') {
            $td = $data['transit_data'] ?? [];
            $parts = [
                $td['transit_base_price'] ?? null,
                $td['transit_tax'] ?? null,
                $td['transit_debt'] ?? null,
                $td['transit_adjustment'] ?? null,
                $data['transit_price_adjustment'] ?? 0,
            ];
            $payable = $td['transit_total_payable'] ?? null;
            if ($payable !== null && !in_array(null, $parts, true)) {
                $sum = array_sum(array_map(fn ($value) => (float) $this->cleanNumber($value), $parts));
                $amount = (float) $this->cleanNumber($payable);
                if (abs($sum - $amount) > max(1000, abs($amount) * 0.005)) {
                    $warnings[] = 'جمع مبلغ پایه، مالیات، بدهی و تعدیلات ترانزیت با مبلغ قابل پرداخت هم‌خوان نیست.';
                }
            }
        } else {
            $fin = $data['official_financials'] ?? [];
            $current = $fin['current_total'] ?? null;
            $debt = $data['debt'] ?? null;
            $payable = $fin['total_payable'] ?? null;
            if ($current !== null && $debt !== null && $payable !== null) {
                $sum = (float) $this->cleanNumber($current) + (float) $this->cleanNumber($debt);
                if ($billType === 'unified') {
                    $sum += $this->cleanNumber($data['transit_debt'] ?? null);
                }
                $amount = (float) $this->cleanNumber($payable);
                if (abs($sum - $amount) > max(1000, abs($amount) * 0.005)) {
                    $warnings[] = 'جمع مبلغ جاری و بدهی قبلی با مبلغ قابل پرداخت صورتحساب هم‌خوان نیست.';
                }
            }
        }

        return array_values(array_unique($warnings));
    }

    /**
     * ممیزی مقادیر استخراج‌شده و تصحیح تراز ریاضی (Cross-Validation)
     */
    protected function auditAndCrossCheckData(array $data, string $billType): array
    {
        if ($billType !== 'transit') {
            $fin = $data['official_financials'] ?? [];
            $check = $data['current_vat_check'] ?? [];
            $subtotal = $check['period_subtotal'] ?? null;
            $printedVat = $check['printed_vat'] ?? null;
            $otherAmounts = $check['other_amounts'] ?? null;
            $total = $fin['current_total'] ?? null;
            // Only confirm a printed VAT amount against a complete current-period summary.
            if (is_numeric($subtotal) && is_numeric($total) && is_array($otherAmounts)
                && count(array_filter($otherAmounts, 'is_numeric')) === count($otherAmounts)) {
                $remainder = $total - $subtotal - array_sum($otherAmounts);
                if (is_numeric($printedVat) && abs($remainder - $printedVat) <= 1) {
                    $fin['tax'] = $printedVat;
                } elseif (is_numeric($fin['tax'] ?? null) && abs($remainder - $fin['tax']) > 1) {
                    $fin['tax'] = null;
                }
            }
            if (array_key_exists('tax', $fin)) {
                $data['official_financials']['tax'] = $data['tax'] = $fin['tax'];
            }
            unset($data['current_vat_check']);
        }
        foreach (['energy_price', 'renewable_price'] as $field) {
            $check = $data[$field . '_check'] ?? [];
            $amounts = $check['amounts'] ?? null;
            $total = $check['printed_total'] ?? null;
            if ($billType !== 'transit' && is_array($amounts) && count($amounts) >= 2
                && count($amounts) <= 4 && count(array_filter($amounts, 'is_numeric')) === count($amounts)
                && is_numeric($total) && abs(array_sum($amounts) - $total) <= 1) {
                $data['official_financials'][$field] = $total;
                // Some providers also return a top-level field which the form merges last.
                $data[$field] = $total;
            }
        }
        return $data;
    }

    /**
     * تبدیل ارقام و حفظ کامل ماهیت متن‌ها و بولین‌ها
     */
    protected function cleanDataRecursive(mixed $data, ?string $parentKey = null): mixed
    {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->cleanDataRecursive($value, (string) $key);
            }
            return $data;
        }

        if (is_bool($data)) {
            return $data;
        }

        $textKeys = [
            'title', 'description', 'invalid_reason', 'bill_number', 'meter_number',
            'bill_identifier', 'bill_serial', 'bill_type'
        ];

        if (in_array($parentKey, $textKeys, true)) {
            return is_string($data) ? trim($this->faToEnDigits($data)) : $data;
        }

        if (is_string($data) || is_numeric($data)) {
            return $this->cleanNumber($data);
        }

        return $data;
    }

    /**
     * پاک‌سازی ارقام با پشتیبانی کامل از اعداد منفی، پرانتز بستانکاری و اعشار
     */
    protected function cleanNumber(mixed $value): float|int
    {
        if (is_null($value) || $value === '' || is_bool($value)) {
            return 0;
        }

        $str = str_replace('٫', '.', trim($this->faToEnDigits((string) $value)));
        $isNegative = str_contains($str, '-') || str_contains($str, '−') || (str_starts_with($str, '(') && str_ends_with($str, ')'));

        $clean = preg_replace('/[^\d\.]/', '', $str);

        if ($clean === '' || !is_numeric($clean)) {
            return 0;
        }

        $number = str_contains($clean, '.') ? (float) $clean : (int) $clean;
        return $isNegative ? (-1 * abs($number)) : $number;
    }

    /**
     * نرمال‌سازی شناسه قبض به صورت رشته انگلیسی خالص (حفظ صفر ابتدایی)
     */
    protected function normalizeIdentifier(mixed $value): string
    {
        $en = $this->faToEnDigits((string) $value);
        return preg_replace('/[^\d]/', '', $en);
    }

    /**
     * تبدیل ارقام فارسی و عربی به انگلیسی
     */
    protected function faToEnDigits(string $str): string
    {
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($fa, $en, $str);
    }

    /**
     * استخراج سال ۴ رقمی شمسی
     */
    protected function parseYear(mixed $year): ?int
    {
        if (!$year) return null;

        $str = $this->faToEnDigits((string) $year);
        if (preg_match('/(140\d|139\d)/', $str, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * استخراج شماره ماه از رشته یا نام ماه
     */
    protected function parseMonth(mixed $month): ?int
    {
        if (!$month) return null;

        $monthStr = trim($this->faToEnDigits((string) $month));

        if (is_numeric($monthStr)) {
            $m = (int) $monthStr;
            return ($m >= 1 && $m <= 12) ? $m : null;
        }

        $persianMonths = [
            'فروردین' => 1, 'اردیبهشت' => 2, 'خرداد' => 3,
            'تیر' => 4, 'مرداد' => 5, 'شهریور' => 6,
            'مهر' => 7, 'آبان' => 8, 'آذر' => 9,
            'دی' => 10, 'بهمن' => 11, 'اسفند' => 12
        ];

        foreach ($persianMonths as $name => $num) {
            if (str_contains($monthStr, $name)) {
                return $num;
            }
        }

        return null;
    }

    /**
     * پرامپت استخراج داده‌ها و اعتبارسنجی صورتحساب بر پایه لنگرهای معنایی
     */
    protected function getSystemPrompt(string $billType = 'energy'): string
    {
        if ($billType === 'transit') {
            return <<<PROMPT
شما یک سیستم حسابرسی و ممیزی فوق‌دقیق برای تحلیل «صورتحساب حق‌العمل عبور (ترانزیت) برق» در شبکه برق ایران هستید.
خروجی شما باید منحصراً یک شیء استاندارد JSON مطابق ساختار زیر باشد و هیچ متن مقدمه یا موخره‌ای نباید در خروجی درج شود:
اگر مقدار در سند واقعاً صفر است عدد 0 برگردانید؛ اگر ناخوانا، غایب یا نامطمئن است null برگردانید. تمام اعداد باید بدون کاما و به صورت عدد خام برگردانده شوند.

راهنمای استخراج فیلدهای صورتحساب ترانزیت:
۱. bill_number: شماره یا سریال صورتحساب ترانزیت.
۲. transit_kwh: کل حجم انرژی اکتیو ترانزیت‌شده (کیلووات‌ساعت).
۳. transit_rate: نرخ مصوب حق‌العمل عبور (ریال/kWh).
۴. transit_base_price: بهای خالص ترانزیت قبل از مالیات.
۵. transit_tax: مالیات و عوارض ترانزیت (۱۰٪).
۶. transit_debt: بدهی قبلی ترانزیت (ریال، بستانکاری با علامت منفی).
۷. transit_price_adjustment در سطح اصلی پاسخ: مبلغ چاپی ردیف «تعدیل بهای برق» یا «تعدیل بهای ترانزیت» برای ورود اطلاعات مصرف ترانزیت. transit_data.transit_adjustment: مبلغ ردیف جداگانه «تعدیلات» فاکتور. هر ردیف را با علامت خودش بخوانید. اگر فقط یکی چاپ شده است دیگری null است. «جمع تعدیلات» و «خالص تعدیل» منبع تعدیل بهای برق نیستند.
۸. transit_total_payable: مبلغ کل قابل پرداخت فاکتور ترانزیت (ریال).

ساختار JSON الزامی خروجی:
{
  "is_valid_bill": true,
  "invalid_reason": null,
  "billing_structure_type": 1,
  "bill_type": "transit",
  "bill_identifier": "شناسه قبض یا شناسه پرداخت فاکتور",
  "transit_price_adjustment": null,
  "year": null,
  "month": null,
  "transit_data": {
    "bill_number": "شماره صورتحساب ترانزیت",
    "transit_kwh": null,
    "transit_rate": null,
    "transit_base_price": null,
    "transit_tax": null,
    "transit_debt": null,
    "transit_adjustment": null,
    "transit_total_payable": null
  }
}
PROMPT;
        }

        return <<<PROMPT
شما یک ممیز و تحلیل‌گر ارشد قبوض و صورتحساب‌های برق صنعتی (برق منطقه‌ای و توزیع نیروی برق) در ایران هستید.
وظیفه شما استخراج مو به مو و فوق‌دقیق فیلدها از تصویر سند و تشخیص ساختار صدور صورتحساب است.
خروجی باید صرفاً یک شیء JSON استاندارد بدون تگ‌های Markdown باشد. اگر مقداری در سند صفر است 0 و اگر غایب یا ناخواناست null بگذارید.

قوانین تشخیص معماری صدور صورتحساب (بسیار مهم):
۱. حالت مجزا (billing_structure_type = 1):
   - سند صرفاً صورتحساب انرژی است و هیچ ردیفی تحت عنوان ترانزیت یا عبور شبکه در جدول اقلام مالی آن وجود ندارد.
۲. حالت واحد تجمیعی (billing_structure_type = 2):
   - در جدول اقلام مالی یا بهای خدمات این قبض، سطری با عنوان «هزینه ترانزیت»، «حق‌العمل ترانزیت»، «عبور شبکه» یا «نرخ ترانزیت» درج شده است.
   - در این صورت، مقدار این ردیف را در official_financials.transit_cost و نرخ آن را در official_financials.transit_rate قرار دهید و billing_structure_type را برابر 2 بگذارید.

در قبض واحد، مانده قبلی ترانزیت را فقط اگر جداگانه مشخص است در transit_debt بیاورید (بستانکاری منفی). debt مانده قبلی پس از کسر همین سهم است. اگر فقط مانده کل درج شده، کل را در debt قرار دهید و transit_debt را null بگذارید.

قوانین استخراج اطلاعات پایه:
۱. شناسه قبض (bill_identifier): دقیقاً عدد درج‌شده در کادر «شناسه قبض» در بالای قبض (مثلاً ۱۲۶۹۸۳۸۲۱۲۰۲۹).
۲. مصرف کل کنتور (Active Energy): ارقام all_mid_use، all_pik_use و all_low_use را منحصراً از سطر یا ستون «مصرف کل» بردارید.
۳. توان و دیماند: contract_power (قدرت قراردادی kW) و use_power (ماکزیمم دیماند مصرفی kW).
۴. دو ردیف مستقل را با علامت چاپ‌شده بخوانید:
   - energy_price_adjustment برای ورود اطلاعات مصرف انرژی: مبلغ دقیق مقابل «تعدیل بهای برق» در اقلام دوره جاری (معمولاً پس از «بهای برق دوره»). در قبض واحد، transit_price_adjustment فقط مبلغ تعدیل بهای برق مربوط به ترانزیت است، اگر جداگانه چاپ شده باشد.
   - adjustment برای اقلام رسمی قبض انرژی: مبلغ مقابل «تعدیلات» در خلاصه نهایی صورتحساب. transit_adjustment مخصوص «تعدیلات» رسمی ترانزیت است. مبلغ «جمع تعدیلات» یا «خالص تعدیل» را جای تعدیل بهای برق قرار ندهید. اگر یکی از ردیف‌ها غایب یا ناخوانا است همان فیلد را null بگذارید؛ صفر چاپی را 0 نگه دارید و هیچ مبلغی را بین این فیلدها کپی نکنید.
۵. خریدها (purchases): تنها منبع مقدار خرید، جدول تفکیک مصرف و خرید دوره جاری است. جدول را با مفهوم سربرگ، واحد kWh و بازه‌های مصرف پیدا کنید. شماره صفحه، ترتیب ستون‌ها، واژه‌بندی و افقی یا عمودی بودن جدول ثابت نیست. مقدار هر خرید را از تقاطع عنوان همان خرید و بازه مربوطه بردارید. در صورت نبود جدول یا نامشخص بودن عنوان، از قسمت‌های دیگر قبض عدد جایگزین نکنید و purchases را برای خرید احرازنشده خالی بگذارید.

برای energy_price جمع ریالی ستون «بهای انرژی تأمین‌شده» یا عنوان هم‌معنی در همان جدول بازه‌های مصرف را بخوانید. اگر شناسایی نشد null برگردانید. برای کنترل مستقل، مبالغ ریالی ستون «بهای انرژی تأمین‌شده» در جدول بازه‌های مصرف و جمع چاپی همان ستون را در energy_price_check قرار دهید. فقط بازه‌های موجود را بیاورید. اگر جدول کامل خوانا نیست amounts را null بگذارید. مقادیر جدول معوقات ماده ۳، تعدیلات، سوابق، نرخ و کیلووات‌ساعت متعلق به این ستون نیستند.
برای renewable_price مبلغ ریالی ردیف «مابه‌التفاوت ماده ۱۶ جهش تولید» را در اقلام مالی دوره بخوانید. برای کنترل مستقل، ارقام ستون «مبلغ ریال» بازه‌ها و جمع چاپی همان ستون در جدول تفصیلی ماده ۱۶ را در renewable_price_check بگذارید. اگر ردیف اصلی ناخواناست null بدهید. مقدار خرید، تولید یا مصرف بر حسب kWh را به جای مبلغ وارد نکنید.
برای reactive_price از ردیف بهای انرژی راکتیو استفاده کنید. صفر چاپ‌شده را حفظ کنید.
برای official_financials.tax و official_financials.charge ابتدا خلاصه اقلام مالی دوره جاری را با عنوان ردیف‌ها پیدا کنید. در قبضی که ردیف‌های «بهای برق دوره» و «بهای صورتحساب دوره جاری» دارد، مالیات و عوارض این دوره را بین این دو ردیف بخوانید. محل جدول در صفحه ممکن است تغییر کند.
مبلغ ریالی روبه‌روی «مالیات بر ارزش افزوده» را در tax و مبلغ ریالی روبه‌روی «عوارض برق» را در charge قرار دهید. جدول‌های «معوقات ماده ۳ قانون مانع‌زدایی»، «تعدیلات» و سوابق دوره‌های گذشته را برای این دو فیلد کنار بگذارید، حتی اگر عنوان مالیات یا عوارض در آن‌ها تکرار شده باشد.
برای current_vat_check کادر خلاصه دوره جاری را دوباره بخوانید. در period_subtotal مبلغ «بهای برق دوره» و در printed_vat مبلغ دقیق هم‌سطر «مالیات بر ارزش افزوده» در همان کادر را ثبت کنید. در other_amounts تمام مبالغ بین «بهای برق دوره» و «بهای صورتحساب دوره جاری» به جز خود مالیات را با علامت چاپ‌شده بیاورید (مانند تعدیل بهای برق، بیمه، جریمه، عوارض برق و وجه التزام). دو ردیف مرزی را وارد آرایه نکنید. اگر همه ردیف‌های این فاصله خوانا نیستند یا چنین کادری وجود ندارد، other_amounts را null بگذارید. current_total همان «بهای صورتحساب دوره جاری» است. هیچ مبلغی را از تفاضل جمع‌ها حدس نزنید.
هر فیلد را مستقل بخوانید. صفر چاپ‌شده را 0 ثبت کنید. اگر ردیف همان قلم در خلاصه دوره جاری پیدا نشد یا مبلغش خوانا نبود، همان فیلد را null بگذارید. مبلغ را از روی درصد یا ردیف دیگری محاسبه نکنید.
در purchases عنوان چاپی ستون را عیناً در title ثبت کنید. خرید سبز و خرید ماده ۱۶ یک قلم است. خرید تحت مالکیت و غیر تحت مالکیت ستون‌های مستقل‌اند. هر ستون را از سربرگ تا ارقام بازه‌ها دنبال کنید و جمع را با مجموع چاپی همان ستون کنترل کنید. مقدار خرید از جدول تفصیلی ماده ۱۶، سوابق، جدول دیماند بر حسب kW یا ستون تأمین شرکت برداشت نشود. برای هر خرید، مجموع چاپی همان ستون را در column_total بیاورید و اگر چاپ نشده null بگذارید.

کدهای نوع قرارداد در purchases:
- دوجانبه: 1 | بورس انرژی عادی: 2 | بورس سبز / ماده ۱۶: 3 | تجدیدپذیر مالکیت سرمایه‌گذار: 4 | تجدیدپذیر غیر مالکیت: 5 | تابلوی آزاد: 6 | تضمینی: 7 | مقیاس کوچک: 8 | قطع‌نشو: 9 | گواهی صرفه‌جویی: 10

ساختار JSON الزامی خروجی:
{
  "is_valid_bill": true,
  "invalid_reason": null,
  "billing_structure_type": 1,
  "bill_type": "energy",
  "bill_identifier": "شناسه قبض عددی دقیق",
  "bill_serial": "شماره صورتحساب یا سریال",
  "meter_number": "شماره بدنه یا سریال کنتور",
  "year": null,
  "month": null,
  "contract_power": null,
  "use_power": null,
  "all_mid_use": null,
  "all_pik_use": null,
  "all_low_use": null,
  "all_friday_use": null,
  "reactive_use": null,
  "debt": null,
  "transit_debt": null,
  "adjustment": null,
  "transit_adjustment": null,
  "energy_price_adjustment": null,
  "transit_price_adjustment": null,
  "renewable_price_check": {"amounts": null, "printed_total": null},
  "energy_price_check": {"amounts": null, "printed_total": null},
  "current_vat_check": {"period_subtotal": null, "printed_vat": null, "other_amounts": null},
  "adjustment_type": 1,
  "purchases": [
    {
      "type": 2,
      "title": "انرژی خریداری شده از بورس",
      "column_total": null,
      "mid_usage": null,
      "peak_usage": null,
      "low_usage": null,
      "friday_usage": null,
      "mid_rate": null,
      "peak_rate": null,
      "low_rate": null,
      "friday_rate": null,
      "description": "خرید از بورس انرژی"
    }
  ],
  "official_financials": {
    "bill_number": "شماره صورتحساب",
    "energy_price": null,
    "difference_price": null,
    "renewable_price": null,
    "fuel_price": null,
    "transit_cost": null,
    "transit_rate": null,
    "abonman": null,
    "reactive_price": null,
    "abuse_power_price": null,
    "tax": null,
    "charge": null,
    "unused_deduction": null,
    "current_total": null,
    "total_payable": null
  }
}
PROMPT;
    }

    /**
     * اعتبارسنجی و اصلاح شناسه قبض برق توانیر بر اساس الگوریتم ماژول ۱۱
     */
    protected function fixAndValidateBillIdentifier(?string $billId): ?string
    {
        if (empty($billId)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $billId);
        if (empty($digits)) {
            return null;
        }

        if (strlen($digits) > 13) {
            $candidate = substr($digits, 0, 13);
            if ($this->isValidTavanirCheckDigit($candidate)) {
                return $candidate;
            }
            $digits = substr($digits, -13);
        }

        if (strlen($digits) === 12) {
            $checkDigit = $this->calculateTavanirCheckDigit($digits);
            return $digits . $checkDigit;
        }

        if (strlen($digits) === 13) {
            $base = substr($digits, 0, 12);
            $expectedCheckDigit = $this->calculateTavanirCheckDigit($base);
            return $base . $expectedCheckDigit;
        }

        return $digits;
    }

    /**
     * محاسبه رقم کنترل شناسه قبض با الگوریتم Modulo-11 توانیر
     */
    protected function calculateTavanirCheckDigit(string $base12): int
    {
        $weights = [2, 3, 4, 5, 6, 7];
        $sum = 0;
        $len = strlen($base12);

        for ($i = $len - 1, $w = 0; $i >= 0; $i--, $w++) {
            $weight = $weights[$w % count($weights)];
            $sum += ((int) $base12[$i]) * $weight;
        }

        $remainder = $sum % 11;
        if ($remainder === 0 || $remainder === 1) {
            return 0;
        }

        return 11 - $remainder;
    }

    /**
     * بررسی صحت رقم کنترل ۱۳ رقمی
     */
    protected function isValidTavanirCheckDigit(string $bill13): bool
    {
        if (strlen($bill13) !== 13) {
            return false;
        }

        $base = substr($bill13, 0, 12);
        $actualCheck = (int) substr($bill13, -1);
        return $this->calculateTavanirCheckDigit($base) === $actualCheck;
    }
}
