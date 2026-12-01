<?php

namespace App\Contracts\Sms;

interface SmsSenderInterface
{
    /**
     * ارسال کد تایید یکبار مصرف به شماره موبایل
     */
    public function sendOtp(string $mobile, string $code): bool;
}
