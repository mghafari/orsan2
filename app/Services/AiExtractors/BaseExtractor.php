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
        $billType = $requestedBillType;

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

        $qualityWarnings = $this->qualityWarnings($data, $billType);

        // نوع سند را از نوع انتخاب‌شده در فرم بگیریم؛ پاسخ مدل نباید مسیر پردازش را عوض کند.
        $data['bill_type'] = $billType;

        // ۲. پاک‌سازی ارقام
        $data = $this->cleanDataRecursive($data);
        $data = $this->auditAndCrossCheckData($data, $billType);

        // ۳. بررسی گاردریل ثانویه بر اساس نوع صورتحساب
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

        // ۴. تطبیق مشترک صنعتی بر اساس شناسه قبض + جستجوی چندمرحله‌ای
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

            // ه) اگر شناسه طولانی و دارای ارقام نامربوط بود، استخراج بخش ۱۳ رقمی انتها یا ابتدا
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

        // ۵. استخراج و تطبیق هوشمند دوره صورتحساب (سال و ماه)
        $year  = $this->parseYear($data['year'] ?? null);
        $month = $this->parseMonth($data['month'] ?? null);

        $periodId = null;
        if ($year && $month) {
            $period = Period::where('year', $year)->where('month', $month)->first();
            $periodId = $period?->id;
        }

        // ۶. پالایش، تمیزکاری دقیق ارقام و نگاشت نوع خریدها
        $rawPurchases = $data['purchases'] ?? $data['contracts'] ?? [];
        if (!empty($rawPurchases) && is_array($rawPurchases)) {
            $filteredPurchases = [];

            foreach ($rawPurchases as $purchase) {
                $title = trim((string) ($purchase['title'] ?? $purchase['description'] ?? ''));

                // حذف ردیف‌هایی که در واقع خرید نیستند (مثل سطر نیابت یا مصرف کل)
                if (
                    str_contains($title, 'نیابت') ||
                    str_contains($title, 'تامین شده توسط شرکت') ||
                    str_contains($title, 'تأمین شده') ||
                    str_contains($title, 'مصرف کل') ||
                    str_contains($title, 'کل مصرف')
                ) {
                    continue;
                }

                // استخراج و تبدیل امن ارقام با پوشش تمام ساختارهای کلید
                $midUsage = (float) $this->cleanNumber($purchase['mid_usage'] ?? $purchase['mid_use'] ?? $purchase['all_mid_use'] ?? 0);
                $peakUsage = (float) $this->cleanNumber($purchase['peak_usage'] ?? $purchase['peak_use'] ?? $purchase['all_pik_use'] ?? $purchase['all_peak_use'] ?? 0);
                $lowUsage = (float) $this->cleanNumber($purchase['low_usage'] ?? $purchase['low_use'] ?? $purchase['all_low_use'] ?? 0);
                $fridayUsage = (float) $this->cleanNumber($purchase['friday_usage'] ?? $purchase['friday_use'] ?? $purchase['all_friday_use'] ?? 0);

                $sumUsage = $midUsage + $peakUsage + $lowUsage + $fridayUsage;

                // فقط ردیف‌های کاملاً تهی بدون عنوان و بدون رقم حذف می‌شوند
                if ($sumUsage <= 0 && empty($title)) {
                    continue;
                }

                $type = match (true) {
                    // ۱. تفکیک قطعی بورس سبز با کلیدواژه‌های تابلوی سبز و ماده ۱۶ (کد ۳)
                    str_contains($title, 'ماده ۱۶')
                    || str_contains($title, 'ماده 16')
                    || str_contains($title, 'ماده۱۶')
                    || str_contains($title, 'ماده16')
                    || str_contains($title, 'تابلوی سبز')
                    || str_contains($title, 'تابلو سبز')
                    || (str_contains($title, 'بورس') && (str_contains($title, 'سبز') || str_contains($title, 'تجدیدپذیر')))
                    => Purchase::TYPE_GREEN_BOURSE, // ۳

                    // ۲. انرژی تجدیدپذیر غیر تحت مالکیت (کد ۵)
                    str_contains($title, 'غیر تحت مالکیت') || str_contains($title, 'غیر مالکیت')
                    => Purchase::TYPE_RENEWABLE_NON_OWNED, // ۵

                    // ۳. انرژی تجدیدپذیر تحت مالکیت سرمایه‌گذار (کد ۴)
                    str_contains($title, 'تحت مالکیت') || str_contains($title, 'احداث') || str_contains($title, 'سرمایه‌گذار')
                    => Purchase::TYPE_RENEWABLE_INVESTOR, // ۴

                    // ۴. قرارداد دوجانبه (کد ۱)
                    str_contains($title, 'دوجانبه') || str_contains($title, 'دو جانبه')
                    => Purchase::TYPE_BILATERAL, // ۱

                    // ۵. طرح قطع‌نشو (کد ۹)
                    str_contains($title, 'قطع')
                    => Purchase::TYPE_CUT_IMMUNE, // ۹

                    // ۶. گواهی صرفه‌جویی (کد ۱۰)
                    str_contains($title, 'صرفه') || str_contains($title, 'گواهی')
                    => Purchase::TYPE_SAVING_CERTIFICATE, // ۱۰

                    // ۷. تابلوی برق آزاد (کد ۶)
                    str_contains($title, 'آزاد')
                    => Purchase::TYPE_FREE_BOARD, // ۶

                    // ۸. برق تضمینی (کد ۷)
                    str_contains($title, 'تضمینی')
                    => Purchase::TYPE_GUARANTEED, // ۷

                    // ۹. نیروگاه مقیاس کوچک (کد ۸)
                    str_contains($title, 'مقیاس کوچک') || str_contains($title, 'DG')
                    => Purchase::TYPE_SMALL_SCALE, // ۸

                    // ۱۰. بورس انرژی عادی/فیزیکی (کد ۲)
                    str_contains($title, 'بورس')
                    => Purchase::TYPE_BOURSE, // ۲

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

        Log::info(static::class . " Match Result: Customer ID=[{$customerId}], Year=[{$year}], Month=[{$month}] => Period ID=[{$periodId}], Purchases Count=[" . count($data['purchases']) . "]");

        return [
            'success'         => true,
            'customer_id'     => $customerId,
            'period_id'       => $periodId,
            'extracted_year'  => $year,
            'extracted_month' => $month,
            'quality_warnings' => $qualityWarnings,
            'data'            => $data
        ];
    }

    /**
     * کنترل‌های غیرتغییردهنده: اختلاف را گزارش می‌کنند و عدد مدل را اصلاح نمی‌کنند.
     */
    protected function qualityWarnings(array $data, string $billType): array
    {
        $warnings = [];
        $required = $billType === 'transit'
            ? [
                'شناسه قبض' => $data['bill_identifier'] ?? null,
                'سال صورتحساب' => $data['year'] ?? null,
                'ماه صورتحساب' => $data['month'] ?? null,
                'نرخ ترانزیت' => $data['transit_data']['transit_rate'] ?? null,
                'مبلغ پایه ترانزیت' => $data['transit_data']['transit_base_price'] ?? null,
                'مالیات ترانزیت' => $data['transit_data']['transit_tax'] ?? null,
                'بدهی ترانزیت' => $data['transit_data']['transit_debt'] ?? null,
                'تعدیلات ترانزیت' => $data['transit_data']['transit_adjustment'] ?? null,
                'مبلغ قابل پرداخت ترانزیت' => $data['transit_data']['transit_total_payable'] ?? null,
            ]
            : [
                'شناسه قبض' => $data['bill_identifier'] ?? null,
                'سال صورتحساب' => $data['year'] ?? null,
                'ماه صورتحساب' => $data['month'] ?? null,
                'قدرت قراردادی' => $data['contract_power'] ?? null,
                'قدرت مصرفی' => $data['use_power'] ?? null,
                'مصرف میان‌بار' => $data['all_mid_use'] ?? null,
                'مصرف اوج‌بار' => $data['all_pik_use'] ?? $data['all_peak_use'] ?? null,
                'مصرف کم‌بار' => $data['all_low_use'] ?? null,
                'بدهی قبلی' => $data['debt'] ?? null,
                'مبلغ جاری' => $data['official_financials']['current_total'] ?? null,
                'مبلغ قابل پرداخت' => $data['official_financials']['total_payable'] ?? null,
            ];

        if ($billType === 'energy' && !array_key_exists('purchases', $data)) {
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
                $amount = (float) $this->cleanNumber($payable);
                if (abs($sum - $amount) > max(1000, abs($amount) * 0.005)) {
                    $warnings[] = 'جمع مبلغ جاری و بدهی قبلی با مبلغ قابل پرداخت صورتحساب هم‌خوان نیست.';
                }
            }
        }

        if (isset($data['bill_type']) && $data['bill_type'] !== $billType) {
            $warnings[] = 'نوع صورتحساب تشخیص‌داده‌شده با نوع انتخاب‌شده در فرم متفاوت است.';
        }

        return array_values(array_unique($warnings));
    }

    /**
     * ممیزی مقادیر استخراج‌شده و تصحیح تراز ریاضی (Cross-Validation)
     */
    protected function auditAndCrossCheckData(array $data, string $billType): array
    {
        // مبالغ ناقص را حدس نمی‌زنیم و ارقام استخراج‌شده را خودکار مقیاس نمی‌کنیم.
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

        // فیلدهای رشته‌ای متنی یا شناسه‌هایی که نباید عدد ریاضی شوند
        $textKeys = [
            'title', 'invalid_reason', 'bill_number', 'meter_number',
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

        $str = trim($this->faToEnDigits((string) $value));

        // تشخیص عدد منفی در حالت‌های مختلف: -500 یا 500- یا (500) یا خط تیره یونیکد
        $isNegative = str_contains($str, '-') || str_contains($str, '−') || (str_starts_with($str, '(') && str_ends_with($str, ')'));

        // حذف کاما، پرانتزها و کاراکترهای متفرقه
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
شما یک سیستم حسابرسی و ممیزی فوق‌دقیق برای تحلیل «صورتحساب حق‌العمل عبور (ترانزیت) برق» در شبکه برق ایران (شرکت مدیریت شبکه برق ایران و شرکت‌های برق منطقه‌ای/توزیع) هستید.
خروجی شما باید منحصراً یک شیء استاندارد JSON مطابق ساختار زیر باشد و هیچ متن مقدمه یا موخره‌ای نباید در خروجی درج شود:
اگر مقدار در سند واقعاً صفر است عدد 0 برگردانید؛ اگر ناخوانا، غایب یا نامطمئن است null برگردانید. برای پر کردن فیلد نامطمئن هرگز حدس نزنید. تمام اعداد باید بدون کاما و به صورت عدد خام برگردانده شوند.

راهنمای استخراج فیلدهای صورتحساب ترانزیت:
۱. bill_number: شماره یا سریال صورتحساب ترانزیت (معمولاً در کادر بالای فاکتور).
۲. transit_kwh: کل حجم انرژی اکتیو ترانزیت‌شده یا مشمول ترانزیت (کیلووات‌ساعت).
۳. transit_rate: نرخ مصوب حق‌العمل عبور (ترانزیت) به ازای هر کیلووات‌ساعت (ریال/kWh).
۴. transit_base_price: بهای خالص ترانزیت دوره جاری قبل از مالیات (حاصل ضرب حجم در نرخ ترانزیت).
۵. transit_tax: مالیات بر ارزش افزوده و عوارض قانونی مندرج در فاکتور ترانزیت (۱۰٪).
۶. transit_debt: بدهی قبلی، بستانکاری قبلی یا مانده حساب گذشته مندرج در فاکتور ترانزیت (ریال).
۷. transit_adjustment (بسیار حیاتی):
   - هرگونه سطر با عناوین: «تعدیلات»، «تعدیل دوره جاری»، «تعدیلات ترانزیت»، «بستانکاری تعدیل»، «بدهی تعدیل» یا مبالغ اصلاحیه فاکتور ترانزیت.
   - اگر مبلغ تعدیل بستانکاری یا دارای علامت منفی (-) است، آن را با علامت منفی (مثلاً 5000000-) ثبت کنید.
   - در صورت عدم وجود هرگونه سطر تعدیل، عدد 0 برگردانید.
۸. transit_total_payable: مبلغ نهایی و کل قابل پرداخت فاکتور ترانزیت (ریال).

ساختار JSON الزامی خروجی:
{
  "is_valid_bill": true,
  "invalid_reason": null,
  "bill_type": "transit",
  "bill_identifier": "شناسه قبض یا شناسه پرداخت فاکتور",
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
وظیفه شما استخراج مو به مو و فوق‌دقیق فیلدها از تصویر سند بدون هیچ‌گونه خطا، حدس زدن ارقام یا تولید توضیحات است. خروجی باید صرفاً یک شیء JSON استاندارد بدون تگ‌های Markdown باشد.
اگر مقدار در سند واقعاً صفر است عدد 0 برگردانید؛ اگر ناخوانا، غایب یا نامطمئن است null برگردانید. برای پر کردن فیلد نامطمئن هرگز حدس نزنید. تمام اعداد را بدون کاما و به صورت عدد خام استخراج کنید.

قوانین حیاتی استخراج اطلاعات پایه:
۱. شناسه قبض (bill_identifier):
- شناسه قبض دقیقاً عدد درج‌شده در کادر «شناسه قبض» در بالای قبض است (مثلاً ۱۲۶۹۸۳۸۲۱۲۰۲۹).
- هرگز شناسه قبض را با «شناسه واریز»، «شماره شبا»، «شماره پرونده» یا «شماره اشتراک» اشتباه نگیرید.

۲. ارقام مصرف کل کنتور (Active Energy):
- ارقام all_mid_use، all_pik_use و all_low_use را منحصراً از ستون یا سطر «مصرف کل» (کل مصرف اکتیو) بردارید.
- اگر برای جمعه رقمی درج نشده یا ستون جمعه وجود ندارد، all_friday_use را صفر (0) بگذارید.

۳. توان و دیماند:
- contract_power: قدرت قراردادی (kW).
- use_power: قدرت مصرفی یا ماکزیمم دیماند ثبتی کنتور (kW).

۴. تعدیلات و وضعیت شمول در مالیات:
- adjustment: مبلغ ریالی تعدیلات صورتحساب انرژی (در صورت منفی یا بستانکار بودن با علامت منفی قید شود).
- adjustment_type: اگر در متن یا توضیحات قبض قید شده که تعدیلات مشمول مالیات است یا قبل از مالیات محاسبه شده عدد 1، و اگر پس از مالیات و عوارض اضافه شده عدد 0 بگذارید (پیش‌فرض 1).

۵. قوانین استخراج جدول خریدها و معاملات (purchases) - بسیار حیاتی:
در قبوض برق منطقه‌ای و توزیع، جدول «مابه‌التفاوت اجرای مقررات» یا «معاملات خارج از بازار» معمولاً به دو شکل چاپ می‌شود:

حالت الف) جدول ستونی (بسیار رایج در شرکت‌های برق منطقه‌ای):
- ستون‌های جدول شامل انواع قرارداد است (مثلاً: «انرژی خریداری شده از بورس»، «خریدهای قانون جهش تولید / ماده ۱۶»، «انرژی خریداری شده از دو جانبه»، «انرژی تامین شده توسط شرکت»، «برق تضمینی» و...).
- سطرهای جدول شامل بازه‌های مصرفی است («میان‌باری»، «اوج‌بار»، «کم‌باری»).
- نحوه استخراج در این حالت:
  ۱. فقط ستون‌هایی را استخراج کنید که مربوط به خرید معامله واقعی هستند و جمع کل ارقام آن‌ها بزرگتر از صفر (> 0) است.
  ۲. به ازای هر ستون دارای مقدار، دقیقاً «یک آبجکت» در آرایه purchases بسازید.
  ۳. مقادیر سطرهای میان‌باری، اوج‌بار و کم‌باری همان ستون را در فیلدهای mid_usage، peak_usage و low_usage قرار دهید.
  ۴. ستون‌های «انرژی تامین شده توسط شرکت»، «مصرف کل»، «مصرف مشمول» یا ستون‌هایی که تمام سطرهای آن‌ها خالی/خط‌تیره است را هرگز به عنوان خرید استخراج نکنید.

حالت ب) جدول سطری:
- هر سطر یک قرارداد مجزا (دوجانبه، بورس و...) است و ستون‌ها شامل میان‌بار، اوج‌بار و کم‌بار هستند. در این حالت نیز هر سطر معامله معتبر یک آبجکت در purchases خواهد بود.

کدهای نوع قرارداد (type):
- خرید از بورس سبز / قانون جهش تولید دانش‌بنیان / ماده ۱۶ => عدد 3
- خرید از بورس انرژی عادی => عدد 2
- قرارداد دوجانبه => عدد 1
- انرژی تجدیدپذیر تحت مالکیت سرمایه‌گذار => عدد 4
- انرژی تجدیدپذیر غیر تحت مالکیت => عدد 5
- تابلوی برق آزاد => عدد 6
- برق تضمینی => عدد 7
- نیروگاه مقیاس کوچک => عدد 8
- طرح قطع‌نشو => عدد 9
- گواهی صرفه‌جویی => عدد 10

ساختار JSON الزامی خروجی:
{
  "is_valid_bill": true,
  "invalid_reason": null,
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
  "adjustment": null,
  "adjustment_type": 1,
  "purchases": [
    {
      "type": 2,
      "title": "انرژی خریداری شده از بورس",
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

        // ۱. حذف هرگونه کاراکتر غیرعددی
        $digits = preg_replace('/\D/', '', $billId);
        if (empty($digits)) {
            return null;
        }

        // ۲. اگر طول شناسه بیشتر از ۱۳ رقم بود، استخراج کاندیدای ۱۳ یا ۱۲ رقمی
        if (strlen($digits) > 13) {
            $candidate = substr($digits, 0, 13);
            if ($this->isValidTavanirCheckDigit($candidate)) {
                return $candidate;
            }
            $digits = substr($digits, -13);
        }

        // ۳. اگر ۱۲ رقم بود، محاسبه و الحاق رقم کنترل سیزدهم
        if (strlen($digits) === 12) {
            $checkDigit = $this->calculateTavanirCheckDigit($digits);
            return $digits . $checkDigit;
        }

        // ۴. اگر ۱۳ رقم بود و رقم کنترل همخوانی نداشت، اصلاح رقم کنترل پایانی
        if (strlen($digits) === 13) {
            $base = substr($digits, 0, 12);
            $expectedCheckDigit = $this->calculateTavanirCheckDigit($base);
            return $base . $expectedCheckDigit;
        }

        return $digits;
    }

    /**
     * محاسبه رقم کنترل شناسه قبض با الگوریتم Modulo-11 توانیر
     * ضرایب وزنی چرخشی: ۲، ۳، ۴، ۵، ۶، ۷ از راست به چپ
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
