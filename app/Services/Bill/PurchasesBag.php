<?php

namespace App\Services\Bill;

use App\Models\Purchase;
use App\ValueObjects\PurchaseData;
use Illuminate\Support\Collection;

class PurchasesBag
{
    /** @var Collection<int, PurchaseData> */
    protected Collection $items;

    public function __construct(Collection|array $purchases = [])
    {
        $this->items = collect($purchases)->map(function ($item) {
            return $item instanceof PurchaseData ? $item : PurchaseData::fromObject($item);
        });
    }

    /**
     * تجمیع کل انرژی خریداری‌شده در ۴ بازه زمانی
     */
    public function totalByPeriod(): array
    {
        return [
            'mid'    => (float) $this->items->sum('mid'),
            'peak'   => (float) $this->items->sum('peak'),
            'low'    => (float) $this->items->sum('low'),
            'friday' => (float) $this->items->sum('friday'),
        ];
    }

    /**
     * مجموع کل کیلووات‌ساعت خریداری‌شده از تمام منابع
     */
    public function totalKWh(): float
    {
        return array_sum($this->totalByPeriod());
    }

    /**
     * واکشی و تجمیع یک نوع خرید مشخص با میانگین وزنی نرخ‌ها
     */
    public function getByType(int $type): PurchaseData
    {
        $matching = $this->items->where('type', $type);

        if ($matching->isEmpty()) {
            return PurchaseData::empty($type);
        }

        if ($matching->count() === 1) {
            return $matching->first();
        }

        $totalMid    = (float) $matching->sum('mid');
        $totalPeak   = (float) $matching->sum('peak');
        $totalLow    = (float) $matching->sum('low');
        $totalFriday = (float) $matching->sum('friday');
        $totalKwh    = $totalMid + $totalPeak + $totalLow + $totalFriday;

        $weightedRateMid = $totalMid > 0
            ? ($matching->sum(fn($p) => $p->mid * ($p->rateMid ?? $p->rate)) / $totalMid) : 0;
        $weightedRatePeak = $totalPeak > 0
            ? ($matching->sum(fn($p) => $p->peak * ($p->ratePeak ?? $p->rate)) / $totalPeak) : 0;
        $weightedRateLow = $totalLow > 0
            ? ($matching->sum(fn($p) => $p->low * ($p->rateLow ?? $p->rate)) / $totalLow) : 0;
        $weightedRateFriday = $totalFriday > 0
            ? ($matching->sum(fn($p) => $p->friday * ($p->rateFriday ?? $p->rate)) / $totalFriday) : 0;

        $totalBaseCost = $matching->sum(function ($p) {
            return ($p->mid * ($p->rateMid ?? $p->rate))
                + ($p->peak * ($p->ratePeak ?? $p->rate))
                + ($p->low * ($p->rateLow ?? $p->rate))
                + ($p->friday * ($p->rateFriday ?? $p->rate));
        });

        $weightedRate = $totalKwh > 0 ? ($totalBaseCost / $totalKwh) : 0;

        return new PurchaseData(
            peak:       $totalPeak,
            mid:        $totalMid,
            low:        $totalLow,
            friday:     $totalFriday,
            rate:       round($weightedRate, 2),
            ratePeak:   round($weightedRatePeak, 2),
            rateMid:    round($weightedRateMid, 2),
            rateLow:    round($weightedRateLow, 2),
            rateFriday: round($weightedRateFriday, 2),
            type:       $type
        );
    }

    public function bourse(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_BOURSE ?? 2);
    }

    public function bilateral(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_BILATERAL ?? 1);
    }

    public function renewable(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_GREEN_BOURSE ?? 3);
    }

    public function dontCutOff(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_DONT_CUTTOFF ?? 4);
    }

    public function energySaving(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_ENERGY_SAVING_CERTIFICATE ?? 5);
    }

    /**
     * خریدهایی که از تأمین انرژی شبکه (نیابت) کسر می‌شوند
     */
    public function forNiabatDeduction(): array
    {
        $types = [
            Purchase::TYPE_BOURSE ?? 2,
            Purchase::TYPE_BILATERAL ?? 1,
            Purchase::TYPE_GREEN_BOURSE ?? 3,
            Purchase::TYPE_DONT_CUTTOFF ?? 4,
        ];

        return $this->sumPeriodsByTypes($types);
    }

    /**
     * خریدهایی که از مابه‌التفاوت اجرای مقررات معاف هستند
     */
    public function exemptFromDifference(): array
    {
        $types = [
            Purchase::TYPE_GREEN_BOURSE ?? 3,
            Purchase::TYPE_DONT_CUTTOFF ?? 4,
            Purchase::TYPE_ENERGY_SAVING_CERTIFICATE ?? 5,
        ];

        return $this->sumPeriodsByTypes($types);
    }

    /**
     * خریدهای معاف از سوخت نیروگاهی (تبصره ۱۴)
     */
    public function exemptFromFuel(): float
    {
        $types = [
            Purchase::TYPE_GREEN_BOURSE ?? 3,
            Purchase::TYPE_DONT_CUTTOFF ?? 4,
        ];

        return (float) $this->items->whereIn('type', $types)->sum(fn($p) => $p->total());
    }

    /**
     * جمع مقادیر بازه‌های زمانی برای انواع مشخصی از خرید
     */
    protected function sumPeriodsByTypes(array $types): array
    {
        $matching = $this->items->whereIn('type', $types);

        return [
            'mid'    => (float) $matching->sum('mid'),
            'peak'   => (float) $matching->sum('peak'),
            'low'    => (float) $matching->sum('low'),
            'friday' => (float) $matching->sum('friday'),
        ];
    }

    public function rawItems(): Collection
    {
        return $this->items;
    }
}
