<?php

namespace App\Services\Bill;

class TaxCalculator
{
    public function __construct(
        protected object $niabat,
        protected object $difference,
        protected object $renewable,
        protected object $powerPlantFuel,
        protected object $reactive,
        protected object $abuse,
        protected float|int $abonman,
        protected object $unUsedPurchase,
        protected object $consum,
        protected ?object $transit = null // تزریق اختیاری شیء ترانزیت برای قبوض واحد
    ) {}

    /**
     * محاسبه پایه مشمول مالیات بر ارزش افزوده (VAT Base)
     */
    public function basePrice(): float
    {
        // بررسی شمول تعدیلات انرژی
        $adjustment = 0.0;
        if ((int) ($this->consum->adjustment_type ?? 1) === 1) {
            $adjustment = (float) ($this->consum->adjustment ?? 0);
        }
    /* dd((float) $this->niabat->totalPrice()
         , (float) $this->difference->totalPrice()
         , (float) $this->renewable->totalPrice()
         , (float) $this->powerPlantFuel->totalPrice()
         , (float) $this->reactive->totalPrice()
         , (float) $this->abuse->totalPrice()
         , (float) $this->abonman
         , $adjustment
         , (float) $this->unUsedPurchase->totalUnUsedPrice()
         ,$this->transit->price()
     );*/

        // پایه استاندارد اقلام انرژی
        $taxBase = (float) $this->niabat->totalPrice()
            + (float) $this->difference->totalPrice()
            + (float) $this->renewable->totalPrice()
            + (float) $this->powerPlantFuel->totalPrice()
            + (float) $this->reactive->totalPrice()
            + (float) $this->abuse->totalPrice()
            + (float) $this->abonman
            + $adjustment
            - (float) $this->unUsedPurchase->totalUnUsedPrice();

        // بررسی ساختار صورتحساب: اگر قبض واحد تجمیعی است، ترانزیت به پایه مالیات اضافه می‌شود
        $structureType = (int) ($this->consum->billing_structure_type ?? 1);
        if ($structureType === 2 && $this->transit !== null) {
            $transitBase = method_exists($this->transit, 'price')
                ? (float) $this->transit->price()
                : (float) ($this->transit->transitPrice ?? 0);

            // تعدیلات ترانزیت در صورت وجود
            $transitAdj = (float) ($this->consum->transit_adjustment ?? 0);


            $taxBase += ($transitBase + $transitAdj);
        }


        return max($taxBase, 0.0);
    }

    /**
     * محاسبه مبلغ مالیات بر ارزش افزوده (۱۰٪ پایه مشمول)
     */
    public function totalPrice(): float
    {

        return round($this->basePrice() * 0.10, 2);
    }
}
