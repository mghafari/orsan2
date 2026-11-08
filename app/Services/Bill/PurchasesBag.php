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
            ? ($matching->sum(fn($p) => $p->mid * ($p->rateMid ?? $p->rate ?? 0)) / $totalMid) : 0;
        $weightedRatePeak = $totalPeak > 0
            ? ($matching->sum(fn($p) => $p->peak * ($p->ratePeak ?? $p->rate ?? 0)) / $totalPeak) : 0;
        $weightedRateLow = $totalLow > 0
            ? ($matching->sum(fn($p) => $p->low * ($p->rateLow ?? $p->rate ?? 0)) / $totalLow) : 0;
        $weightedRateFriday = $totalFriday > 0
            ? ($matching->sum(fn($p) => $p->friday * ($p->rateFriday ?? $p->rate ?? 0)) / $totalFriday) : 0;

        $totalBaseCost = $matching->sum(function ($p) {
            return ($p->mid * ($p->rateMid ?? $p->rate ?? 0))
                + ($p->peak * ($p->ratePeak ?? $p->rate ?? 0))
                + ($p->low * ($p->rateLow ?? $p->rate ?? 0))
                + ($p->friday * ($p->rateFriday ?? $p->rate ?? 0));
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

    /** قرارداد دوجانبه (کد ۱) */
    public function bilateral(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_BILATERAL);
    }

    /** خرید از بورس انرژی فیزیکی (کد ۲) */
    public function bourse(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_BOURSE);
    }

    /** خرید از بورس سبز / ماده ۱۶ (کد ۳) */
    public function greenBourse(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_GREEN_BOURSE);
    }

    /** تجدیدپذیر تحت مالکیت سرمایه‌گذار (کد ۴) */
    public function renewableInvestor(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_RENEWABLE_INVESTOR);
    }

    /** تجدیدپذیر غیر تحت مالکیت (کد ۵) */
    public function renewableNonOwned(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_RENEWABLE_NON_OWNED);
    }

    /** تابلوی برق آزاد (کد ۶) */
    public function freeBoard(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_FREE_BOARD);
    }

    /** برق تضمینی (کد ۷) */
    public function guaranteed(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_GUARANTEED);
    }

    /** مقیاس کوچک DG (کد ۸) */
    public function smallScale(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_SMALL_SCALE);
    }

    /** طرح قطع‌نشو (کد ۹) */
    public function cutImmune(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_CUT_IMMUNE);
    }

    /** گواهی صرفه‌جویی (کد ۱۰) */
    public function savingCertificate(): PurchaseData
    {
        return $this->getByType(Purchase::TYPE_SAVING_CERTIFICATE);
    }

    // متدهای نام‌گذاری قبلی جهت سازگاری کامل کدهای قدیمی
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

    /**
     * تجمیع تمامی خریدهای تجدیدپذیر (بورس سبز، تحت مالکیت و غیر مالکیت)
     */
    public function totalRenewables(): array
    {
        $types = [
            Purchase::TYPE_GREEN_BOURSE,
            Purchase::TYPE_RENEWABLE_INVESTOR,
            Purchase::TYPE_RENEWABLE_NON_OWNED,
        ];

        return $this->sumPeriodsByTypes($types);
    }

    /**
     * خریدهایی که از تأمین انرژی شبکه (نیابت توانیر) کسر می‌شوند
     * تمام قراردادهای معتبر خارج از بازار مصرف را پوشش می‌دهند و از سهم نیابت کسر می‌گردند
     */
    public function forNiabatDeduction(): array
    {
        $types = [
            Purchase::TYPE_BILATERAL,
            Purchase::TYPE_BOURSE,
            Purchase::TYPE_GREEN_BOURSE,
            Purchase::TYPE_RENEWABLE_INVESTOR,
            Purchase::TYPE_RENEWABLE_NON_OWNED,
            Purchase::TYPE_FREE_BOARD,
            Purchase::TYPE_GUARANTEED,
            Purchase::TYPE_SMALL_SCALE,
            Purchase::TYPE_CUT_IMMUNE,
            Purchase::TYPE_SAVING_CERTIFICATE ,
        ];

        return $this->sumPeriodsByTypes($types);
    }

    /**
     * خریدهایی که از مابه‌التفاوت اجرای مقررات معاف هستند
     * (انواع تجدیدپذیرها، طرح قطع‌نشو، برق آزاد و گواهی صرفه‌جویی)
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
     * خریدهای معاف از عوارض سوخت نیروگاهی (بند هـ تبصره ۱۴)
     * (تجدیدپذیرها، طرح‌های حمایتی قطع‌نشو و گواهی‌های صرفه‌جویی)
     */
    public function exemptFromFuel($consumption = null): float
    {
        // ۱. استثنا کردن قراردادهای دوجانبه و بورس انرژی مرسوم
        $excludedTypes = [
            Purchase::TYPE_BILATERAL,     // قراردادهای دوجانبه
            Purchase::TYPE_BOURSE,        // بورس انرژی فیزیکی
        ];

        // ۲. فیلتر قراردادهای مشمول معافیت
        $exemptPurchases = $this->items->reject(function ($p) use ($excludedTypes) {
            return in_array((int) $p->type, $excludedTypes, true);
        });



        if ($exemptPurchases->isEmpty()) {
            return 0.0;
        }

        // ۳. اگر شیء مصرف ارسال نشده باشد، کل حجم خریداری‌شده این دسته محاسبه می‌شود
        if (!$consumption) {
            return (float) $exemptPurchases->sum(function ($p) {
                return method_exists($p, 'total')
                    ? (float) $p->total()
                    : (float) (($p->mid ?? 0) + ($p->peak ?? 0) + ($p->low ?? 0) + ($p->friday ?? 0));
            });
        }

        // ۴. اعمال قید مهم: سقف معافیت دقیقاً برابر با میزان مصرف واقعی در هر بازه است
        $cMid    = (float) ($consumption->mid ?? $consumption->all_mid_use ?? 0);
        $cPeak   = (float) ($consumption->peak ?? $consumption->all_pik_use ?? 0);
        $cLow    = (float) ($consumption->low ?? $consumption->all_low_use ?? 0);
        $cFriday = (float) ($consumption->friday ?? $consumption->all_friday_use ?? 0);

        // مجموع خریدهای مشمول معافیت به تفکیک بازه
        $buyMid    = (float) $exemptPurchases->sum(fn($p) => $p->mid ?? $p->mid_usage ?? 0);
        $buyPeak   = (float) $exemptPurchases->sum(fn($p) => $p->peak ?? $p->peak_usage ?? 0);
        $buyLow    = (float) $exemptPurchases->sum(fn($p) => $p->low ?? $p->low_usage ?? 0);
        $buyFriday = (float) $exemptPurchases->sum(fn($p) => $p->friday ?? $p->friday_usage ?? 0);

        // محاسبه حداقلِ (خرید، مصرف واقعی) در هر پله زمانی برای کسر بخش مصرف‌نشده
        $usedMid    = min($cMid, $buyMid);
        $usedPeak   = min($cPeak, $buyPeak);
        $usedLow    = min($cLow, $buyLow);
        $usedFriday = min($cFriday, $buyFriday);

        return (float) ($usedMid + $usedPeak + $usedLow + $usedFriday);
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
