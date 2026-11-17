<?php

if (!function_exists('to_fa')) {
    /**
     * فرمت‌دهی سه رقمی اعداد و تبدیل ارقام لاتین به فارسی
     */
    function to_fa(mixed $number, int $decimals = 0): string
    {
        if ($number === null || $number === '') {
            return '۰';
        }

        if (!is_numeric($number)) {
            $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
            $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
            return str_replace($en, $fa, (string) $number);
        }

        $formatted = number_format((float) $number, $decimals, '.', ',');
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

        return str_replace($en, $fa, $formatted);
    }
}
