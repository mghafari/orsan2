<?php

namespace App\Services\Bill;

class TransitCalculator
{
    /**
     * Create a new class instance.
     */
    protected $dayCount;
    public $transitRate;
    protected $consumption;
    protected $taxPercent;

    public function __construct($rate, $consumption)
    {
    $this->taxPercent=$rate->rate['tax_percent']?? 10;
        $this->transitRate=$rate->transitRate();
        $this->consumption=$consumption;
        $this->dayCount=$rate->dayCount();

        //
    }
    public function price()
    {
        return $this->rate()*$this->amountCalculate();


    }

    public function priceWithTax()
    {
        return $this->price() * (1 + $this->taxPercent / 100);
    }

    public function tax()
    {
        $price = $this->price();
        $taxPercent = (float) $this->taxPercent;

        return ($taxPercent / 100) * $price;
    }


    public function amountCalculate()
    {

            $power = max($this->consumption->contractPower ,$this->consumption->usePower);


        if ($this->consumption->contractPower < 5000) {
            $power = $this->consumption->usePower;

        }
        return $power;


    }

    public function rate()
    {
        if ($this->dayCount != 30) {
            $this->transitRate = ($this->transitRate * $this->dayCount) / 30;
        }
        return $this->transitRate;

    }
}
