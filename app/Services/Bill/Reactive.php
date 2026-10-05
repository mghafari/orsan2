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
    protected  float $allowedPowerFactor;

    public function __construct(
        object $rate,
        object $consumption,

        object $niabat,
        object $difference,
        object $renewable,
        object $abuse
    ) {
        $this->consumption = $consumption;
        $this->rate        = $rate;
        $this->niabat      = $niabat;
        $this->difference  = $difference;
        $this->renewable   = $renewable;
        $this->abuse       = $abuse;

        $this->allowedPowerFactor  = $this->rate->allowable_power_factor ?? 0.91;
    }

    /**
     * محاسبه ضریب توان (Power Factor)
     */
    public function powerFactor(): float
    {
        $reactiveUse = $this->consumption->reactive;
        $activeUse   = $this->consumption->total();

        $pf = $activeUse / hypot($activeUse, $reactiveUse);

        return number_format($pf, 4, '.', '');
    }

    /**
     * محاسبه ضریب زیان
     */
    public function lossFactor(): float
    {

        return max(0, ( $this->allowedPowerFactor / $this->powerFactor()) - 1);
    }

    /**
     * محاسبه هزینه نهایی توان راکتیو
     */
    public function totalPrice(): float
    {
        $niabat     = $this->niabat->priceWithoutPurchases();
        $difference = $this->difference->totalPrice() * ((100 - $this->rate->made16Percent()) / 100);
        $renewable  = $this->renewable->renewablePriceWithoutPurchase();
        $abonaman   = $this->rate->abonman();
        $abuse      = $this->abuse->totalPrice();
//dd($this->rate->reactive_penalty_factor);
        $factor = round($this->lossFactor(), 9) * ($this->rate->reactive_penalty_factor ?? 9);


        return (array_sum($niabat) + $difference + $renewable + $abonaman + $abuse) * $factor;
    }
    public function maxReactiveForThreshold(): float
    {
        $threshold =  $this->allowedPowerFactor;
        $activeUse = $this->consumption->total();

        // اگر activeUse صفر باشد، محاسبه معنا ندارد
        if ($activeUse <= 0) {
            return 0.0;
        }

        $qMaxSquared = pow($activeUse / $threshold, 2) - pow($activeUse, 2);

        return $qMaxSquared > 0 ? sqrt($qMaxSquared) : 0.0;
    }
}
