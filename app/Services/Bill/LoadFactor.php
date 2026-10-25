<?php

namespace App\Services\Bill;

use App\ValueObjects\ConsumData;

class LoadFactor
{
    protected object $consumption;
    protected float $contractDemand;
    protected int $daysCount;

    public function __construct(
        object $consumption,
        float $contractDemand = 0.0,
        int $daysCount = 30
    ) {
        $this->consumption    = $consumption;
        $this->contractDemand = $contractDemand;

        // استخراج ایمن تعداد روزهای دوره با اولویت مقادیر ثبت‌شده در کنتور
        $this->daysCount = (int) ($consumption->days_count
            ?? $consumption->days
            ?? $daysCount
            ?? 30);
    }

    /**
     * کل انرژی اکتیو مصرفی دوره (kWh)
     */
    /**
     * دیماند ماکزیمم قرائت‌شده توسط کنتور (kW)
     */
    public function maxDemand(): float
    {
        return (float) (
            $this->consumption->usePower
            ?? $this->consumption->use_power
            ?? $this->consumption->demand
            ?? $this->consumption->max_demand
            ?? 0
        );
    }

    /**
     * کل انرژی اکتیو مصرفی دوره (kWh)
     */
    public function totalActive(): float
    {
        if (method_exists($this->consumption, 'total')) {
            $total = (float) $this->consumption->total();
            if ($total > 0) return $total;
        }

        $total = (float) ($this->consumption->total_consum ?? 0);
        if ($total > 0) {
            return $total;
        }

        return (float) (
            ($this->consumption->mid ?? 0) +
            ($this->consumption->peak ?? 0) +
            ($this->consumption->low ?? 0) +
            ($this->consumption->friday ?? $this->consumption->peak_friday ?? 0)
        );
    }
    /**
     * ساعات کاری واقعی دوره صورتحساب
     */
    public function periodHours(): float
    {
        return (float) ($this->consumption->hours_count ?? ($this->daysCount * 24));
    }

    /**
     * میانگین توان برداشتی در طول ساعات دوره (Average Power برحسب kW)
     */
    public function averagePower(): float
    {
        $hours = $this->periodHours();
        if ($hours <= 0) {
            return 0.0;
        }

        return round($this->totalActive() / $hours, 1);
    }

    /**
     * محاسبه درصد ضریب بار (Load Factor %)
     * فرمول: (کل مصرف اکتیو) / (دیماند ماکزیمم * ساعات دوره) * ۱۰۰
     */
    public function percentage(): float
    {
        $maxD  = $this->maxDemand();
        $hours = $this->periodHours();

        if ($maxD <= 0 || $hours <= 0) {
            return 0.0;
        }

        $lf = ($this->totalActive() / ($maxD * $hours)) * 100;

        return min(100.0, round($lf, 1));
    }

    /**
     * نسبت پیک به میانگین بار (Peak-to-Average Ratio)
     * هرچه به ۱ نزدیک‌تر باشد مصرف خطی‌تر است.
     */
    public function peakToAverageRatio(): float
    {
        $avg = $this->averagePower();
        if ($avg <= 0) {
            return 0.0;
        }

        return round($this->maxDemand() / $avg, 2);
    }

    /**
     * ارزیابی کیفی وضعیت بهره‌وری بار کارخانه
     */
    public function status(): string
    {
        $lf = $this->percentage();

        return match (true) {
            $lf >= 75.0 => 'excellent', // عالی (مصرف سه‌شیفت یکنواخت)
            $lf >= 60.0 => 'good',      // مطلوب (دو شیفت با برنامه‌ریزی خوب)
            $lf >= 45.0 => 'moderate',  // متوسط (تک‌شیفت یا پرش‌های مقطعی دیماند)
            default     => 'poor',      // ضعیف (مصرف ضربه‌ای با استهلاک بالای دیماند)
        };
    }

    /**
     * برچسب فارسی وضعیت ضریب بار
     */
    public function statusLabel(): string
    {
        return match ($this->status()) {
            'excellent' => 'عالی و یکنواخت (بهره‌وری بالا)',
            'good'      => 'مطلوب و استاندارد',
            'moderate'  => 'متوسط (نوسان در بار لحظه‌ای)',
            'poor'      => 'نامطلوب (مصرف غیریکنواخت و ضربه‌ای)',
        };
    }

    /**
     * کلاس رنگی بوت‌استرپ متناظر با وضعیت
     */
    public function badgeColor(): string
    {
        return match ($this->status()) {
            'excellent' => 'success',
            'good'      => 'info',
            'moderate'  => 'warning',
            'poor'      => 'danger',
        };
    }

    /**
     * توصیه فنی و مدیریتی هوشمند به مدیر انرژی
     */
    public function recommendation(): string
    {
        return match ($this->status()) {
            'excellent' => 'الگوی مصرف پیوسته است؛ این واحد صنعتی بهترین پتانسیل را برای خرید توان پایه (Base Load) در بورس انرژی با کمترین ریسک عدم‌مصرف دارد.',
            'good'      => 'توزیع بار متعادل است. با انتقال راه‌اندازی بارهای سنگین به ساعات کم‌باری، امکان ارتقای بیشتر ضریب بار وجود دارد.',
            'moderate'  => 'جهش‌های دیماند در برخی ساعات باعث کاهش بهره‌وری شده است. هم‌زمانی استارت ماشین‌آلات پرمصرف را بررسی و کنترل کنید.',
            'poor'      => 'دیماند بالایی از شبکه کشیده شده اما ساعات بهره‌برداری مفید آن بسیار پایین است. این وضعیت هزینه ترانزیت و بهای هر کیلووات‌ساعت را افزایش می‌دهد.',
        };
    }

    /**
     * خروجی ساختاریافته آرایه برای استفاده در ویو و DTO
     */
    public function summary(): array
    {
        return [
            'percentage'             => $this->percentage(),
            'average_power_kw'       => $this->averagePower(),
            'max_demand_kw'          => $this->maxDemand(),
            'contract_demand_kw'     => $this->contractDemand,
            'period_hours'           => $this->periodHours(),
            'peak_to_average_ratio'  => $this->peakToAverageRatio(),
            'status'                 => $this->status(),
            'status_label'           => $this->statusLabel(),
            'badge_color'            => $this->badgeColor(),
            'recommendation'         => $this->recommendation(),
        ];
    }
}
