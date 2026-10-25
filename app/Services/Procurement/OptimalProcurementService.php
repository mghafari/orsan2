<?php

namespace App\Services\Procurement;

use App\DTO\Bill\BillResult;
use App\Models\Consumption;
use App\Models\Customer;
use App\Models\Purchase;
use App\Services\Bill\BillEngine;
use App\Services\Bill\PurchasesBag;
use App\Services\Bill\Rate;
use App\ValueObjects\ConsumData;
use App\ValueObjects\PurchaseData;

class OptimalProcurementService
{
    public const SLOTS = ['mid', 'peak', 'low', 'friday'];

    public const SLOT_LABELS = [
        'mid'    => 'میان‌باری',
        'peak'   => 'اوج‌بار',
        'low'    => 'کم‌باری',
        'friday' => 'اوج جمعه',
    ];

    /**
     * طراحی بهترین سبد خرید با کمترین مجموع هزینه (خرید + صورتحساب)
     */
    public function optimize(Customer $customer, array $baseRateData, array $input): array
    {
        // ۱. اعمال تغییرات کاربر روی ساعات دوره و نرخ‌های پایه شیء Rate
        $mergedRateArray = $this->buildModifiedRateArray($baseRateData, $input);
        $rate = new Rate($mergedRateArray);

        // استخراج ساعات بازه‌ها
        $hours = [
            'mid'    => max(0, (float) ($input['hours']['mid'] ?? $mergedRateArray['mid_hour_count'] ?? 240)),
            'peak'   => max(0, (float) ($input['hours']['peak'] ?? $mergedRateArray['peak_hour_count'] ?? 120)),
            'low'    => max(0, (float) ($input['hours']['low'] ?? $mergedRateArray['low_hour_count'] ?? 240)),
            'friday' => max(0, (float) ($input['hours']['friday'] ?? $mergedRateArray['friday_hour_count'] ?? 60)),
        ];

        // ۲. ساخت ConsumData از روی مصرف ارسالی کاربر
        $consumption = [
            'mid'    => max(0, (float) ($input['consumption']['mid'] ?? 0)),
            'peak'   => max(0, (float) ($input['consumption']['peak'] ?? 0)),
            'low'    => max(0, (float) ($input['consumption']['low'] ?? 0)),
            'friday' => max(0, (float) ($input['consumption']['friday'] ?? 0)),
        ];

        $tempConsumptionModel = new Consumption([
            'customer_id'     => $customer->id,
            'period_id'       => $input['period_id'] ?? null,
            'all_mid_use'     => $consumption['mid'],
            'all_pik_use'     => $consumption['peak'],
            'all_low_use'     => $consumption['low'],
            'all_friday_use'  => $consumption['friday'],
            'reactive_use'    => (float) ($input['reactive_use'] ?? 0),
            'contract_power'  => (float) ($input['contract_power'] ?? $customer->contracted_demand ?? 0),
            'use_power'       => (float) ($input['use_power'] ?? $customer->contracted_demand ?? 0),
            'debt'            => 0,
            'adjustment'      => 0,
            'adjustment_type' => 0,
        ]);
        $consumData = ConsumData::fromModel($tempConsumptionModel);

        // ۳. تبدیل خریدهای اجباری/قبلی مشترک به اشیاء PurchaseData
        $mandatoryPurchaseItems = $this->buildMandatoryPurchaseItems($input['existing'] ?? []);
        $mandatoryCost = $this->calculatePurchaseItemsCost($mandatoryPurchaseItems);

        // ۴. محاسبه صورتحساب پایه (بدون هیچ خرید جدید؛ فقط با خریدهای اجباری قبلی)
        $baselineBag  = new PurchasesBag($mandatoryPurchaseItems);
        $baselineBill = (new BillEngine($rate, $consumData, $baselineBag, $customer))->calculate();
        $baselineSystemCost = $mandatoryCost + $this->getBillPayableWithTransit($baselineBill);

        // ۵. آماده‌سازی نرخ‌های پیشنهادی خرید جدید (نرخ اوج جمعه = نرخ اوج بار)
        $offerRates = [
            'renewable' => max(0, (float) ($input['offer_rates']['renewable'] ?? 0)),
            'flat'      => max(0, (float) ($input['offer_rates']['flat'] ?? 0)),
            'mid'       => max(0, (float) ($input['offer_rates']['mid'] ?? 0)),
            'peak'      => max(0, (float) ($input['offer_rates']['peak'] ?? 0)),
            'low'       => max(0, (float) ($input['offer_rates']['low'] ?? 0)),
            'friday'    => max(0, (float) ($input['offer_rates']['peak'] ?? 0)), // نرخ اوج جمعه با اوج بار یکسان است
        ];

        $allowed = [
            'renewable' => (bool) ($input['allowed']['renewable'] ?? true),
            'flat'      => (bool) ($input['allowed']['flat'] ?? true),
            'slot'      => (bool) ($input['allowed']['slot'] ?? true),
        ];

        $includeFridayInFlat = (bool) ($input['include_friday_in_flat'] ?? true);
        $enforceBasket       = (bool) ($input['enforce_basket'] ?? false);

        // ۶. تولید کاندیداهای خرید تجدیدپذیر (عدم خرید یا پوشش تعهد ماده ۱۶)
        $renewableCandidates = $this->buildRenewableCandidates(
            $consumption,
            $input['existing'] ?? [],
            $rate,
            $offerRates['renewable'],
            $allowed['renewable']
        );

        // ۷. جستجوی شبکه نقاط عطف (Piecewise Breakpoints) برای یافتن کمترین هزینه کل
        $bestEvaluation = null;

        foreach ($renewableCandidates as $renOption) {
            // محاسبه مصرف باقی‌مانده هر بازه پس از کسر خرید اجباری و تجدیدپذیر
            $remainingSlotCons = [];
            foreach (self::SLOTS as $s) {
                $existSlot = (float) ($input['existing'][$s] ?? 0);
                $renSlot   = (float) ($renOption['slots'][$s] ?? 0);
                $remainingSlotCons[$s] = max(0, $consumption[$s] - $existSlot - $renSlot);
            }

            // استخراج نقاط شکست توان پایه بار ثابت (kW)
            $flatKwCandidates = $this->buildFlatPowerCandidates(
                $remainingSlotCons,
                $hours,
                $allowed['flat'],
                $includeFridayInFlat,
                $enforceBasket
            );

            foreach ($flatKwCandidates as $flatKw) {
                $eval = $this->evaluateCombination(
                    $flatKw,
                    $renOption,
                    $remainingSlotCons,
                    $mandatoryPurchaseItems,
                    $mandatoryCost,
                    $hours,
                    $offerRates,
                    $allowed['slot'],
                    $includeFridayInFlat,
                    $rate,
                    $consumData,
                    $customer
                );

                if ($bestEvaluation === null || $eval['total_system_cost'] < $bestEvaluation['total_system_cost']) {
                    $bestEvaluation = $eval;
                }
            }
        }

        // ۸. تحلیل تکمیلی تجدیدپذیر برای نمایش علت تصمیم به کاربر
        $renewableAnalysis = $this->explainRenewableDecision(
            $bestEvaluation['renewable'],
            $consumption,
            $input['existing'] ?? [],
            $rate,
            $offerRates['renewable'],
            $allowed['renewable']
        );

        // ۹. ساخت جدول موازنه انرژی به تفکیک ۴ بازه
        $slotBalanceTable = $this->buildSlotBalanceTable(
            $consumption,
            $input['existing'] ?? [],
            $hours,
            $bestEvaluation,
            $rate
        );

        $optimalSystemCost = $bestEvaluation['total_system_cost'];
        $netSavings        = max(0, $baselineSystemCost - $optimalSystemCost);

        return [
            'purchases' => [
                'renewable' => $renewableAnalysis,
                'flat'      => $bestEvaluation['flat'],
                'slot'      => $bestEvaluation['slot'],
            ],
            'slot_balance'   => $slotBalanceTable,
            'simulated_bill' => $bestEvaluation['bill_result'], // شیء کامل BillResult
            'baseline_bill'  => $baselineBill,                  // شیء کامل BillResult حالت پایه
            'financial_summary' => [
                'mandatory_purchase_cost' => round($mandatoryCost),
                'new_renewable_cost'      => round($bestEvaluation['renewable']['cost']),
                'new_flat_cost'           => round($bestEvaluation['flat']['cost']),
                'new_slot_cost'           => round($bestEvaluation['slot']['cost']),
                'total_new_purchase_cost' => round($bestEvaluation['new_purchase_cost']),
                'simulated_bill_payable'  => round($bestEvaluation['bill_result']->currentPeriodTotal()),
                'simulated_transit_total' => round($bestEvaluation['bill_result']->transitPriceWithTax()),
                'optimal_total_outflow'   => round($optimalSystemCost),
                'baseline_total_outflow'  => round($baselineSystemCost),
                'net_profit'              => round($netSavings),
                'profit_percent'          => $baselineSystemCost > 0
                    ? round(($netSavings / $baselineSystemCost) * 100, 2)
                    : 0,
            ],
            'applied_hours' => $hours,
            'applied_rates' => $rate->toArray(),
        ];
    }

