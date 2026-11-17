<?php

namespace App\Services\Bill;

class AbuseOfPower
{
    /**
     * Create a new class instance.
     */
    protected object $consumption;
    protected object $rate;
    public function __construct(    object $rate,
                                    object $consumption,)
    {
        $this->consumption = $consumption;
        $this->rate        = $rate;
        //
    }

    public function totalPrice()
    {
        // اگر معافیت از محاسبه جریمه تجاوز ثبت شده باشد

        if (isset($this->consumption->apply_abuse_penalty) && !$this->consumption->apply_abuse_penalty) {
            return 0.0;
        }
        if($this->consumption->usePower<= $this->consumption->contractPower )
        {
            return 0;
        }
        $factor = ($this->consumption->usePower / $this->consumption->contractPower) - 1;
     //   $factor = (6545.4545 / $this->consumption->contractPower) - 1;


        $rate = ($this->rate->maxRateGreenbors())*1.3;
        $use = $this->consumption->total();

        return $use * $rate * $factor;

    }
}
