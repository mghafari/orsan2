<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Period;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiBillExtractorService
{
    public function extract(UploadedFile $file): array
    {
        $base64 = base64_encode(file_get_contents($file->getRealPath()));
        $mimeType = $file->getMimeType();

        $systemPrompt = <<<PROMPT
شما یک متخصص ارشد تحلیل صورتحساب و قبوض برق صنعتی ایران (شرکت‌های توزیع و برق منطقه‌ای) هستید.
سند ارسالی را به دقت تحلیل کرده و فقط و فقط یک آبجکت خالص JSON با ساختار زیر بازگردانید (هیچ متن یا علامت توضیحی قبل و بعد از JSON ننویسید):

{
  "bill_identifier": "شناسه قبض (رشته عددی)",
  "meter_number": "شماره بدنه کنتور",
  "year": 1405,
  "month": 6,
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
      "type": 2,
      "mid_usage": 0,
      "mid_rate": 0,
      "peak_usage": 0,
      "peak_rate": 0,
      "low_usage": 0,
      "low_rate": 0,
      "friday_usage": 0,
      "friday_rate": 0
    }
  ]
}

قوانین استخراج:
۱. year: سال شمسی دوره صورتحساب (عدد ۴ رقمی انگلیسی مانند 1404 یا 1405).
۲. month: ماه دوره صورتحساب به صورت عدد انگلیسی ۱ تا ۱۲ (مثلاً فروردین = 1، شهریور = 6، اسفند = 12).
۳. contract_power: قدرت قراردادی به کیلووات (kW).
۴. use_power: ماکزیمم دیماند / قدرت مصرفی به کیلووات (kW).
۵. all_mid_use, all_pik_use, all_low_use, all_friday_use: کل انرژی‌های مصرفی کنتور به کیلووات‌ساعت (kWh).
۶. reactive_use: مصرف انرژی راکتیو کنتور (kVARh).
۷. debt: بدهکاری دوره قبل (ریال).
۸. adjustment: مبلغ تعدیلات (ریال).
۹. بخش purchases (خریدهای خارج از شبکه مندرج در صورتحساب):
   اگر در قبض جدولی برای کسر خریدهای بورس/دوجانبه آمده است، هر ردیف را بر اساس عناوین زیر شناسایی و کد نوع (type) را تعیین کنید:
   - 1 : خرید دوجانبه
   - 2 : خرید بورس (بورس انرژی)
   - 3 : خرید بورس سبز
   - 4 : تولید برق سبز (تجدیدپذیر)
   - 5 : خرید برق قطع نشو
   - 6 : خرید گواهی صرفه جویی
   اگر مقادیر تفکیکی (میان‌بار، اوج‌بار، کم‌باری) در قبض درج نشده بود، کل انرژی کسرشده را در mid_usage قرار داده و بقیه بازه‌ها را 0 بگذارید. در صورت عدم وجود خرید، آرایه purchases را خالی [] ارسال کنید.
۱۰. تمام مقادیر عددی باید اعداد خالص انگلیسی بدون کاما و حروف باشند.
PROMPT;

        $model = config('services.gemini.model', env('GEMINI_MODEL', 'gemini-3.8-flash'));

        // استخراج تمام کلیدهای تعریف‌شده در .env
        $rawKeys = config('services.gemini.api_key', env('GEMINI_API_KEY', ''));
        $apiKeys = array_filter(array_map('trim', explode(',', $rawKeys)));

        if (empty($apiKeys)) {
            return ['success' => false, 'message' => 'کلید API جمینای تنظیم نشده است.'];
        }

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $systemPrompt],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data' => $base64
                            ]
                        ]
                    ]
                ]
            ],
            'generationConfig' => [
                'response_mime_type' => 'application/json',
                'temperature' => 0.1
            ]
        ];

        // تلاش روی کلیدها (اگر یکی به سقف ۴۲۹ رسید، با کلید بعدی تست می‌شود)
        foreach ($apiKeys as $index => $apiKey) {
            try {
                $response = Http::timeout(60)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", $payload);

                if ($response->successful()) {
                    $rawJson = $response->json('candidates.0.content.parts.0.text');
                    $data = json_decode($rawJson, true) ?? [];
                    return $this->matchEntities($data);
                }

                $status = $response->status();
                Log::warning("Gemini Key #{$index} failed with status {$status}: " . $response->body());

                // اگر خطا ۴۲۹ باشد، بلافاصله در حلقه به سراغ کلید بعدی می‌رود
                if ($status === 429) {
                    continue;
                }

            } catch (\Exception $e) {
                Log::error("Gemini Key #{$index} Exception: " . $e->getMessage());
            }
        }

        return [
            'success' => false,
            'message' => 'سقف مجاز درخواست‌های هوش مصنوعی (Rate Limit) پر شده است. لطفاً ۱ دقیقه دیگر مجدداً تلاش کنید.'
        ];
    }

    /**
     * تطبیق هوشمند با دیتابیس همراه با لاگ تشخیصی
     */
    private function matchEntities(array $data): array
    {
        $customerId = null;
        if (!empty($data['bill_identifier'])) {
            $billId = $this->toEnglishDigits($data['bill_identifier']);
            $customerId = Customer::where('bill_identifier', $billId)->value('id');
        }

        // ۱. استخراج و تبدیل سال و ماه
        $year = isset($data['year']) ? (int) $this->toEnglishDigits($data['year']) : null;
        $month = $this->parseMonth($data['month'] ?? null);

        // ۲. اگر ماه یا سال مستقیم پیدا نشد، از روی تاریخ دوره بررسی کن
        if (!$year || !$month) {
            if (!empty($data['bill_date'])) {
                $parts = explode('/', $this->toEnglishDigits($data['bill_date']));
                if (count($parts) >= 2) {
                    $year = (int)$parts[0];
                    $month = (int)$parts[1];
                }
            }
        }

        // ۳. جستجو در جدول دوره‌ها
        $periodId = null;
        if ($year && $month) {
            $period = Period::where('year', $year)
                ->where('month', $month)
                ->first();

            $periodId = $period?->id;
        }

        // لاگ در laravel.log برای دیباگ دقیق
        Log::info("AI Bill Period Match: Read Year=[{$year}], Read Month=[{$month}] => Matched Period ID=[{$periodId}]");

        return [
            'success'          => true,
            'customer_id'      => $customerId,
            'period_id'        => $periodId,
            'extracted_year'   => $year,
            'extracted_month'  => $month,
            'data'             => $data
        ];
    }

    private function toEnglishDigits($string): string
    {
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($fa, $en, (string) $string);
    }

    private function parseMonth($month): ?int
    {
        if (!$month) return null;
        $monthStr = trim($this->toEnglishDigits($month));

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
}