    /**
     * ارزیابی دقیق یک ترکیب از (تجدیدپذیر + بار ثابت + بار بازه‌ای) با اجرای مستقیم BillEngine
     */
    protected function evaluateCombination(
        float $flatKw,
        array $renOption,
        array $remainingSlotCons,
        array $mandatoryPurchaseItems,
        float $mandatoryCost,
        array $hours,
        array $offerRates,
        bool $slotAllowed,
        bool $includeFridayInFlat,
        Rate $rate,
        ConsumData $consumData,
        Customer $customer
    ): array {
        $activeFlatSlots = $includeFridayInFlat ? self::SLOTS : ['mid', 'peak', 'low'];

        // ۱. محاسبه انرژی بار ثابت در هر بازه بر اساس ساعت آن بازه
        $flatSlotsKwh = [];
        $totalFlatKwh = 0.0;
        foreach (self::SLOTS as $s) {
            $fKwh = in_array($s, $activeFlatSlots, true) ? round($flatKw * $hours[$s], 2) : 0.0;
            $flatSlotsKwh[$s] = $fKwh;
            $totalFlatKwh += $fKwh;
        }
        $flatCost = round($totalFlatKwh * $offerRates['flat']);

        // ۲. تصمیم‌گیری خرید بار بازه‌ای برای کسری باقیمانده هر بازه
        $slotSlotsKwh = ['mid' => 0.0, 'peak' => 0.0, 'low' => 0.0, 'friday' => 0.0];
        $totalSlotKwh = 0.0;
        $slotCost     = 0.0;

        if ($slotAllowed) {
            foreach (self::SLOTS as $s) {
                $deficit = max(0, $remainingSlotCons[$s] - $flatSlotsKwh[$s]);
                $sRate   = $offerRates[$s];

                if ($deficit > 0 && $sRate > 0) {
                    // مقایسه دقیق با BillEngine: آیا خرید این کسری با نرخ بازه‌ای، جمع کل هزینه را کاهش می‌دهد؟
                    $costIfNotBought = $this->testSingleSlotWithEngine(
                        $s, 0.0, $sRate, $flatSlotsKwh, $offerRates['flat'], $renOption, $mandatoryPurchaseItems, $rate, $consumData, $customer
                    );
                    $costIfBought = $this->testSingleSlotWithEngine(
                        $s, $deficit, $sRate, $flatSlotsKwh, $offerRates['flat'], $renOption, $mandatoryPurchaseItems, $rate, $consumData, $customer
                    );

                    if ($costIfBought < $costIfNotBought) {
                        $slotSlotsKwh[$s] = round($deficit, 2);
                        $totalSlotKwh    += $slotSlotsKwh[$s];
                        $slotCost        += round($slotSlotsKwh[$s] * $sRate);
                    }
                }
            }
        }

        // ۳. ساخت کالکشن PurchaseData و اجرای نهایی BillEngine برای این سناریو
        $allItems = $mandatoryPurchaseItems;

        if ($renOption['total_kwh'] > 0) {
            $allItems[] = new PurchaseData(
                peak:       $renOption['slots']['peak'],
                mid:        $renOption['slots']['mid'],
                low:        $renOption['slots']['low'],
                friday:     $renOption['slots']['friday'],
                rate:       $renOption['rate'],
                ratePeak:   $renOption['rate'],
                rateMid:    $renOption['rate'],
                rateLow:    $renOption['rate'],
                rateFriday: $renOption['rate'],
                type:       Purchase::TYPE_GREEN_BOURSE ?? 3
            );
        }

        if ($totalFlatKwh > 0) {
            $allItems[] = new PurchaseData(
                peak:       $flatSlotsKwh['peak'],
                mid:        $flatSlotsKwh['mid'],
                low:        $flatSlotsKwh['low'],
                friday:     $flatSlotsKwh['friday'],
                rate:       $offerRates['flat'],
                ratePeak:   $offerRates['flat'],
                rateMid:    $offerRates['flat'],
                rateLow:    $offerRates['flat'],
                rateFriday: $offerRates['flat'],
                type:       Purchase::TYPE_BOURSE ?? 2
            );
        }

        if ($totalSlotKwh > 0) {
            $avgSlotRate = ($totalSlotKwh > 0) ? round($slotCost / $totalSlotKwh, 2) : 0;
            $allItems[] = new PurchaseData(
                peak:       $slotSlotsKwh['peak'],
                mid:        $slotSlotsKwh['mid'],
                low:        $slotSlotsKwh['low'],
                friday:     $slotSlotsKwh['friday'],
                rate:       $avgSlotRate,
                ratePeak:   $offerRates['peak'],
                rateMid:    $offerRates['mid'],
                rateLow:    $offerRates['low'],
                rateFriday: $offerRates['friday'],
                type:       Purchase::TYPE_BILATERAL ?? 1
            );
        }

        $bag        = new PurchasesBag($allItems);
        $billResult = (new BillEngine($rate, $consumData, $bag, $customer))->calculate();

        $newPurchaseCost = $renOption['cost'] + $flatCost + $slotCost;
        $billOutflow     = $this->getBillPayableWithTransit($billResult);
        $totalSystemCost = $mandatoryCost + $newPurchaseCost + $billOutflow;

        return [
            'renewable'         => $renOption,
            'flat'              => [
                'power_kw'       => round($flatKw, 2),
                'total_kwh'      => round($totalFlatKwh, 2),
                'rate'           => $offerRates['flat'],
                'cost'           => $flatCost,
                'include_friday' => $includeFridayInFlat,
                'slots'          => $flatSlotsKwh,
            ],
            'slot'              => [
                'total_kwh' => round($totalSlotKwh, 2),
                'cost'      => $slotCost,
                'slots'     => $slotSlotsKwh,
                'rates'     => [
                    'mid'    => $offerRates['mid'],
                    'peak'   => $offerRates['peak'],
                    'low'    => $offerRates['low'],
                    'friday' => $offerRates['friday'],
                ],
            ],
            'bill_result'       => $billResult,
            'new_purchase_cost' => $newPurchaseCost,
            'total_system_cost' => $totalSystemCost,
        ];
    }

