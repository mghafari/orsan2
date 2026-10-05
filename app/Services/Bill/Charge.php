<?php

namespace App\Services\Bill;

class Charge
{
    /**
     * Create a new class instance.
     */
    protected object $consumption;
    protected object $rate;
    protected object $reactive;
    protected object $niabat;
    protected object $difference;
    protected object $renewable;
    protected object $abuse;
    protected object $transit;
    protected object $powerPlantFuel;


    public function __construct(

        object $consumption, object $rate, object $niabat, object $difference, object $renewable, object $abuse, object $reactive, object $transit ,object $powerPlantFuel)
    {
        $this->consumption = $consumption;
        $this->rate = $rate;
        $this->reactive = $reactive;
        $this->niabat = $niabat;
        $this->difference = $difference;
        $this->renewable = $renewable;
        $this->abuse = $abuse;
        $this->transit = $transit;
        $this->powerPlantFuel = $powerPlantFuel;

    }

    public function totalPrice(): float
    {
      // dd($this->difference) ;

        $niabat = $this->niabat->priceWithoutPurchases();
        $difference = $this->difference->totalPriceWithoutPurchases() * ((100 - $this->rate->made16Percent()) / 100);

        $renewable = $this->renewable->renewablePriceWithoutPurchase();

        $reactive = $this->reactive->totalPrice();
        $abuse = $this->abuse->totalPrice();
        $transit = $this->transit->price();
        $powerPlantFuel = $this->powerPlantFuel->totalPrice();
        $adjustment=0;
        if($this->consumption->adjustment_type==1)
        {
            $adjustment=$this->consumption->adjustment;

        }
      //  $adjustment=$this->consumption->adjustment_type
       // dd(array_sum($niabat) , $difference , $renewable , $transit , $abuse , $reactive , $powerPlantFuel);


        return (array_sum($niabat) + $difference + $renewable + $transit + $abuse + $reactive + $powerPlantFuel+$adjustment) / 10;
    }

}
