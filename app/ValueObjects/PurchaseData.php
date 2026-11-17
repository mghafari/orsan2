<?php

namespace App\ValueObjects;

use App\Models\Purchase;

class PurchaseData
{
    // ارجاع مستقیم به ثابت‌های مدل Purchase جهت حفظ منبع واحد حقیقت (Single Source of Truth)
    public const TYPE_NONE                       = 0;
    public const TYPE_BILATERAL                  = Purchase::TYPE_BILATERAL;                  // 1
    public const TYPE_BOURSE                     = Purchase::TYPE_BOURSE;                     // 2
    public const TYPE_GREEN_BOURSE               = Purchase::TYPE_GREEN_BOURSE;               // 3
    public const TYPE_RENEWABLE_INVESTOR         = Purchase::TYPE_RENEWABLE_INVESTOR;         // 4
    public const TYPE_RENEWABLE_NON_OWNED        = Purchase::TYPE_RENEWABLE_NON_OWNED;        // 5
    public const TYPE_FREE_BOARD                 = Purchase::TYPE_FREE_BOARD;                 // 6
    public const TYPE_GUARANTEED                 = Purchase::TYPE_GUARANTEED;                 // 7
    public const TYPE_SMALL_SCALE                = Purchase::TYPE_SMALL_SCALE;                // 8
    public const TYPE_CUT_IMMUNE                 = Purchase::TYPE_CUT_IMMUNE;                 // 9
    public const TYPE_SAVING_CERTIFICATE         = Purchase::TYPE_SAVING_CERTIFICATE;         // 10

    // نگه‌داشتن نام‌های قدیمی جهت سازگاری با کلاس‌های قبلی (Backward Compatibility)
    public const TYPE_DONT_CUTTOFF               = Purchase::TYPE_CUT_IMMUNE;
    public const TYPE_ENERGY_SAVING_CERTIFICATE  = Purchase::TYPE_SAVING_CERTIFICATE;

    public function __construct(
        public float $peak = 0.0,
        public float $mid = 0.0,
        public float $low = 0.0,
        public float $friday = 0.0,
        public float $rate = 0.0,
        public ?float $ratePeak = null,
        public ?float $rateMid = null,
        public ?float $rateLow = null,
        public ?float $rateFriday = null,
        public int $type = self::TYPE_NONE
    ) {
        // اگر نرخ پایه واحد صفر بود اما نرخ‌های بازه‌ای مقدار داشتند، میانگین وزنی نرخ محاسبه شود
        if ($this->rate <= 0 && $this->total() > 0) {
            $this->rate = round($this->baseCost() / $this->total());
        }
    }

    /**
     * عنوان فارسی نوع قرارداد
     */
    public function typeTitle(): string
    {
        return Purchase::TYPE_TITLE[$this->type] ?? 'قرارداد خرید انرژی';
    }

    /**
     * نرخ مؤثر هر بازه زمانی
     */
    public function rateFor(string $period): float
    {
        return match ($period) {
            'peak'   => ($this->ratePeak !== null && $this->ratePeak > 0) ? $this->ratePeak : $this->rate,
            'mid'    => ($this->rateMid !== null && $this->rateMid > 0) ? $this->rateMid : $this->rate,
            'low'    => ($this->rateLow !== null && $this->rateLow > 0) ? $this->rateLow : $this->rate,
            'friday' => ($this->rateFriday !== null && $this->rateFriday > 0) ? $this->rateFriday : $this->rate,
            default  => $this->rate,
        };
    }

    /**
     * بهای پایه انرژی خریداری‌شده (بدون احتساب مالیات)
     */
    public function baseCost(): float
    {
        return ($this->peak * ($this->ratePeak ?? $this->rate))
            + ($this->mid * ($this->rateMid ?? $this->rate))
            + ($this->low * ($this->rateLow ?? $this->rate))
            + ($this->friday * ($this->rateFriday ?? $this->rate));
    }