    /**
     * تست سریع اثر خرید بازه‌ای یک بازه روی BillEngine
     */
    protected function testSingleSlotWithEngine(
        string $slot,
        float $slotKwh,
        float $slotRate,
        array $flatSlotsKwh,
        float $flatRate,
        array $renOption,
        array $mandatoryItems,
        Rate $rate,
        ConsumData $consumData,
        Customer $customer
    ): float {
        $items = $mandatoryItems;

        if ($renOption['total_kwh'] > 0) {
            $items[] = new PurchaseData(
                peak: $renOption['slots']['peak'], mid: $renOption['slots']['mid'],
                low: $renOption['slots']['low'], friday: $renOption['slots']['friday'],
                rate: $renOption['rate'], ratePeak: $renOption['rate'], rateMid: $renOption['rate'],
                rateLow: $renOption['rate'], rateFriday: $renOption['rate'],
                type: Purchase::TYPE_GREEN_BOURSE ?? 3
            );
        }

        if (array_sum($flatSlotsKwh) > 0) {
            $items[] = new PurchaseData(
                peak: $flatSlotsKwh['peak'], mid: $flatSlotsKwh['mid'],
                low: $flatSlotsKwh['low'], friday: $flatSlotsKwh['friday'],
                rate: $flatRate, ratePeak: $flatRate, rateMid: $flatRate,
                rateLow: $flatRate, rateFriday: $flatRate,
                type: Purchase::TYPE_BOURSE ?? 2
            );
        }

        if ($slotKwh > 0) {
            $sArr = ['mid' => 0.0, 'peak' => 0.0, 'low' => 0.0, 'friday' => 0.0];
            $sArr[$slot] = $slotKwh;
            $items[] = new PurchaseData(
                peak: $sArr['peak'], mid: $sArr['mid'], low: $sArr['low'], friday: $sArr['friday'],
                rate: $slotRate, ratePeak: $slotRate, rateMid: $slotRate, rateLow: $slotRate, rateFriday: $slotRate,
                type: Purchase::TYPE_BILATERAL ?? 1
            );
        }

        $bag  = new PurchasesBag($items);
        $bill = (new BillEngine($rate, $consumData, $bag, $customer))->calculate();

        return ($slotKwh * $slotRate) + $this->getBillPayableWithTransit($bill);
    }

