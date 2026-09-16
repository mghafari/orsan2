<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Period extends Model
{
    protected $fillable = [
        'month',
        'year',
        'status'
    ];

    // رابطه با مقادیر ثبت شده در این دوره
    public function periodTerms()
    {
        return $this->hasMany(PeriodTerm::class);
    }

    // تبدیل عدد ماه به نام ماه (Accessor)
    public function getMonthNameAttribute()
    {
        $months = [
            1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد',
            4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
            7 => 'مهر', 8 => 'آبان', 9 => 'آذر',
            10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'
        ];

        return $months[$this->month] ?? 'نامشخص';
    }
}
