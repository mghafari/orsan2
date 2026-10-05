<?php

namespace App\Services\AiExtractors;

use App\Contracts\BillExtractorInterface;
use App\Models\Customer;
use App\Models\Period;
use Illuminate\Support\Facades\Log;

abstract class BaseExtractor implements BillExtractorInterface
{
    /**
     * تطبیق خودکار شناسه قبض و دوره در دیتابیس
     */
    protected function matchEntities(array $data): array
    {
        $customerId = null;
        if (!empty($data['bill_identifier'])) {
            $billId = $this->cleanNumber($data['bill_identifier']);
            $customerId = Customer::where('bill_identifier', $billId)->value('id');
        }

        $year = isset($data['year']) ? (int) $this->cleanNumber($data['year']) : null;
        $month = $this->parseMonth($data['month'] ?? null);

        $periodId = null;
        if ($year && $month) {
            $period = Period::where('year', $year)->where('month', $month)->first();
            $periodId = $period?->id;
        }

        Log::info(static::class . " Match: Year=[{$year}], Month=[{$month}] => Period ID=[{$periodId}]");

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
     * تبدیل ارقام فارسی و حذف کاراکترهای مزاحم (کاما، خط فاصله و...)
     */
    protected function cleanNumber($value): float|int|string
    {
        if (is_null($value)) return 0;
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $cleaned = str_replace($fa, $en, (string) $value);
        // حذف ویرگول و فاصله‌ها اما حفظ علامت منفی (-) و ممیز (.)
        $cleaned = preg_replace('/[^\d\.\-]/', '', $cleaned);
        return is_numeric($cleaned) ? (str_contains($cleaned, '.') ? (float)$cleaned : (int)$cleaned) : $cleaned;
    }

    protected function parseMonth($month): ?int
    {
        if (!$month) return null;
        $monthStr = trim($this->cleanNumber($month));

        if (is_numeric($monthStr)) {
            $m = (int)$monthStr;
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
     * پرامپت ارتقایافته و دقیق جهت تحلیل صورتحساب‌های برق صنعتی
     */
    protected function getSystemPrompt(): string
    {
        return <<<PROMPT
شما یک سیستم هوشمند و فوق‌العاده دقیق برای استخراج ارقام از صورتحساب برق صنعتی ایران هستید.
خروجی باید منحصراً یک شیء معتبر JSON با ساختار زیر باشد و هیچ متن یا توضیح اضافی قبل و بعد از آن درج نشود:

{
  "bill_identifier": "شناسه قبض (عددی)",
  "meter_number": "شماره بدنه یا سریال کنتور",
  "year": 1405,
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
      "title": "عنوان دقیق ستون خرید",
      "mid_usage": 0,
      "peak_usage": 0,
      "low_usage": 0,
      "friday_usage": 0,
      "mid_rate": 0,
      "peak_rate": 0,
      "low_rate": 0,
      "friday_rate": 0
    }
  ]
}

قوانین استخراج دقیق (بسیار مهم):

۱. محدوده استخراج مصارف و خریدها (جدول اصلی):
   - تمامی مصارف و خریدها باید «فقط و فقط» از ماتریس «جدول اصلی مصارف» استخراج شوند؛ یعنی همان جدولی که ستون «مصرف کل» و سطرهای «میان باری»، «اوج بار» و «کم باری» دارد.
   - اکیداً ممنوع: به هیچ عنوان از جداول فرعی، جدول پایین صفحه (مانند «شرح مصارف و مبلغ مابه التفاوت انرژی مشمول ماده ۱۶») یا «سوابق مصارف ادوار گذشته» داده‌ای تحت عنوان خرید استخراج نکنید.

۲. مصارف کل کنتور:
   - از ستون «مصرف کل» در جدول اصلی:
     * all_mid_use: سطر میان‌باری
     * all_pik_use: سطر اوج‌بار
     * all_low_use: سطر کم‌باری
     * all_friday_use: سطر جمعه (در صورت نبود، 0)
     * reactive_use: مقدار کل راکتیو قرائت‌شده

۳. استخراج خریدها (purchases):
   - فقط ستون‌هایی از همان جدول اصلی که هم‌ردیف و هم‌عرض با ستون «مصرف کل» قرار دارند و عنوان خرید دارند را بررسی کنید (مانند: «انرژی خریداری شده از بورس»، «انرژی خریداری شده از دو جانبه»، «خریدهای قانون جهش تولید»، «تابلوی برق آزاد»، «انرژی خریداری شده تحت مالکیت سرمایه‌گذار»).
   - به ازای هر ستون خرید که مجموع ارقام آن بزرگتر از صفر است، یک ردیف در purchases ایجاد کنید:
     * title: عنوان دقیق همان سرستون در جدول اصلی
     * mid_usage: سطر میان‌باری همان ستون
     * peak_usage: سطر اوج‌بار همان ستون
     * low_usage: سطر کم‌باری همان ستون
     * friday_usage: سطر جمعه (در صورت نبود، 0)
     * کلیه فیلدهای نرخ (rate) را عدد 0 بگذارید.
   - ستون‌های «مصرف کل»، «مصرف مشمول مابه التفاوت»، «مابه التفاوت اجرای مقررات» و «انرژی تامین شده توسط شرکت» خرید نیستند و نباید در purchases بیایند.
   - سطر «مجموع» جدول را به عنوان ردیف خرید ثبت نکنید.

۴. مشخصات قدرت (از جدول قدرت):
   - contract_power: قدرت قراردادی
   - use_power: دقیقاً عدد ستون/سطر «مصرفی» (مثال: 29021.112)

۵. مانده‌های مالی:
   - debt: مبلغ سطر «بدهکاری بستانکاری» دوره قبل
   - adjustment: سطر «تعدیل بهای برق» یا «جمع تعدیلات» (علامت منفی بستانکاری حفظ شود)

۶. تمامی مقادیر عددی خالص و انگلیسی (بدون ویرگول و کاراکتر متنی) باشند.
PROMPT;
    }
}