    /**
     * ساخت گزینه‌های کاندید برای تجدیدپذیر (۰ یا پوشش کامل سهمیه ماده ۱۶)
     */
    protected function buildRenewableCandidates(
        array $consumption,
        array $existing,
        Rate $rate,
        float $offerRate,
        bool $isAllowed
    ): array {
        $zeroOption = [
            'total_kwh' => 0.0,
            'rate'      => $offerRate,
            'cost'      => 0.0,
            'slots'     => ['mid' => 0.0, 'peak' => 0.0, 'low' => 0.0, 'friday' => 0.0],
        ];

        if (!$isAllowed || $offerRate <= 0) {
            return [$zeroOption];
        }

        $made16Percent = $rate->made16Percent(); // مثلاً 4 یا 5 درصد
        $totalCons     = array_sum($consumption);
        $requiredTotal = round($totalCons * ($made16Percent / 100), 2);
        $existingRen   = max(0, (float) ($existing['renewable'] ?? 0));
        $neededTotal   = max(0, $requiredTotal - $existingRen);

        if ($neededTotal <= 0) {
            return [$zeroOption];
        }

        // توزیع خرید تجدیدپذیر بین بازه‌ها به نسبت مصرف
        $slots = ['mid' => 0.0, 'peak' => 0.0, 'low' => 0.0, 'friday' => 0.0];
        if ($totalCons > 0) {
            foreach (self::SLOTS as $s) {
                $slots[$s] = round($neededTotal * ($consumption[$s] / $totalCons), 2);
            }
        }

        $fullOption = [
            'total_kwh' => round(array_sum($slots), 2),
            'rate'      => $offerRate,
            'cost'      => round(array_sum($slots) * $offerRate),
            'slots'     => $slots,
        ];

        return [$zeroOption, $fullOption];
    }

