<?php

namespace App\Services\Sms;

use App\Contracts\Sms\SmsSenderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class OtpSmsSender implements SmsSenderInterface
{
    public function sendOtp(string $mobile, string $code): bool
    {
        // در محیط توسعه (XAMPP)، کد در لاگ ذخیره می‌شود تا هزینه پیامک نداشته باشید
        if (app()->environment('local')) {
            Log::info("ORSAN OTP Code for [{$mobile}]: {$code}");
            return true;
        }

        try {
            // نمونه اتصال به وب‌سرویس الگوی پیامک (مطابق مستندات پنل خود تکمیل کنید)
            $response = Http::timeout(10)->post(config('services.sms.url'), [
                'api_key'  => config('services.sms.api_key'),
                'receptor' => $mobile,
                'template' => config('services.sms.otp_template'),
                'token'    => $code,
            ]);

            return $response->successful();
        } catch (Throwable $e) {
            Log::error('SMS Gateway Error: ' . $e->getMessage());
            return false;
        }
    }
}