    /**
     * کل بهای انرژی با مالیات بر ارزش افزوده (پیش‌فرض ۱۰٪)
     */
    public function cost(float $taxPercent = 10.0): float
    {
        return round($this->baseCost() * (1 + ($taxPercent / 100)));
    }

    /**
     * مجموع کیلووات‌ساعت خریداری‌شده در دوره
     */
    public function total(): float
    {
        return $this->peak + $this->mid + $this->low + $this->friday;
    }

    /**
     * میانگین توان خریداری‌شده بر حسب مگاوات در ساعت (MW)
     */
    public function avgAnHour(int $dayCount = 30): float
    {
        if ($dayCount <= 0) {
            return 0.0;
        }

        return round((($this->total() / 24) / $dayCount) / 1000, 3);
    }

    /**
     * نمونه‌سازی از مدل Eloquent خرید
     */
    public static function fromObject(?Purchase $data): self
    {
        if (!$data) {
            return self::empty();
        }

        $baseRate = (float) ($data->rate ?? 0);

        return new self(
            peak:       (float) ($data->peak_usage ?? 0),
            mid:        (float) ($data->mid_usage ?? 0),
            low:        (float) ($data->low_usage ?? 0),
            friday:     (float) ($data->friday_usage ?? 0),
            rate:       $baseRate,
            ratePeak:   isset($data->peak_rate) ? (float) $data->peak_rate : $baseRate,
            rateMid:    isset($data->mid_rate) ? (float) $data->mid_rate : $baseRate,
            rateLow:    isset($data->low_rate) ? (float) $data->low_rate : $baseRate,
            rateFriday: isset($data->friday_rate) ? (float) $data->friday_rate : $baseRate,
            type:       (int) ($data->type ?? self::TYPE_NONE)
        );
    }

    /**
     * ساخت از آرایه خام
     */
    public static function fromArray(array $data, ?int $type = null): self
    {
        $baseRate = (float) ($data['rate'] ?? 0);

        return new self(
            peak:       (float) ($data['peak'] ?? $data['peak_usage'] ?? 0),
            mid:        (float) ($data['mid'] ?? $data['mid_usage'] ?? 0),
            low:        (float) ($data['low'] ?? $data['low_usage'] ?? 0),
            friday:     (float) ($data['friday'] ?? $data['friday_usage'] ?? 0),
            rate:       $baseRate,
            ratePeak:   isset($data['rate_peak']) ? (float) $data['rate_peak'] : (isset($data['peak_rate']) ? (float) $data['peak_rate'] : $baseRate),
            rateMid:    isset($data['rate_mid']) ? (float) $data['rate_mid'] : (isset($data['mid_rate']) ? (float) $data['mid_rate'] : $baseRate),
            rateLow:    isset($data['rate_low']) ? (float) $data['rate_low'] : (isset($data['low_rate']) ? (float) $data['low_rate'] : $baseRate),
            rateFriday: isset($data['rate_friday']) ? (float) $data['rate_friday'] : (isset($data['friday_rate']) ? (float) $data['friday_rate'] : $baseRate),
            type:       $type ?? (int) ($data['type'] ?? self::TYPE_NONE)
        );
    }

    /**
     * شیء خالی با مقادیر صفر
     */
    public static function empty(int $type = self::TYPE_NONE): self
    {
        return new self(type: $type);
    }

    public function toArray(): array
    {
        return [
            'peak'       => $this->peak,
            'mid'        => $this->mid,
            'low'        => $this->low,
            'friday'     => $this->friday,
            'rate'       => $this->rate,
            'ratePeak'   => $this->rateFor('peak'),
            'rateMid'    => $this->rateFor('mid'),
            'rateLow'    => $this->rateFor('low'),
            'rateFriday' => $this->rateFor('friday'),
            'type'       => $this->type,
            'type_title' => $this->typeTitle(),
            'total'      => $this->total(),
            'base_cost'  => $this->baseCost(),
            'cost'       => $this->cost(),
        ];
    }
}