    /**
     * تولید نقاط شکست (Breakpoints) توان بار ثابت (kW)
     */
    protected function buildFlatPowerCandidates(
        array $remainingSlotCons,
        array $hours,
        bool $flatAllowed,
        bool $includeFridayInFlat,
        bool $enforceBasket
    ): array {
        if (!$flatAllowed) {
            return [0.0];
        }

        $activeSlots = $includeFridayInFlat ? self::SLOTS : ['mid', 'peak', 'low'];
        $breakpoints = [];

        foreach ($activeSlots as $s) {
            $h = $hours[$s] ?? 0;
            if ($h > 0 && $remainingSlotCons[$s] > 0) {
                // توان دقیقی که در آن بازه $s صددرصد اشباع می‌شود
                $breakpoints[] = round($remainingSlotCons[$s] / $h, 4);
            }
        }

        sort($breakpoints);
        $breakpoints = array_values(array_unique($breakpoints));

        if (empty($breakpoints)) {
            return [0.0];
        }

        // اگر الزام سبد خرید فعال باشد، حتماً ابتدا باید حداقل پایه بار ثابت تخصیص یابد (حذف نقطه 0)
        if ($enforceBasket) {
            return $breakpoints;
        }

        return array_merge([0.0], $breakpoints);
    }

    /**
     * تبدیل آرایه چندردیفه خریدهای اجباری/قبلی به اشیاء PurchaseData
     */
    protected function buildMandatoryPurchaseItems(array $existingRows): array
    {
        $items = [];

        foreach ($existingRows as $row) {
            $mid    = max(0, (float) ($row['mid_usage'] ?? 0));
            $peak   = max(0, (float) ($row['peak_usage'] ?? 0));
            $low    = max(0, (float) ($row['low_usage'] ?? 0));
            $friday = max(0, (float) ($row['friday_usage'] ?? 0));
            $rate   = max(0, (float) ($row['rate'] ?? 0));
            $type   = (int) ($row['type'] ?? Purchase::TYPE_BILATERAL);

            if (($mid + $peak + $low + $friday) > 0) {
                $items[] = new PurchaseData(
                    peak:       $peak,
                    mid:        $mid,
                    low:        $low,
                    friday:     $friday,
                    rate:       $rate,
                    ratePeak:   (float) ($row['peak_rate'] ?? $rate),
                    rateMid:    (float) ($row['mid_rate'] ?? $rate),
                    rateLow:    (float) ($row['low_rate'] ?? $rate),
                    rateFriday: (float) ($row['friday_rate'] ?? $rate),
                    type:       $type
                );
            }
        }

        return $items;
    }

