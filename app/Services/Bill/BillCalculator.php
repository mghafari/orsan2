<?php

namespace App\Services\Bill;

use App\Models\Purchase;
use App\Services\Purchases\Used;


use App\ValueObjects\ConsumData;

use App\ValueObjects\PurchaseData;
use InvalidArgumentException;
use App\DTO\Bill\PurchaseProfitResult;

class BillCalculator
{
    /**
     * Create a new class instance.
     */
    public $rate;
    public $consum;
    public $borsPurchase;
    public $billateralPurchase;
    public $renewablePurchase;
    public $renewableGenerate;
    public $dontCutOffPurchase;
    public $energySavingCertificatePurchase;

    public function __construct($rate, $consum, $billateralPurchase, $borsPurchase, $renewablePurchase, $dontCutOffPurchase , $energySavingCertificatePurchase)
    {
        $this->rate = $rate;
        $this->consum = $consum;
        $this->borsPurchase = $borsPurchase;
        $this->billateralPurchase = $billateralPurchase;
        $this->renewablePurchase = $renewablePurchase;
        $this->dontCutOffPurchase = $dontCutOffPurchase;
        $this->energySavingCertificatePurchase = $energySavingCertificatePurchase;

    }


    public function totalPrice()
    {

        return $this->niabat()->totalPrice()
            + $this->difference()->totalPrice()
            + $this->renewable()->totalPrice()
            + $this->powerPlantFuel()->totalPrice()
            + $this->reactive()->totalPrice()
            + $this->abuse()->totalPrice()
            + $this->abonman()
            + $this->charge()->totalPrice()
            - $this->purchases()->totalUnUsedPrice()
            + $this->tax()->totalPrice()
            +$this->consum->debt
            +$this->consum->adjustment
            ;


    }

    public function totalPriceWithoutDebtandAdjustment()
    {
        return $this->niabat()->totalPrice()
            + $this->difference()->totalPrice()
            + $this->renewable()->totalPrice()
            + $this->powerPlantFuel()->totalPrice()
            + $this->reactive()->totalPrice()
            + $this->abuse()->totalPrice()
            + $this->abonman()
            + $this->charge()->totalPrice()
            - $this->purchases()->totalUnUsedPrice()
            + $this->tax()->totalPrice()
         
            ;
    }

    public function niabat()
    {


        $niabat = new Niabat($this->rate, $this->consum, $this->borsPurchase, $this->billateralPurchase, $this->renewablePurchase, $this->dontCutOffPurchase);
        return $niabat;
    }

    public function difference()
    {
        $difference = new DifferenceCalculator($this->rate, $this->consum, $this->renewablePurchase, $this->dontCutOffPurchase ,$this->energySavingCertificatePurchase);
        return $difference;

    }

    public function renewable()
    {

        $renwable = new Made16Calculator($this->rate, $this->consum, $this->renewablePurchase);
        return $renwable;
    }

    public function powerPlantFuel()
    {
        $price = new PowerPlantFuel($this->rate, $this->consum, $this->renewablePurchase, $this->dontCutOffPurchase);
        return $price;
    }

    public function reactive()
    {
        $reactive = new Reactive($this->rate, $this->consum, $this->niabat(), $this->difference(), $this->renewable(), $this->abuse());
        return $reactive;

    }

    public function abuse()
    {
        $abuse = new AbuseOfPower($this->rate, $this->consum);
        return $abuse;
    }

    public function abonman()
    {
        return $this->rate->abonman();
    }

    public function charge()
    {
        $charge = new Charge($this->consum, $this->rate, $this->niabat(), $this->difference(), $this->renewable(), $this->abuse(), $this->reactive(), $this->transit(), $this->powerPlantFuel());
        return $charge;
    }

    public function transit()
    {
        $transit = new TransitCalculator($this->rate, $this->consum);
        return $transit;
    }

    public function purchases()
    {
        $purchases = new Used($this->rate, $this->consum, $this->borsPurchase, $this->billateralPurchase, $this->renewablePurchase, $this->dontCutOffPurchase ,$this->energySavingCertificatePurchase);
        return $purchases;

    }

    public function tax()
    {


        $tax = new TaxCalculator($this->niabat(), $this->difference(), $this->renewable(), $this->powerPlantFuel(), $this->reactive(), $this->abuse(), $this->abonman(), $this->purchases(), $this->consum);
        return $tax;
    }





    public function consum()
    {

        $consum = new Consum($this->rate, $this->consum);
        return $consum;

    }

    public static function fromArray(array $data): self
    {
        self::validate($data);

        $rateData = $data['rate']['rate'];
        $rate = new Rate($rateData);


        $consum = ConsumData::fromArray($data['consum']);

        $borsPurchase = PurchaseData::fromArray($data['borsPurchase'], Purchase::TYPE_BOURSE);

        $billateralPurchase = PurchaseData::fromArray($data['billateralPurchase'], Purchase::TYPE_BILATERAL);

        $renewablePurchase = PurchaseData::fromArray($data['renewablePurchase'], Purchase::TYPE_GREEN_BOURSE);

        $dontCutOffPurchase = PurchaseData::fromArray($data['dontCutOffPurchase'], Purchase::TYPE_DONT_CUTTOFF);
        $energySavingCertificatePurchase = PurchaseData::fromArray($data['energySavingCertificatePurchase'], Purchase::TYPE_ENERGY_SAVING_CERTIFICATE);

        return new self($rate, $consum, $billateralPurchase, $borsPurchase, $renewablePurchase, $dontCutOffPurchase , $energySavingCertificatePurchase);
    }
    private static function validate(array $data): void
    {
        $requiredKeys = ['rate', 'consum', 'borsPurchase', 'billateralPurchase', 'renewablePurchase', 'dontCutOffPurchase','energySavingCertificatePurchase'];

        foreach ($requiredKeys as $key) {
            if (!array_key_exists($key, $data)) {
                throw new InvalidArgumentException("Bill data missing key: {$key}");
            }
        }
    }


}
