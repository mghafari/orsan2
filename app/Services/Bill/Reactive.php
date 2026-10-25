<?php

namespace App\Services\Bill;

class Reactive
{
    protected object $consumption;
    protected object $rate;
    protected object $niabat;
    protected object $difference;
    protected object $renewable;
    protected object $abuse;
    protected float $allowedPowerFactor;

    public function __construct(
        object $rate,
        object $consumption,
        object $niabat,
        object $difference,
        object $renewable,
        object $abuse
    ) {
        $this->rate        = $rate;
        $this->consumption = $consumption;
        $this->niabat      = $niabat;
        $this->difference  = $difference;
        $this->renewable   = $renewable;
        $this->abuse       = $abuse;

        // حد استاندارد توانیر برای ضریب توان (پیش‌فرض ۰.۹۰ طبق آیین‌نامه تکمیلی تعرفه‌ها)
        $this->allowedPowerFactor = (float) ($this->rate->allowable_power_factor ?? 0.90);
    }

    /**
     * کل انرژی اکتیو مصرفی دوره (P برحسب kWh)
     */
    public function activeConsumption(): float
    {
        if (method_exists($this->consumption, 'total')) {
            return (float) $this->consumption->total();
        }

        return (float) ($this->consumption->total_consum ?? 0);
    }

    /**
     * کل انرژی راکتیو ثبت‌شده توسط کنتور (Q برحسب kVARh)
     */
    public function reactiveConsumption(): float
    {
        return (float) ($this->consumption->reactive ?? 0);
    }

    /**
     * محاسبه ضریب توان (Power Factor / Cos Phi)
     */
    public function powerFactor(): float
    {
        $active   = $this->activeConsumption();
        $reactive = $this->reactiveConsumption();

        // در صورت عدم مصرف، ضریب توان استاندارد (۱.۰) در نظر گرفته می‌شود
        if ($active <= 0) {
            return $reactive > 0 ? 0.0 : 1.0;
        }

        $apparentPower = hypot($active, $reactive);
        if ($apparentPower <= 0) {
            return 1.0;
        }

        $pf = $active / $apparentPower;

        return (float) number_format($pf, 4, '.', '');
    }

    /**
     * محاسبه ضریب زیان راکتیو (طبق فرمول وزارت نیرو)
     * فرمول: (ضریب توان مجاز / ضریب توان واقعی) - ۱
     */
    public function lossFactor(): float
    {
        $pf = $this->powerFactor();

        if ($pf <= 0.0) {
            return 1.0;
        }

        return max(0.0, ($this->allowedPowerFactor / $pf) - 1.0);
    }

    /**
     * مبنای ریالی محاسبه جریمه راکتیو
     * (جمع بهای نیابت + مابه‌التفاوت سهم غیرتجدیدپذیر + تجدیدپذیر + آبونمان + تجاوز از قدرت)
     */
    public function baseCost(): float
    {
        $niabat = (float) array_sum((array) $this->niabat->priceWithoutPurchases());

        $made16Percent = method_exists($this->rate, 'made16Percent')
            ? (float) $this->rate->made16Percent()
            : 0.0;

        $difference = (float) $this->difference->totalPrice() * ((100 - $made16Percent) / 100);

        $renewable = (float) $this->renewable->renewablePriceWithoutPurchase();

        $abonman = method_exists($this->rate, 'abonman')
            ? (float) $this->rate->abonman()
            : (float) ($this->rate->abonmanPrice ?? 0);

        $abuse = (float) $this->abuse->totalPrice();

        return $niabat + $difference + $renewable + $abonman + $abuse;
    }

    /**
     * محاسبه بهای نهایی توان راکتیو (ریال)
     */
    public function totalPrice(): float
    {
        $lossFactor = round($this->lossFactor(), 9);
        if ($lossFactor <= 0) {
            return 0.0;
        }

        $multiplier = (float) ($this->rate->reactive_penalty_factor ?? 1);
        $factor     = $lossFactor * $multiplier;

        return round($this->baseCost() * $factor);
    }

    /**
     * سقف مجاز مصرف راکتیو قبل از مشمول جریمه شدن (kVARh)
     */
    public function maxReactiveForThreshold(): float
    {
        $threshold = $this->allowedPowerFactor;
        $active    = $this->activeConsumption();

        if ($active <= 0 || $threshold <= 0 || $threshold >= 1.0) {
            return 0.0;
        }

        // Q_max = P * sqrt((1 / PF^2) - 1)
        $qMaxSquared = pow($active / $threshold, 2) - pow($active, 2);

        return $qMaxSquared > 0 ? round(sqrt($qMaxSquared), 1) : 0.0;
    }

    /**
     * میزان راکتیو مصرفی مازاد بر سقف استاندارد (kVARh مازاد جریمه‌ساز)
     */
    public function excessReactive(): float
    {
        return max(0.0, round($this->reactiveConsumption() - $this->maxReactiveForThreshold(), 1));
    }

    /**
     * بررسی سلامت ضریب توان و عدم تحمیل جریمه
     */
    public function isHealthy(): bool
    {
        return $this->totalPrice() <= 0 && $this->powerFactor() >= $this->allowedPowerFactor;
    }

    /**
     * حد مجاز استاندارد ضریب توان تعریف‌شده
     */
    public function allowedPowerFactor(): float
    {
        return $this->allowedPowerFactor;
    }

    /**
     * برآورد ظرفیت خازنی مورد نیاز (kVAR) برای رساندن به ضریب توان هدف
     * فرمول مهندسی: Q_c = (P / hours) * (tan(phi_1) - tan(phi_2))
     *
     * @param float $targetPf ضریب توان هدف (پیش‌فرض ۰.۹۵)
     * @param int $periodHours ساعات کارکرد دوره (پیش‌فرض ۷۲۰ ساعت)
     * @return float توان خازنی مورد نیاز برحسب kVAR
     */
    public function requiredCapacitorKvar(float $targetPf = 0.95, int $periodHours = 720): float
    {
        $currentPf = $this->powerFactor();
        if ($currentPf >= $targetPf || $currentPf <= 0 || $periodHours <= 0) {
            return 0.0;
        }

        $active = $this->activeConsumption();
        if ($active <= 0) {
            return 0.0;
        }

        $avgKw = $active / $periodHours;

        $tan1 = tan(acos($currentPf));
        $tan2 = tan(acos(min(0.99, $targetPf)));

        $deltaQ = $avgKw * ($tan1 - $tan2);

        return max(0.0, round($deltaQ, 1));
    }

    /**
     * خروجی خلاصه و ساختاریافته برای ارسال به ویو یا DTO
     */
    public function summary(): array
    {
        return [
            'active_kwh'            => $this->activeConsumption(),
            'reactive_kvarh'        => $this->reactiveConsumption(),
            'power_factor'          => $this->powerFactor(),
            'allowed_power_factor'  => $this->allowedPowerFactor(),
            'loss_factor'           => round($this->lossFactor(), 4),
            'max_allowed_reactive'  => $this->maxReactiveForThreshold(),
            'excess_reactive'       => $this->excessReactive(),
            'total_price'           => $this->totalPrice(),
            'is_healthy'            => $this->isHealthy(),
            'suggested_kvar'        => $this->requiredCapacitorKvar(),
        ];
    }
}
