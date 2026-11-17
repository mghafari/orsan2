<?php

namespace App\Services\Bill;

use App\ValueObjects\ConsumData;

class DifferenceCalculator
{
    public function __construct(
        protected Rate $rate,
        protected ConsumData $consum,
        protected PurchasesBag $purchases
    ) {}

    /**
     * میزان مصرف مشمول مابه‌التفاوت بازه‌ای نرخ‌های پایه
     * (کسر تمامی خریدهای معاف از جمله تابلوی آزاد)
     */
    public function amount(): array
    {
        $exemptions = $this->purchases->exemptFromDifference();

        return [
            'mid'    => max((float) $this->consum->mid    - (float) $exemptions['mid'], 0),
            'peak'   => max((float) $this->consum->peak   - (float) $exemptions['peak'], 0),
            'low'    => max((float) $this->consum->low    - (float) $exemptions['low'], 0),
            'friday' => max((float) $this->consum->friday - (float) $exemptions['friday'], 0),
        ];
    }

    /**
     * کل مصرف کنتور بدون کسر خریدها
     */
    public function amountWithoutPurchases(): array
    {
        return [
            'mid'    => (float) $this->consum->mid,
            'peak'   => (float) $this->consum->peak,
            'low'    => (float) $this->consum->low,
            'friday' => (float) $this->consum->friday,
        ];
    }

    /**
     * حجم موثر و مصرف‌شده تابلوی آزاد با رعایت سقف مصرف کنتور در هر بازه
     */
    public function freeBoardEffectiveAmount(): array
    {
        $freeBoard = $this->purchases->freeBoardUsage();

        return [
            'mid'    => min((float) $this->consum->mid,    (float) $freeBoard['mid']),
            'peak'   => min((float) $this->consum->peak,   (float) $freeBoard['peak']),
            'low'    => min((float) $this->consum->low,    (float) $freeBoard['low']),
            'friday' => min((float) $this->consum->friday, (float) $freeBoard['friday']),
        ];
    }

    /**
     * کل حجم مصرف‌شده از تابلوی آزاد (kWh)
     */
    public function totalFreeBoardAmount(): float
    {
        return array_sum($this->freeBoardEffectiveAmount());
    }

    /**
     * نرخ ECA مابه‌التفاوت تابلوی آزاد از مدل یا سرویس Rate
     */
    public function getEcaRate(): float
    {
        if (method_exists($this->rate, 'ECA_rate')) {
            return (float) $this->rate->ECA_rate();
        }

        return (float) ($this->rate->ECA_rate ?? 0);
    }

    /**
     * مبلغ مابه‌التفاوت تابلوی آزاد به تفکیک بازه زمانی بر اساس نرخ ECA (ریال)
     */
    public function freeBoardPrice(): array
    {
        $ecaRate = $this->getEcaRate();
        $amounts = $this->freeBoardEffectiveAmount();

        return [
            'mid'    => $amounts['mid']    * $ecaRate,
            'peak'   => $amounts['peak']   * $ecaRate,
            'low'    => $amounts['low']    * $ecaRate,
            'friday' => $amounts['friday'] * $ecaRate,
        ];
    }

    /**
     * مجموع مبلغ مابه‌التفاوت تابلوی آزاد با نرخ ECA (ریال)
     */
    public function totalFreeBoardPrice(): float
    {
        return array_sum($this->freeBoardPrice());
    }

    /**
     * مبلغ مابه‌التفاوت بازه‌های زمانی (ریال)
     * حاصل جمع: مابه‌التفاوت بازه‌ای باقیمانده مصرف + مابه‌التفاوت تابلوی آزاد (ECA)
     */
    public function price(): array
    {
        $rate           = $this->rate->differnceRate();
        $standardAmount = $this->amount();
        $fbPrice        = $this->freeBoardPrice();

        return [
            'mid'    => ($rate['mid']    * $standardAmount['mid'])    + $fbPrice['mid'],
            'peak'   => ($rate['peak']   * $standardAmount['peak'])   + $fbPrice['peak'],
            'low'    => ($rate['low']    * $standardAmount['low'])    + $fbPrice['low'],
            'friday' => ($rate['friday'] * $standardAmount['friday']) + $fbPrice['friday'],
        ];
    }

    /**
     * مبلغ مابه‌التفاوت بدون کسر خریدها (ریال)
     */
    public function priceWithoutPurchases(): array
    {
        $rate   = $this->rate->differnceRate();
        $amount = $this->amountWithoutPurchases();

        return [
            'mid'    => $rate['mid']    * $amount['mid'],
            'peak'   => $rate['peak']   * $amount['peak'],
            'low'    => $rate['low']    * $amount['low'],
            'friday' => $rate['friday'] * $amount['friday'],
        ];
    }

    /**
     * مجموع کل مابه‌التفاوت اجرای مقررات دوره جاری (ریال)
     */
    public function totalPrice(): float
    {
        return array_sum($this->price());
    }

    /**
     * مجموع کل مابه‌التفاوت بدون کسر خریدها (ریال)
     */
    public function totalPriceWithoutPurchases(): float
    {
        return array_sum($this->priceWithoutPurchases());
    }
}
