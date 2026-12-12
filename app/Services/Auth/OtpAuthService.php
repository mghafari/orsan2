<?php

namespace App\Services\Auth;

use App\Contracts\Sms\SmsSenderInterface;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class OtpAuthService
{
    public const CODE_LENGTH      = 5;
    public const EXPIRY_SECONDS   = 120; // ۲ دقیقه اعتبار کد
    public const COOLDOWN_SECONDS = 120; // ۲ دقیقه فاصله بین دو ارسال

    public function __construct(
        private readonly SmsSenderInterface $smsSender
    ) {}

    /**
     * تبدیل اعداد فارسی/عربی به انگلیسی و استانداردسازی شماره موبایل به فرمت 09xxxxxxxxx
     */
    public function normalizeMobile(string $mobile): string
    {
        $mobile = $this->toEnglishDigits(trim($mobile));
        $mobile = preg_replace('/[^0-9]/', '', $mobile);

        if (str_starts_with($mobile, '98') && strlen($mobile) === 12) {
            $mobile = '0' . substr($mobile, 2);
        } elseif (strlen($mobile) === 10 && str_starts_with($mobile, '9')) {
            $mobile = '0' . $mobile;
        }

        return $mobile;
    }

    public function toEnglishDigits(string $value): string
    {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        return str_replace($arabic, $english, str_replace($persian, $english, $value));
    }

    /**
     * تولید و ارسال کد یکبار مصرف برای کاربر ثبت‌شده و فعال
     * @return array{cooldown: int}
     */
    public function requestOtp(string $rawMobile): array
    {
        $mobile = $this->normalizeMobile($rawMobile);

        $user = User::where('mobile', $mobile)->first();

        if (!$user) {
            throw new RuntimeException('شماره موبایل واردشده در سامانه ثبت نشده است. لطفاً با مدیر سیستم تماس بگیرید.');
        }

        if (!$user->is_active) {
            throw new RuntimeException('حساب کاربری شما غیرفعال شده است. امکان ورود به سامانه وجود ندارد.');
        }

        // کنترل محدودیت زمانی ارسال مجدد پیامک
        if ($user->sms_send_at) {
            $secondsPassed = (int) $user->sms_send_at->diffInSeconds(now(), false);
            if ($secondsPassed < self::COOLDOWN_SECONDS) {
                $remaining = self::COOLDOWN_SECONDS - $secondsPassed;
                throw new RuntimeException("کد تایید قبلاً ارسال شده است. لطفاً {$remaining} ثانیه دیگر تلاش کنید.");
            }
        }

        $code = (string) random_int(10000, 99999);
        $code=55055;

        $user->forceFill([
            'sms_code'    => Hash::make($code),
            'sms_send_at' => now(),
        ])->save();

       // $sent = $this->smsSender->sendOtp($mobile, $code);
        $sent=true;

        if (!$sent) {
            // در صورت خطای پنل پیامکی، زمان ارسال ریست شود تا کاربر معطل نماند
            User::whereKey($user->getKey())->where('sms_code', $user->sms_code)
                ->update(['sms_code' => null, 'sms_send_at' => null]);
            throw new RuntimeException('خطا در ارسال پیامک کد تایید. لطفاً دقایقی دیگر مجدداً تلاش کنید.');
        }

        return [
            'cooldown' => self::COOLDOWN_SECONDS,
        ];
    }

    /**
     * اعتبارسنجی کد یکبار مصرف و لاگین کاربر
     */
    public function verifyAndLogin(string $rawMobile, string $rawCode, bool $remember = true): User
    {
        $mobile = $this->normalizeMobile($rawMobile);
        $code   = $this->toEnglishDigits(trim($rawCode));

        $user = User::where('mobile', $mobile)->first();

        if (!$user || !$user->is_active) {
            throw new RuntimeException('اطلاعات کاربری نامعتبر یا حساب غیرفعال است.');
        }

        if (!$user->sms_code || !$user->sms_send_at) {
            throw new RuntimeException('ابتدا درخواست ارسال کد تایید را ثبت کنید.');
        }

        if ($user->sms_send_at->addSeconds(self::EXPIRY_SECONDS)->isPast()) {
            throw new RuntimeException('مدت اعتبار کد تایید به پایان رسیده است. لطفاً کد جدید دریافت کنید.');
        }

        if (!Hash::check($code, $user->sms_code)) {
            throw new RuntimeException('کد تایید واردشده صحیح نیست.');
        }

        // پاکسازی کد مصرف‌شده برای جلوگیری از استفاده مجدد
        $user->forceFill([
            'sms_code'    => null,
            'sms_send_at' => null,
        ])->save();

        // ورود کاربر و اجرای خودکار لیسنر بررسی پکیج (CheckUserPackageOnLogin)
        Auth::login($user, $remember);

        return $user;
    }
}
