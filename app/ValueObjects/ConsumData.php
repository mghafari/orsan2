<?php

namespace App\ValueObjects;

use App\Models\Consumption as ConsumptionModel;

class ConsumData
{
    public const BILLING_SEPARATE = 1; // صورتحساب انرژی و ترانزیت مجزا
    public const BILLING_UNIFIED  = 2; // صورتحساب یکجا (تجمیعی)

    public function __construct(
        public readonly float $mid,
        public readonly float $peak,
        public readonly float $low,
        public readonly float $friday,
        public readonly float $usePower,
        public readonly float $contractPower,
        public readonly float $reactive,
        public readonly int $adjustment_type = 0,
        public readonly float $adjustment = 0,
        public readonly float $transit_adjustment = 0,
        public readonly float $debt = 0,
        public readonly bool $apply_abuse_penalty = true,
        public readonly int $billing_structure_type = self::BILLING_SEPARATE,
        public readonly int $days_count = 30,
        public readonly float $transit_debt = 0,
        public readonly ?int $id = null,
        public readonly array $extra_items = [],
    ) {}

    /**
     * بررسی یکجا (تجمیعی) بودن صورتحساب انرژی و ترانزیت
     */
    public function isUnifiedBill(): bool
    {
        return $this->billing_structure_type === self::BILLING_UNIFIED;
    }

    public function extraTotal(string $billType): int|float
    {
        return collect($this->extra_items)->where('bill_type', $billType)->sum('amount');
    }

    /**
     * مجموع مصرف اکتیو در ۴ بازه زمانی
     */
    public function total(): float
    {
        return $this->mid + $this->peak + $this->low + $this->friday;
    }

    /**
     * میانگین توان مصرفی بر حسب کیلووات
     */
    public function averageKWhPerHour(int $dayCount = 0): float
    {
        $days = $dayCount > 0 ? $dayCount : $this->days_count;
        if ($days <= 0) {
            return 0.0;
        }

        return round(($this->total() / $days) / 24, 3);
    }

    /**
     * میانگین توان بر حسب مگاوات
     */
    public function averageMWhPerHour(int $dayCount = 0): float
    {
        return $this->averageKWhPerHour($dayCount) / 1000;
    }

    /**
     * مشترک دیماند زیر ۱ مگاوات (معاف از ماده ۱۶ جهش تولید)
     */
    public function isSmallUser(): bool
    {
        return $this->usePower < 1000;
    }

    /**
     * سهم درصدی هر بازه از کل مصرف
     */
    public function percent(): array
    {
        $total = $this->total();
        if ($total <= 0) {
            return ['mid' => 0, 'peak' => 0, 'low' => 0, 'friday' => 0];
        }

        $raw = [
            'mid'    => ($this->mid / $total) * 100,
            'peak'   => ($this->peak / $total) * 100,
            'low'    => ($this->low / $total) * 100,
            'friday' => ($this->friday / $total) * 100,
        ];

        $percent = [];
        foreach ($raw as $key => $value) {
            $percent[$key] = round($value, 1);
        }

        $sum = array_sum($percent);
        $diff = round(100 - $sum, 1);

        if ($diff != 0) {
            $maxKey = array_keys($percent, max($percent))[0];
            $percent[$maxKey] = round($percent[$maxKey] + $diff, 1);
        }

        return $percent;
    }

    /**
     * تبدیل از مدل Eloquent
     */
    public static function fromModel(ConsumptionModel $model): self
    {
        $billingStructure = $model->billing_structure_type
            ?? $model->customer?->billing_structure_type
            ?? self::BILLING_SEPARATE;

        $daysCount = $model->days_count
            ?? $model->period?->days_count
            ?? 30;

        return new self(
            mid:                    (float) ($model->all_mid_use ?? 0),
            peak:                   (float) ($model->all_pik_use ?? 0),
            low:                    (float) ($model->all_low_use ?? 0),
            friday:                 (float) ($model->all_friday_use ?? 0),
            usePower:               (float) ($model->use_power ?? 0),
            contractPower:          (float) ($model->contract_power ?? 0),
            reactive:               (float) ($model->reactive_use ?? 0),
            adjustment_type:        (int)   ($model->adjustment_type ?? 0),
            adjustment:             (float) ($model->adjustment ?? 0),
            transit_adjustment:     (float) ($model->transit_adjustment ?? 0),
            id:                     $model->getKey(),
            extra_items:            $model->exists ? $model->extraItems->toArray() : [],
            transit_debt:           (float) ($model->transit_debt ?? 0),
            debt:                   (float) ($model->debt ?? 0),
            apply_abuse_penalty:    (bool)  ($model->apply_abuse_penalty ?? true),
            billing_structure_type: (int)   $billingStructure,
            days_count:             (int)   $daysCount,
        );
    }

    /**
     * ساخت شیء از آرایه خام (جهت شبیه‌سازی یا دریافت داده از فرم)
     */
    public static function fromArray(array $array): self
    {
        return new self(
            mid:                    (float) ($array['mid'] ?? $array['all_mid_use'] ?? 0),
            extra_items:            $array['extra_items'] ?? [],
            peak:                   (float) ($array['peak'] ?? $array['all_pik_use'] ?? 0),
            low:                    (float) ($array['low'] ?? $array['all_low_use'] ?? 0),
            friday:                 (float) ($array['friday'] ?? $array['all_friday_use'] ?? 0),
            usePower:               (float) ($array['usePower'] ?? $array['use_power'] ?? 0),
            contractPower:          (float) ($array['contractPower'] ?? $array['contract_power'] ?? 0),
            reactive:               (float) ($array['reactive'] ?? $array['reactive_use'] ?? 0),
            adjustment_type:        (int)   ($array['adjustment_type'] ?? 0),
            adjustment:             (float) ($array['adjustment'] ?? 0),
            transit_adjustment:     (float) ($array['transit_adjustment'] ?? 0),
            transit_debt:           (float) ($array['transit_debt'] ?? 0),
            debt:                   (float) ($array['debt'] ?? 0),
            apply_abuse_penalty:    (bool)  ($array['apply_abuse_penalty'] ?? true),
            billing_structure_type: (int)   ($array['billing_structure_type'] ?? self::BILLING_SEPARATE),
            days_count:             (int)   ($array['days_count'] ?? 30),
        );
    }

    public function toArray(): array
    {
        return [
            'mid'                    => $this->mid,
            'extra_items'            => $this->extra_items,
            'peak'                   => $this->peak,
            'low'                    => $this->low,
            'friday'                 => $this->friday,
            'usePower'               => $this->usePower,
            'contractPower'          => $this->contractPower,
            'reactive'               => $this->reactive,
            'total'                  => $this->total(),
            'adjustment_type'        => $this->adjustment_type,
            'adjustment'             => $this->adjustment,
            'transit_adjustment'     => $this->transit_adjustment,
            'transit_debt'           => $this->transit_debt,
            'debt'                   => $this->debt,
            'apply_abuse_penalty'    => $this->apply_abuse_penalty,
            'billing_structure_type' => $this->billing_structure_type,
            'is_unified_bill'        => $this->isUnifiedBill(),
            'days_count'             => $this->days_count,
        ];
    }
}