    protected function calculatePurchaseItemsCost(array $items): float
    {
        $sum = 0.0;
        foreach ($items as $p) {
            $sum += ($p->mid * ($p->rateMid ?? $p->rate))
                + ($p->peak * ($p->ratePeak ?? $p->rate))
                + ($p->low * ($p->rateLow ?? $p->rate))
                + ($p->friday * ($p->rateFriday ?? $p->rate));
        }
        return round($sum);
    }

    protected function getBillPayableWithTransit(BillResult $bill): float
    {
        return (float) $bill->currentPeriodTotal();
    }

    /**
     * اعمال ویرایش‌های کاربر روی آرایه Rate
     */
    protected function buildModifiedRateArray(array $baseRateData, array $input): array
    {
        $customRates = $input['custom_rates'] ?? [];
        $hours       = $input['hours'] ?? [];

        $merged = array_merge($baseRateData, $customRates);

        if (isset($hours['mid']))    $merged['mid_hour_count']    = (int) $hours['mid'];
        if (isset($hours['peak']))   $merged['peak_hour_count']   = (int) $hours['peak'];
        if (isset($hours['low']))    $merged['low_hour_count']    = (int) $hours['low'];
        if (isset($hours['friday'])) $merged['friday_hour_count'] = (int) $hours['friday'];

        return $merged;
    }

