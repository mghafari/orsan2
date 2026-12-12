<?php

namespace App\Services\Bill;

use App\Models\Purchase;
use App\Services\Purchases\Used;
use App\ValueObjects\ConsumData;
use App\ValueObjects\PurchaseData;
use InvalidArgumentException;

class BillCalculator
{
    public $rate;
    public $consum;
    public $borsPurchase;
    public $billateralPurchase;
    public $renewablePurchase;
    public $renewableGenerate;
    public $dontCutOffPurchase;
    public $energySavingCertificatePurchase;

    public function __construct(
        $rate,
        $consum,
        $billateralPurchase,
        $borsPurchase,
        $renewablePurchase,
        $dontCutOffPurchase,
        $energySavingCertificatePurchase
    ) {
        $this->rate = $rate;
        $this->consum = $consum;
        $this->borsPurchase = $borsPurchase;
        $this->billateralPurchase = $billateralPurchase;
        $this->renewablePurchase = $renewablePurchase;
        $this->dontCutOffPurchase = $dontCutOffPurchase;
        $this->energySavingCertificatePurchase = $energySavingCertificatePurchase;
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

        return new self(
            $rate,
            $consum,
            $billateralPurchase,
            $borsPurchase,
            $renewablePurchase,
            $dontCutOffPurchase,
            $energySavingCertificatePurchase
        );
    }

    private static function validate(array $data): void
    {
        $requiredKeys = [
            'rate',
            'consum',
            'borsPurchase',
            'billateralPurchase',
            'renewablePurchase',
            'dontCutOffPurchase',
            'energySavingCertificatePurchase',
        ];

        foreach ($requiredKeys as $key) {
            if (!array_key_exists($key, $data)) {
                throw new InvalidArgumentException("Bill data missing key: {$key}");
            }
        }
    }

    /**
     * بررسی یکجا بودن صورتحساب انرژی و ترانزیت (قبض واحد = ۲)
     */
    public function isUnifiedBill(): bool
    {
        return (int) ($this->consum->billing_structure_type ?? 1) === 2;
    }

    /**
     * مبلغ صورتحساب دوره جاری بدون بدهی و تعدیلات
     */
    public function totalPriceWithoutDebtandAdjustment(): float
    {
        $total = (float) $this->niabat()->totalPrice()
            + (float) $this->difference()->totalPrice()
            + (float) $this->renewable()->totalPrice()
            + (float) $this->powerPlantFuel()->totalPrice()
            + (float) $this->reactive()->totalPrice()
            + (float) $this->abuse()->totalPrice()
            + (float) $this->abonman()
            + (float) $this->charge()->totalPrice()
            - (float) $this->purchases()->totalUnUsedPrice()
            + (float) $this->tax()->totalPrice();

        // اگر صورتحساب انرژی و ترانزیت یکجا (تجمیعی) است، بهای خالص ترانزیت اضافه می‌شود
        // (مالیات ترانزیت قبلاً در متد tax() روی پایه مالیاتی کل لحاظ شده است)
        if ($this->isUnifiedBill()) {
            $total += (float) $this->transit()->price();
        }

        return $total;
    }

    /**
     * مبلغ نهایی قابل پرداخت (با احتساب بدهی و تعدیلات)
     */
    public function totalPrice(): float
    {
        $total = $this->totalPriceWithoutDebtandAdjustment()
            + ($this->consum instanceof ConsumData ? $this->consum->extraTotal($this->isUnifiedBill() ? 'unified' : 'energy') : 0)
            + (float) ($this->consum->debt ?? 0)
            + (float) ($this->consum->adjustment ?? 0);

        // در حالت صورتحساب یکجا، تعدیلات ترانزیت نیز در جمع کل قبض لحاظ می‌گردد
        if ($this->isUnifiedBill()) {
            $total += (float) $this->transit()->adjustment() + (float) ($this->consum->transit_debt ?? 0);
        }

        return $total;
    }

    public function niabat(): Niabat
    {
        return new Niabat(
            $this->rate,
            $this->consum,
            $this->borsPurchase,
            $this->billateralPurchase,
            $this->renewablePurchase,
            $this->dontCutOffPurchase
        );
    }

    public function difference(): DifferenceCalculator
    {
        return new DifferenceCalculator(
            $this->rate,
            $this->consum,
            $this->renewablePurchase,
            $this->dontCutOffPurchase,
            $this->energySavingCertificatePurchase
        );
    }

    public function renewable(): Made16Calculator
    {
        return new Made16Calculator(
            $this->rate,
            $this->consum,
            $this->renewablePurchase
        );
    }

    public function powerPlantFuel(): PowerPlantFuel
    {
        return new PowerPlantFuel(
            $this->rate,
            $this->consum,
            $this->renewablePurchase,
            $this->dontCutOffPurchase
        );
    }

    public function reactive(): Reactive
    {
        return new Reactive(
            $this->rate,
            $this->consum,
            $this->niabat(),
            $this->difference(),
            $this->renewable(),
            $this->abuse()
        );
    }

    public function abuse(): AbuseOfPower
    {
        return new AbuseOfPower($this->rate, $this->consum);
    }

    public function abonman(): float
    {
        return (float) $this->rate->abonman();
    }

    public function charge(): Charge
    {
        return new Charge(
            $this->consum,
            $this->rate,
            $this->niabat(),
            $this->difference(),
            $this->renewable(),
            $this->abuse(),
            $this->reactive(),
            $this->transit(),
            $this->powerPlantFuel()
        );
    }

    public function transit(): TransitCalculator
    {
        return new TransitCalculator($this->rate, $this->consum);
    }

    public function purchases(): Used
    {
        return new Used(
            $this->rate,
            $this->consum,
            $this->borsPurchase,
            $this->billateralPurchase,
            $this->renewablePurchase,
            $this->dontCutOffPurchase,
            $this->energySavingCertificatePurchase
        );
    }

    public function tax(): TaxCalculator
    {
        return new TaxCalculator(
            $this->niabat(),
            $this->difference(),
            $this->renewable(),
            $this->powerPlantFuel(),
            $this->reactive(),
            $this->abuse(),
            $this->abonman(),
            $this->purchases(),
            $this->consum,
            $this->transit() // تزریق شیء ترانزیت برای محاسبه صحیح مالیات در قبوض یکجا
        );
    }

    public function consum(): Consum
    {
        return new Consum($this->rate, $this->consum);
    }
}
