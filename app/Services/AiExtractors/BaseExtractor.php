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
    protected function matchEntities(array $data): array
    {
        $billType = $data['bill_type'] ?? 'energy';

        // ۱. بررسی پرچم هوش مصنوعی مبنی بر نامعتبر بودن سند
        if (isset($data['is_valid_bill']) && $data['is_valid_bill'] === false) {
            return [
                'success' => false,
                'message' => $data['invalid_reason'] ?? 'تصویر بارگذاری‌شده یک صورتحساب برق معتبر تشخیص داده نشد.'
            ];
        }

        // استخراج و نرمال‌سازی شناسه قبض به صورت رشته انگلیسی
        $rawBillId = $data['bill_identifier'] ?? null;
        $billId = !empty($rawBillId) ? $this->normalizeIdentifier($rawBillId) : null;

        // ۲. پاک‌سازی ایمن ارقام (قبل از ارزیابی ریاضی گاردریل‌ها)
        $data = $this->cleanDataRecursive($data);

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

        // ۴. تطبیق مشترک صنعتی بر اساس شناسه قبض
        $customerId = null;
        if (!empty($billId)) {
            $customer = Customer::where('bill_identifier', $billId)->first();
            $customerId = $customer?->id;
        }

        // ۵. استخراج و تطبیق هوشمند دوره صورتحساب (سال و ماه)
        $year  = $this->parseYear($data['year'] ?? null);
        $month = $this->parseMonth($data['month'] ?? null);

        $periodId = null;
        if ($year && $month) {
            $period = Period::where('year', $year)->where('month', $month)->first();
            $periodId = $period?->id;
        }

        // ۶. پالایش و نگاشت دقیق نوع خریدها با ثوابت مدل Purchase
        if (!empty($data['purchases']) && is_array($data['purchases'])) {
            $filteredPurchases = [];

            foreach ($data['purchases'] as $purchase) {
                $title = (string) ($purchase['title'] ?? '');

                // حذف ردیف‌هایی که در واقع خرید نیستند (مثل سطر نیابت یا مصرف کل)
                if (str_contains($title, 'نیابت') || str_contains($title, 'تامین شده توسط شرکت') || str_contains($title, 'مصرف کل')) {
                    continue;
                }

                $sumUsage = (float)($purchase['mid_usage'] ?? 0) + (float)($purchase['peak_usage'] ?? 0) + (float)($purchase['low_usage'] ?? 0) + (float)($purchase['friday_usage'] ?? 0);
                if ($sumUsage <= 0) {
                    continue;
                }

                $purchase['type'] = match (true) {
                    str_contains($title, 'تولید') && (str_contains($title, 'سبز') || str_contains($title, 'تجدیدپذیر'))
                    => Purchase::TYPE_GREEN_GENERATE ?? 4,
                    str_contains($title, 'سبز') || str_contains($title, 'ماده ۱۶') || str_contains($title, 'تجدیدپذیر')
                    => Purchase::TYPE_GREEN_BOURSE ?? 3,
                    str_contains($title, 'دوجانبه') || str_contains($title, 'دو جانبه')
                    => Purchase::TYPE_BILATERAL ?? 1,
                    str_contains($title, 'قطع')
                    => Purchase::TYPE_DONT_CUTTOFF ?? 5,
                    str_contains($title, 'صرفه') || str_contains($title, 'گواهی')
                    => Purchase::TYPE_ENERGY_SAVING_CERTIFICATE ?? 6,
                    str_contains($title, 'بورس')
                    => Purchase::TYPE_BOURSE ?? 2,
                    default => Purchase::TYPE_BILATERAL ?? 1,
                };

                $filteredPurchases[] = $purchase;
            }

            $data['purchases'] = $filteredPurchases;
        }

        Log::info(static::class . " Match Result: Customer ID=[{$customerId}], Year=[{$year}], Month=[{$month}] => Period ID=[{$periodId}]");

        return [
            'success'         => true,
            'customer_id'     => $customerId,
            'period_id'       => $periodId,
            'extracted_year'  => $year,
            'extracted_month' => $month,
            'data'            => $data
        ];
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

        // متغیرهای بولی نباید دستکاری شوند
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
        // استخراج ۴ رقم سال شمسی (مثلاً 1403 یا 1404 یا 1405)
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
     * پرامپت استخراج داده‌ها و اعتبارسنجی صورتحساب
     */
    protected function getSystemPrompt(string $billType = 'energy'): string
    {
        if ($billType === 'transit') {
            return <<<PROMPT
شما یک هوش مصنوعی بسیار دقیق و تخصصی برای تحلیل و حسابرسی «صورتحساب ترانزیت (عبور) انرژی الکتریکی» در شبکه برق ایران هستید.
خروجی شما باید منحصراً و بدون هیچ متن یا توضیح اضافی قبل و بعد، یک شیء استاندارد JSON با ساختار زیر باشد:

{
  "is_valid_bill": true,
  "invalid_reason": null,
  "bill_type": "transit",
  "bill_identifier": "شناسه قبض یا شناسه پرداخت عددی مندرج در صورتحساب",
  "year": 1404,
  "month": 4,
  "transit_data": {
    "bill_number": "شماره صورتحساب ترانزیت",
    "transit_kwh": 0,
    "transit_rate": 0,
    "transit_base_price": 0,
    "transit_tax": 0,
    "transit_debt": 0,
    "transit_adjustment": 0,
    "transit_total_payable": 0
  }
}

قوانین پردازش صورتحساب ترانزیت:
۱. اصالت‌سنجی: اگر سند مربوط به ترانزیت برق نیست، "is_valid_bill": false قرار دهید.
۲. transit_kwh: کل کیلووات‌ساعت ترانزیت‌شده دوره.
۳. transit_rate: نرخ ترانزیت (ریال).
۴. transit_base_price: بهای خالص ترانزیت قبل از مالیات.
۵. transit_tax: مالیات بر ارزش افزوده و عوارض ترانزیت (۱۰٪).
۶. transit_debt: مبلغ بدهی یا بستانکاری گذشته مربوط به ترانزیت.
۷. transit_adjustment: مبلغ تعدیلات فاکتور ترانزیت (با علامت منفی اگر بستانکار است).
۸. transit_total_payable: مبلغ نهایی و قابل پرداخت صورتحساب ترانزیت.
PROMPT;
        }

        return <<<PROMPT
شما یک کارشناس خبره تحلیل و حسابرسی «صورتحساب برق صنعتی» (برق منطقه‌ای یا توزیع نیروی برق) در ایران هستید.
خروجی شما باید دقیقاً یک شیء JSON با ساختار زیر بدون هیچ متن اضافی باشد:

{
  "is_valid_bill": true,
  "invalid_reason": null,
  "bill_type": "energy",
  "bill_identifier": "شناسه قبض عددی",
  "meter_number": "شماره بدنه یا سریال کنتور",
  "year": 1404,
  "month": 4,
  "contract_power": 0,
  "use_power": 0,
  "all_mid_use": 0,
  "all_pik_use": 0,
  "all_low_use": 0,
  "all_friday_use": 0,
  "reactive_use": 0,
  "debt": 0,
  "adjustment": 0,
  "purchases": [
    {
      "title": "عنوان قرارداد خرید",
      "mid_usage": 0,
      "peak_usage": 0,
      "low_usage": 0,
      "friday_usage": 0,
      "mid_rate": 0,
      "peak_rate": 0,
      "low_rate": 0,
      "friday_rate": 0
    }
  ],
  "official_financials": {
    "bill_number": "شماره صورتحساب",
    "energy_price": 0,
    "difference_price": 0,
    "renewable_price": 0,
    "fuel_price": 0,
    "abonman": 0,
    "reactive_price": 0,
    "abuse_power_price": 0,
    "tax": 0,
    "charge": 0,
    "unused_deduction": 0,
    "current_total": 0,
    "total_payable": 0
  }
}

قوانین حیاتی استخراج ارقام:
۱. جدول مصارف کنتور (all_mid_use, all_pik_use, all_low_use, all_friday_use):
   - ارقام این بخش باید منحصراً از ستون «مصرف کل» برداشته شوند.
   - ستون‌های دیگر جدول انرژی را با «مصرف کل» اشتباه نگیرید.

۲. آرایه purchases (قراردادهای خرید بورس / دوجانبه / سبز):
   - فقط ستون‌هایی که خرید بورس، دوجانبه، ماده ۱۶ یا گواهی صرفه‌جویی هستند اضافه شوند.
   - خط قرمز: ستون «تامین شده توسط شرکت» (نیابت) یا «مصرف کل» یا «مابه‌التفاوت» خرید نیستند و نباید در purchases بیایند.
   - اگر مقادیر ستونی 0 است، در آرایه نیاید.

۳. مبالغ مالی و مانده‌ها:
   - debt: بدهکاری گذشته دوره قبل.
   - adjustment: تعدیلات دوره (اگر بستانکار است با علامت منفی، مثلاً -1500000).
   - difference_price: مابه‌التفاوت اجرای مقررات.
   - fuel_price: هزینه سوخت نیروگاهی (تبصره ۱۴).
   - renewable_price: تجدیدپذیر / سبز ماده ۱۶.
   - current_total: بهای صورتحساب دوره جاری مندرج در جدول مالی.
   - total_payable: مبلغ کل قابل پرداخت قبض.

۴. فرمت ارقام: کلیه اعداد به صورت عدد ریاضی (Integer/Float) بدون کاما باشند.
PROMPT;
    }
}