    protected function explainRenewableDecision(
        array $chosenRen,
        array $consumption,
        array $existing,
        Rate $rate,
        float $offerRate,
        bool $isAllowed
    ): array {
        $percent       = $rate->made16Percent();
        $totalCons     = array_sum($consumption);
        $requiredKwh   = round($totalCons * ($percent / 100), 2);
        $existingKwh   = max(0, (float) ($existing['renewable'] ?? 0));
        $neededKwh     = max(0, $requiredKwh - $existingKwh);
        $penaltyRate   = $rate->renewableRate();
        $fuelRelief    = $rate->powerPlantFuel();
        $approxBenefit = round(($penaltyRate + $fuelRelief) * 1.1); // به همراه اثر مالیات و معافیت‌ها

        $reason = match (true) {
            !$isAllowed => 'خرید تجدیدپذیر در تنظیمات سبد غیرفعال شده است.',
            $neededKwh <= 0 => 'تعهد ماده ۱۶ قبلاً از طریق خریدهای اجباری پوشش داده شده است.',
            $chosenRen['total_kwh'] > 0 => "خرید به صرفه است: نرخ پیشنهادی (" . number_format($offerRate) . " ریال) از مجموع معافیت جریمه ماده ۱۶، معافیت سوخت نیروگاهی و مابه‌التفاوت کمتر است.",
            default => "عدم خرید به صرفه‌تر است: نرخ پیشنهادی (" . number_format($offerRate) . " ریال) بالاتر از سقف صرفه‌جویی در صورتحساب (" . number_format($approxBenefit) . " ریال) است."
        };

        return array_merge($chosenRen, [
            'obligation_percent' => $percent,
            'required_kwh'       => $requiredKwh,
            'existing_kwh'       => $existingKwh,
            'needed_kwh'         => $neededKwh,
            'penalty_rate'       => $penaltyRate,
            'fuel_relief_rate'   => round($fuelRelief),
            'reason'             => $reason,
        ]);
    }

    protected function buildSlotBalanceTable(
        array $consumption,
        array $existing,
        array $hours,
        array $bestEvaluation,
        Rate $rate
    ): array {
        $unUsedRates = $rate->unUsedRate(); // ۷۵٪ نرخ تابلو اول بورس از کلاس Rate
        $niabatRates = $rate->niabatRate(); // نرخ نیابت انرژی از کلاس Rate
        $rows = [];

        foreach (self::SLOTS as $s) {
            $gross   = $consumption[$s];
            $exist   = (float) ($existing[$s] ?? 0);
            $ren     = (float) ($bestEvaluation['renewable']['slots'][$s] ?? 0);
            $flat    = (float) ($bestEvaluation['flat']['slots'][$s] ?? 0);
            $slotBuy = (float) ($bestEvaluation['slot']['slots'][$s] ?? 0);

            $totalBought = $exist + $ren + $flat + $slotBuy;
            $unmetGrid   = max(0, $gross - $totalBought);
            $unusedKwh   = max(0, $totalBought - $gross);
            $refundRate  = (float) ($unUsedRates[$s] ?? 0);

            $rows[$s] = [
                'label'             => self::SLOT_LABELS[$s],
                'hours'             => $hours[$s],
                'gross_consumption' => $gross,
                'existing_kwh'      => $exist,
                'renewable_kwh'     => $ren,
                'flat_kwh'          => $flat,
                'slot_kwh'          => $slotBuy,
                'total_purchased'   => round($totalBought, 2),
                'unmet_grid_kwh'    => round($unmetGrid, 2),
                'niabat_rate'       => round($niabatRates[$s] ?? 0),
                'unused_kwh'        => round($unusedKwh, 2),
                'refund_rate_75'    => round($refundRate),
                'refund_credit'     => round($unusedKwh * $refundRate),
            ];
        }

        return $rows;
    }
}
