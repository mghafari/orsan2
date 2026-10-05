<?php

namespace App\Services\Bill;

class TaxCalculator
{
protected $niabat ;
protected $difference;
protected $renewable;
protected $powerPlantFuel;
protected $reactive;
protected $abuse ;
protected $abonman;
protected $unUsedPurchase;
protected $consum;


    /**
     * Create a new class instance.
     */
    public function __construct($niabat , $difference,$renewable ,$powerPlantFuel,$reactive,$abuse ,$abonman, $unUsedPurchase, $consum)
    {

        $this->niabat =$niabat ;
        $this->difference=$difference;
        $this->renewable=$renewable;
        $this->powerPlantFuel=$powerPlantFuel;
        $this->reactive =$reactive;
        $this->abuse =$abuse ;
        $this->abonman =$abonman;
        $this->unUsedPurchase =$unUsedPurchase;
        $this->consum =$consum;
        //
    }
    public function totalPrice()
    {
        $adjustment=0;
        if($this->consum->adjustment_type==1)
        {
            $adjustment=$this->consum->adjustment;

        }

      

        return(
        $this->niabat->totalPrice()
        +$this->difference->totalPrice()
        +$this->renewable->totalPrice()
        +$this->powerPlantFuel->totalPrice()
        +$this->reactive->totalPrice()
        +$this->abuse->totalPrice()
        +$this->abonman
        +$adjustment
        -$this->unUsedPurchase->totalUnUsedPrice()

            )/10;
    }
}
