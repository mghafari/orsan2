<?php

namespace App\Services\Bill;

use App\DTO\Bill\BillResult;
use App\ValueObjects\ConsumData;

class BillEngine
{
    public function __construct(
        protected Rate $rate,
        protected ConsumData $consum,
        protected PurchasesBag $purchases,
        protected mixed $customer = null
    ) {}

    public function calculate(): BillResult
    {
        $details = [];

        // ۱. انرژی مصرف‌نشده و کسر خریدهای خارج از شبکه
        $usedService = new UnUsedPurchaseCalculator($this->rate, $this->consum, $this->purchases);
        $unUsedDeduction = $usedService->totalUnUsedPrice();
        $details['unused_kwh'] = $usedService->totalUnUsed();
        $details['used_percent'] = $usedService->totalUsedPercent();

        // ۲. محاسبه‌گر ترانزیت به عنوان شیء مستقل
        $transitService = new TransitCalculator($this->rate, $this->consum);
        $transitPrice = $transitService->price();
        $details['transit_tax'] = $transitService->tax();
        $details['transit_total'] = $transitService->totalPrice();

        // ۳. تجاوز از قدرت (دیماند)
        $abuseService = new AbuseOfPower($this->rate, $this->consum);
        $abusePrice = $abuseService->totalPrice();

        // ۴. سوخت نیروگاهی (تبصره ۱۴)
        $fuelService = new PowerPlantFuel($this->rate, $this->consum, $this->purchases);
        $fuelPrice = $fuelService->totalPrice();

        // ۵. ماده ۱۶ قانون جهش تولید دانش‌بنیان
        $made16Service = new Made16Calculator($this->rate, $this->consum, $this->purchases);
        $renewablePrice = $made16Service->totalPrice();
        $renewablePriceWithoutPurchase = $made16Service->renewablePriceWithoutPurchase();

        // ۶. نیابت انرژی
        $niabatService = new Niabat($this->rate, $this->consum, $this->purchases);
        $niabatPrice = $niabatService->totalPrice();

        // ۷. مابه‌التفاوت اجرای مقررات
        $diffService = new DifferenceCalculator($this->rate, $this->consum, $this->purchases);
        $diffPrice = $diffService->totalPrice();

        // ۸. آبونمان
        $abonmanPrice = (float) $this->rate->abonman();

        // ۹. بهای توان راکتیو
        $reactiveService = new Reactive(
            $this->rate,
            $this->consum,
            $niabatService,
            $diffService,
            $made16Service,
            $abuseService
        );
        $reactivePrice = $reactiveService->totalPrice();
        $details['power_factor'] = $reactiveService->powerFactor();
        $details['loss_factor']  = $reactiveService->lossFactor();

        // ۱۰. تحلیل ضریب بار (Load Factor)
        $contractDemand = (float) (
            $this->consum->contractPower
            ?? $this->customer?->contracted_demand
            ?? $this->customer?->demand
            ?? 0
        );
        $loadFactorService = new LoadFactor(
            consumption:    $this->consum,
            contractDemand: $contractDemand,
            daysCount:      (int) ($this->consum->days_count ?? 30)
        );
        $details['load_factor'] = $loadFactorService->percentage();

        // ۱۱. عوارض برق ۱۰٪
        $chargeService = new Charge(
            $this->consum,
            $this->rate,
            $niabatService,
            $diffService,
            $made16Service,
            $abuseService,
            $reactiveService,
            $transitService,
            $fuelService
        );
        $chargePrice = $chargeService->totalPrice();

        // ۱۲. مالیات بر ارزش افزوده ۱۰٪
        $taxService = new TaxCalculator(
            $niabatService,
            $diffService,
            $made16Service,
            $fuelService,
            $reactiveService,
            $abuseService,
            $abonmanPrice,
            $usedService,
            $this->consum
        );
        $taxPrice = $taxService->totalPrice();

        // ۱۳. ساخت خروجی نهایی با شیء ترانزیت
        return new BillResult(
            niabatPrice:              $niabatPrice,
            differencePrice:          $diffPrice,
            renewablePrice:           $renewablePrice,
            powerPlantFuelPrice:      $fuelPrice,
            reactivePrice:            $reactivePrice,
            abuseOfPowerPrice:        $abusePrice,
            abonmanPrice:             $abonmanPrice,
            transitPrice:             $transitPrice,
            unUsedPurchaseDeduction:  $unUsedDeduction,
            chargePrice:              $chargePrice,
            taxPrice:                 $taxPrice,
            debt:                     (float) ($this->consum->debt ?? 0),
            adjustment:               (float) ($this->consum->adjustment ?? 0),
            details:                  $details,
            rate:                     $this->rate,
            consum:                   $this->consum,
            purchases:                $this->purchases,
            reactive:                 $reactiveService,
            loadFactor:               $loadFactorService,
            customer:                 $this->customer,
            transit:                  $transitService // <-- شیء کامل ترانزیت اضافه شد
        );
    }
}
