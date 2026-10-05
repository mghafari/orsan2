<?php

namespace App\ValueObjects;

use App\Models\Purchase;

class PurchaseData
{
    // انواع خرید (مطابق با شناسه دیتابیس)
    public const TYPE_NONE                       = 0;
    public const TYPE_BILATERAL                  = 1;
    public const TYPE_BOURSE                     = 2;
    public const TYPE_GREEN_BOURSE               = 3;
    public const TYPE_DONT_CUTTOFF               = 4;
    public const TYPE_ENERGY_SAVING_CERTIFICATE  = 5;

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
    ) {}

    /**
     * نرخ مؤثر هر بازه زمانی
     */
    public function rateFor(string $period): float
    {
        return match ($period) {
            'peak'   => $this->ratePeak   ?? $this->rate,
            'mid'    => $this->rateMid    ?? $this->rate,
            'low'    => $this->rateLow    ?? $this->rate,
            'friday' => $this->rateFriday ?? $this->rate,
            default  => $this->rate,
        };
    }

    /**
     * بهای پایه انرژی خریداری‌شده (بدون احتساب مالیات)
     */
    public function baseCost(): float
    {
        return ($this->peak   * $this->rateFor('peak'))
            + ($this->mid    * $this->rateFor('mid'))
            + ($this->low    * $this->rateFor('low'))
            + ($this->friday * $this->rateFor('friday'));
    }

    /**
     * کل بهای انرژی با مالیات بر ارزش افزوده ۱۰٪
     */
    public function cost(): float
    {
        return $this->baseCost() * 1.1;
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
            peak:       (float) ($data['peak'] ?? 0),
            mid:        (float) ($data['mid'] ?? 0),
            low:        (float) ($data['low'] ?? 0),
            friday:     (float) ($data['friday'] ?? 0),
            rate:       $baseRate,
            ratePeak:   isset($data['rate_peak']) ? (float) $data['rate_peak'] : $baseRate,
            rateMid:    isset($data['rate_mid']) ? (float) $data['rate_mid'] : $baseRate,
            rateLow:    isset($data['rate_low']) ? (float) $data['rate_low'] : $baseRate,
            rateFriday: isset($data['rate_friday']) ? (float) $data['rate_friday'] : $baseRate,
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
            'peak'      => $this->peak,
            'mid'       => $this->mid,
            'low'       => $this->low,
            'friday'    => $this->friday,
            'rate'      => $this->rate,
            'type'      => $this->type,
            'total'     => $this->total(),
            'base_cost' => $this->baseCost(),
            'cost'      => $this->cost(),
        ];
    }
}
