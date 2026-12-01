<?php

namespace App\Services\Bill;

use App\Models\Purchase;
use App\ValueObjects\PurchaseData;
use Illuminate\Support\Collection;
use App\Models\Consumption;
use App\ValueObjects\ConsumData;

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
     * مجموع کل کیلووات‌ساعت خریداری‌شده در یک بازه خاص (mid, peak, low, friday)
     */
    public function totalForBand(string $band): float
    {
        return (float) $this->items->sum($band);
    }

    /**
     * مجموع کل کیلووات‌ساعت خریداری‌شده از تمام منابع
     */
    public function totalKWh(): float
    {
        return array_sum($this->totalByPeriod());
    }

    /**
     * مجموع مبلغ خالص تمام خریدها (بدون مالیات)
     */
    public function totalBaseCost(): float
    {
        return (float) $this->items->sum(fn(PurchaseData $p) => $p->baseCost());
    }

    /**
     * مجموع مبلغ کل تمام خریدها با احتساب مالیات ارزش افزوده
     */
    public function totalCost(float $taxPercent = 10.0): float
    {
        return (float) $this->items->sum(fn(PurchaseData $p) => $p->cost($taxPercent));
    }

    /**
     * میانگین کل توان خریداری‌شده در دوره بر حسب مگاوات (MW)
     */
    public function avgAnHour(int $dayCount = 30): float
    {
        if ($dayCount <= 0) {
            return 0.0;
        }

        return round((($this->totalKWh() / 24) / $dayCount) / 1000, 3);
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
            ? ($matching->sum(fn(PurchaseData $p) => $p->mid * $p->rateFor('mid')) / $totalMid)
            : 0.0;

        $weightedRatePeak = $totalPeak > 0
            ? ($matching->sum(fn(PurchaseData $p) => $p->peak * $p->rateFor('peak')) / $totalPeak)
            : 0.0;

        $weightedRateLow = $totalLow > 0
            ? ($matching->sum(fn(PurchaseData $p) => $p->low * $p->rateFor('low')) / $totalLow)
            : 0.0;

        $weightedRateFriday = $totalFriday > 0
            ? ($matching->sum(fn(PurchaseData $p) => $p->friday * $p->rateFor('friday')) / $totalFriday)
            : 0.0;

        $totalBaseCost = (float) $matching->sum(fn(PurchaseData $p) => $p->baseCost());
        $weightedRate  = $totalKwh > 0 ? ($totalBaseCost / $totalKwh) : 0.0;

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

    /**
     * دریافت لیست انواع قراردادهای فعال جهت نمایش در جداول گزارش
     * (شامل قراردادهای اصلی + هر نوع قراردادی از کدهای ۱ تا ۱۰ که در دوره جاری خرید دارد)
     *
     * @return array<int, array{title: string, data: PurchaseData}>
     */
    public function visibleTypes(array $alwaysVisible = [
        Purchase::TYPE_BILATERAL,
        Purchase::TYPE_BOURSE,
        Purchase::TYPE_GREEN_BOURSE,
        Purchase::TYPE_CUT_IMMUNE,
        Purchase::TYPE_SAVING_CERTIFICATE,
    ]): array {
        $result = [];

        foreach (Purchase::TYPE_TITLE as $typeId => $title) {
            $data = $this->getByType($typeId);
            if (in_array($typeId, $alwaysVisible, true) || $data->total() > 0) {
                $result[$typeId] = [
                    'title' => $title,
                    'data'  => $data,
                ];
            }
        }

        return $result;
    }

    public function bilateral(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_BILATERAL);
    }

    public function bourse(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_BOURSE);
    }

    public function greenBourse(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_GREEN_BOURSE);
    }

    public function renewableInvestor(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_RENEWABLE_INVESTOR);
    }

    public function renewableNonOwned(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_RENEWABLE_NON_OWNED);
    }

    public function freeBoard(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_FREE_BOARD);
    }

    public function guaranteed(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_GUARANTEED);
    }

    public function smallScale(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_SMALL_SCALE);
    }

    public function cutImmune(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_CUT_IMMUNE);
    }

    public function savingCertificate(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_SAVING_CERTIFICATE);
    }

    public function renewable(): PurchaseData
    {
        return $this->greenBourse();
    }

    public function dontCutOff(): PurchaseData
    {
        return $this->cutImmune();
    }

    public function energySaving(): PurchaseData
    {
        return $this->savingCertificate();
    }

    public function totalRenewables(): array
    {
        $types = [
            Purchase::TYPE_GREEN_BOURSE,
            Purchase::TYPE_RENEWABLE_INVESTOR,
            Purchase::TYPE_RENEWABLE_NON_OWNED,
        ];

        return $this->sumPeriodsByTypes($types);
    }

    public function forNiabatDeduction(): array
    {
        return $this->sumPeriodsByTypes(array_keys(Purchase::TYPE_TITLE));
    }

    /**
     * خریدهایی که از مابه‌التفاوت بازه‌ای معاف هستند (شامل تابلوی آزاد)
     */
    public function exemptFromDifference(): array
    {
        $types = [
            Purchase::TYPE_GREEN_BOURSE,
            Purchase::TYPE_RENEWABLE_INVESTOR,
            Purchase::TYPE_RENEWABLE_NON_OWNED,
            Purchase::TYPE_FREE_BOARD,
            Purchase::TYPE_CUT_IMMUNE,
            Purchase::TYPE_SAVING_CERTIFICATE,
        ];

        return $this->sumPeriodsByTypes($types);
    }

    /**
     * استخراج تفکیک‌شده خرید تابلوی آزاد جهت محاسبه نرخ ECA
     */
    public function freeBoardUsage(): array
    {
        return $this->sumPeriodsByTypes([Purchase::TYPE_FREE_BOARD]);
    }

    /**
     * محاسبه تفکیک‌شده انرژی مصرف‌شده از خریدهای معاف از سوخت نیروگاهی در ۴ بازه زمانی (kWh)
     *
     * @return array{mid: float, peak: float, low: float, friday: float}
     */
    /**
     * محاسبه تفکیک‌شده انرژی مصرف‌شده از خریدهای معاف از سوخت نیروگاهی در ۴ بازه زمانی (kWh)
     *
     * @return array{mid: float, peak: float, low: float, friday: float}
     */
    public function exemptFromFuelByBand(ConsumData|Consumption|null $consumption = null): array
    {
        $excludedTypes = [
            Purchase::TYPE_BILATERAL,
            Purchase::TYPE_BOURSE,
            Purchase::TYPE_FREE_BOARD,
        ];

        $exemptPurchases = $this->items->reject(function (PurchaseData $p) use ($excludedTypes) {
            return in_array((int) $p->type, $excludedTypes, true);
        });

        if ($exemptPurchases->isEmpty()) {
            return ['mid' => 0.0, 'peak' => 0.0, 'low' => 0.0, 'friday' => 0.0];
        }

        $buyMid    = (float) $exemptPurchases->sum('mid');
        $buyPeak   = (float) $exemptPurchases->sum('peak');
        $buyLow    = (float) $exemptPurchases->sum('low');
        $buyFriday = (float) $exemptPurchases->sum('friday');

        if (!$consumption) {
            return [
                'mid'    => $buyMid,
                'peak'   => $buyPeak,
                'low'    => $buyLow,
                'friday' => $buyFriday,
            ];
        }

        $cMid    = (float) ($consumption->mid ?? $consumption->all_mid_use ?? 0);
        $cPeak   = (float) ($consumption->peak ?? $consumption->all_pik_use ?? 0);
        $cLow    = (float) ($consumption->low ?? $consumption->all_low_use ?? 0);
        $cFriday = (float) ($consumption->friday ?? $consumption->all_friday_use ?? 0);

        return [
            'mid'    => min($cMid, $buyMid),
            'peak'   => min($cPeak, $buyPeak),
            'low'    => min($cLow, $buyLow),
            'friday' => min($cFriday, $buyFriday),
        ];
    }

    /**
     * مجموع کل کیلووات‌ساعت مصرف‌شده از محل قراردادهای معاف از سوخت نیروگاهی
     */
    public function exemptFromFuel(ConsumData|Consumption|null $consumption = null): float
    {
        return (float) array_sum($this->exemptFromFuelByBand($consumption));
    }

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
