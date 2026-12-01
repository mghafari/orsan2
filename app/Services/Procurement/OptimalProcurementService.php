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
use InvalidArgumentException;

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
     * طراحی بهترین سبد خرید با کمترین مجموع هزینه (خرید + صورتحساب + ترانزیت + مالیات)
     *
     * @throws InvalidArgumentException
     */
    public function optimize(Customer $customer, array $baseRateData, array $input): array
    {
        // ۱. اعمال تغییرات کاربر روی ساعات دوره و نرخ‌های پایه شیء Rate
        $mergedRateArray = $this->buildModifiedRateArray($baseRateData, $input);
        $rate            = new Rate($mergedRateArray);
        $vatMultiplier   = $this->getVatMultiplier($rate);

        // استخراج ساعات کل دوره به تفکیک بازه
        $hours = [
            'mid'    => max(0.0, (float) ($input['hours']['mid'] ?? $mergedRateArray['mid_hour_count'] ?? 240)),
            'peak'   => max(0.0, (float) ($input['hours']['peak'] ?? $mergedRateArray['peak_hour_count'] ?? 120)),
            'low'    => max(0.0, (float) ($input['hours']['low'] ?? $mergedRateArray['low_hour_count'] ?? 240)),
            'friday' => max(0.0, (float) ($input['hours']['friday'] ?? $mergedRateArray['friday_hour_count'] ?? 60)),
        ];

        // ۲. ساخت ConsumData از روی مصرف ارسالی کاربر
        $consumption = [
            'mid'    => max(0.0, (float) ($input['consumption']['mid'] ?? 0)),
            'peak'   => max(0.0, (float) ($input['consumption']['peak'] ?? 0)),
            'low'    => max(0.0, (float) ($input['consumption']['low'] ?? 0)),
            'friday' => max(0.0, (float) ($input['consumption']['friday'] ?? 0)),
        ];

        $contractPower = (float) ($input['contract_power'] ?? $customer->contracted_demand ?? 0);
        $usePower      = (float) ($input['use_power'] ?? $contractPower);

        $tempConsumptionModel = new Consumption([
            'customer_id'         => $customer->id,
            'period_id'           => $input['period_id'] ?? null,
            'all_mid_use'         => $consumption['mid'],
            'all_pik_use'         => $consumption['peak'],
            'all_low_use'         => $consumption['low'],
            'all_friday_use'      => $consumption['friday'],
            'reactive_use'        => (float) ($input['reactive_use'] ?? 0),
            'contract_power'      => $contractPower,
            'use_power'           => $usePower,
            'apply_abuse_penalty' => filter_var(
                $input['apply_abuse_penalty'] ?? true,
                FILTER_VALIDATE_BOOLEAN
            ),
            // مشاور همیشه قبض انرژی و ترانزیت را جداگانه شبیه‌سازی می‌کند
            // تا جمع هزینه همه سناریوها روی یک مبنای واحد باشد.
            'billing_structure_type' => ConsumData::BILLING_SEPARATE,
            'debt'                   => 0,
            'adjustment'             => 0,
            'adjustment_type'        => 0,
        ]);
        $consumData = ConsumData::fromModel($tempConsumptionModel);

        // ۳. نرمال‌سازی خریدهای اجباری/قبلی مشترک
        $existingRows           = $input['existing_purchases'] ?? $input['existing'] ?? [];
        $normalizedExisting     = $this->normalizeExistingPurchases($existingRows);
        $mandatoryPurchaseItems = $normalizedExisting['items'];
        $mandatoryCost          = $normalizedExisting['cost'];
        $mandatoryVat           = round($mandatoryCost * ($vatMultiplier - 1));
        $existingSlotTotals     = $normalizedExisting['slot_kwh'];
        $existingRenewableKwh   = $normalizedExisting['renewable_kwh'];

        // ۴. محاسبه صورتحساب پایه (فقط با خریدهای اجباری قبلی)
        $baselineBag        = new PurchasesBag($mandatoryPurchaseItems);
        $baselineBill       = (new BillEngine($rate, $consumData, $baselineBag, $customer))->calculate();
        $baselineSystemCost = $mandatoryCost + $mandatoryVat + $this->getBillPayableWithTransit($baselineBill);

        // ۵. آماده‌سازی نرخ‌های پیشنهادی خرید جدید (نرخ اوج جمعه = نرخ اوج بار)
        $offerRates = [
            'renewable' => max(0.0, (float) ($input['offer_rates']['renewable'] ?? 0)),
            'flat'      => max(0.0, (float) ($input['offer_rates']['flat'] ?? 0)),
            'mid'       => max(0.0, (float) ($input['offer_rates']['mid'] ?? 0)),
            'peak'      => max(0.0, (float) ($input['offer_rates']['peak'] ?? 0)),
            'low'       => max(0.0, (float) ($input['offer_rates']['low'] ?? 0)),
            'friday'    => max(0.0, (float) ($input['offer_rates']['peak'] ?? 0)),
        ];

        $allowed = [
            'renewable' => filter_var($input['allowed']['renewable'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'flat'      => filter_var($input['allowed']['flat'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'slot'      => filter_var($input['allowed']['slot'] ?? true, FILTER_VALIDATE_BOOLEAN),
        ];

        $includeFridayInFlat = filter_var($input['include_friday_in_flat'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $enforceBasket       = filter_var($input['enforce_basket'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $zeroGridSupply      = filter_var($input['zero_grid_supply'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($zeroGridSupply) {
            $this->validateZeroGridConstraints(
                $consumption,
                $existingSlotTotals,
                $hours,
                $offerRates,
                $allowed,
                $includeFridayInFlat,
                $enforceBasket
            );
        }

        // ۶. تولید کاندیداهای خرید تجدیدپذیر (عدم خرید یا پوشش تعهد ماده ۱۶ به صورت بار ثابت)
        $renewableCandidates = $this->buildRenewableCandidates(
            $consumption,
            $hours,
            $existingRenewableKwh,
            $rate,
            $offerRates['renewable'],
            $allowed['renewable'],
            $includeFridayInFlat
        );

        // ۷. جستجوی شبکه نقاط عطف (Piecewise Breakpoints) برای یافتن کمترین هزینه کل
        $bestEvaluation = null;

        foreach ($renewableCandidates as $renOption) {
            // کسری خالص مصرف هر بازه پس از کسر خریدهای قبلی و تجدیدپذیر
            $remainingSlotCons = [];
            foreach (self::SLOTS as $s) {
                $existSlot = $existingSlotTotals[$s] ?? 0.0;
                $renSlot   = (float) ($renOption['slots'][$s] ?? 0.0);
                $remainingSlotCons[$s] = max(0.0, $consumption[$s] - $existSlot - $renSlot);
            }

            $canBuyFlat = $allowed['flat'] && ($offerRates['flat'] > 0);

            $flatKwCandidates = $this->buildFlatPowerCandidates(
                $remainingSlotCons,
                $hours,
                $canBuyFlat,
                $includeFridayInFlat,
                $enforceBasket && $canBuyFlat,
                $contractPower
            );

            foreach ($flatKwCandidates as $flatKw) {
                $eval = $this->evaluateCombination(
                    $flatKw,
                    $renOption,
                    $remainingSlotCons,
                    $mandatoryPurchaseItems,
                    $mandatoryCost,
                    $mandatoryVat,
                    $hours,
                    $offerRates,
                    $allowed['slot'],
                    $includeFridayInFlat,
                    $enforceBasket,
                    $zeroGridSupply,
                    $rate,
                    $consumData,
                    $customer
                );

                // در حالت zeroGridSupply، ترکیب‌هایی که نتوانند تامین شبکه را صفر کنند null برمی‌گردانند
                if ($eval === null) {
                    continue;
                }

                if ($bestEvaluation === null) {
                    $bestEvaluation = $eval;
                    continue;
                }

                $costDiff = $bestEvaluation['economic_outflow'] - $eval['economic_outflow'];

                // انتخاب سناریوی ارزان‌تر؛ و در صورت تساوی هزینه (اختلاف کمتر از ۱۰۰۰ ریال)، اولویت با بار ثابت کمتر (تامین بازه‌ای)
                $isStrictlyCheaper = $costDiff > 1000;
                $isTieWithLessFlat = (abs($costDiff) <= 1000) && ($eval['flat']['power_kw'] < $bestEvaluation['flat']['power_kw']);

                if ($isStrictlyCheaper || $isTieWithLessFlat) {
                    $bestEvaluation = $eval;
                }
            }
        }

        if ($bestEvaluation === null) {
            throw new InvalidArgumentException(
                'با قیود و نرخ‌های فعلی (از جمله سقف قدرت قراردادی یا کانال‌های مجاز)، امکان صفر کردن کامل تأمین از شبکه وجود ندارد. لطفاً کانال «بار بازه‌ای» و نرخ‌های آن یا سقف قدرت قراردادی را بررسی کنید.'
            );
        }

        // ۸. تحلیل تکمیلی تجدیدپذیر برای نمایش علت تصمیم به کاربر
        $renewableAnalysis = $this->explainRenewableDecision(
            $bestEvaluation['renewable'],
            $consumption,
            $existingRenewableKwh,
            $rate,
            $offerRates['renewable'],
            $allowed['renewable']
        );

        // ۹. ساخت جدول موازنه انرژی به تفکیک ۴ بازه
        $slotBalanceTable = $this->buildSlotBalanceTable(
            $consumption,
            $existingSlotTotals,
            $hours,
            $bestEvaluation,
            $rate
        );

        $optimalSystemCost = $bestEvaluation['total_system_cost'];
        $rawDiff           = $baselineSystemCost - $optimalSystemCost;
        $netSavings        = max(0.0, $rawDiff);

        return [
            'purchases' => [
                'renewable' => $renewableAnalysis,
                'flat'      => $bestEvaluation['flat'],
                'slot'      => $bestEvaluation['slot'],
            ],
            'slot_balance'   => $slotBalanceTable,
            'simulated_bill' => $bestEvaluation['bill_result'],
            'baseline_bill'  => $baselineBill,
            'financial_summary' => [
                'mandatory_purchase_cost' => round($mandatoryCost),
                'mandatory_purchase_vat'  => round($mandatoryVat),
                'new_renewable_cost'      => round($bestEvaluation['renewable']['cost']),
                'new_flat_cost'           => round($bestEvaluation['flat']['cost']),
                'new_slot_cost'           => round($bestEvaluation['slot']['cost']),
                'total_new_purchase_cost' => round($bestEvaluation['new_purchase_cost']),
                'new_purchase_vat'        => round($bestEvaluation['new_purchase_vat']),
                'simulated_bill_payable'  => round($bestEvaluation['bill_result']->currentPeriodTotal()),
                'simulated_transit_total' => round($bestEvaluation['bill_result']->transitPriceWithTax()),
                'optimal_total_outflow'   => round($optimalSystemCost),
                'baseline_total_outflow'  => round($baselineSystemCost),
                'net_profit'              => round($netSavings),
                'raw_net_diff'            => round($rawDiff),
                'is_profitable'           => $rawDiff >= 0,
                'zero_grid_supply'        => $zeroGridSupply,
                'profit_percent'          => $baselineSystemCost > 0
                    ? round(($rawDiff / $baselineSystemCost) * 100, 2)
                    : 0,
            ],
            'constraints' => [
                'zero_grid_supply'       => $zeroGridSupply,
                'include_friday_in_flat' => $includeFridayInFlat,
                'enforce_basket'         => $enforceBasket,
            ],
            'applied_hours' => $hours,
            'applied_rates' => $rate->toArray(),
        ];
    }

    /**
     * بررسی پیشینی امکان صفر شدن تأمین از شبکه با توجه به کانال‌های مجاز و نرخ‌های پیشنهادی
     *
     * @throws InvalidArgumentException
     */
    protected function validateZeroGridConstraints(
        array $consumption,
        array $existingSlotTotals,
        array $hours,
        array $offerRates,
        array $allowed,
        bool $includeFridayInFlat,
        bool $enforceBasket
    ): void {
        $netConsumption = [];
        foreach (self::SLOTS as $s) {
            $netConsumption[$s] = max(0.0, round(($consumption[$s] ?? 0.0) - ($existingSlotTotals[$s] ?? 0.0), 2));
        }

        // اگر کل مصرف از طریق خریدهای قبلی پوشش داده شده باشد، نیازی به خرید جدید نیست
        if (array_sum($netConsumption) <= 0.05) {
            return;
        }

        $canUseFlat = $allowed['flat'] && ($offerRates['flat'] > 0);
        $canUseSlot = $allowed['slot'];
        $canUseRen  = $allowed['renewable'] && ($offerRates['renewable'] > 0);

        if ($enforceBasket && !$canUseFlat) {
            throw new InvalidArgumentException(
                'با فعال بودن «الزام سبد (ثابت ◄ بازه‌ای)»، گزینه «بار ثابت» همراه با نرخ معتبر نیز باید فعال باشد.'
            );
        }

        if (!$canUseFlat && !$canUseSlot && !$canUseRen) {
            throw new InvalidArgumentException(
                'برای الزام صفر شدن تأمین از شبکه، حداقل یکی از کانال‌های خرید (بار ثابت یا بار بازه‌ای) همراه با نرخ معتبر باید فعال باشد.'
            );
        }

        // بررسی پوشش‌پذیری تک‌تک بازه‌های دارای مصرف باقیمانده
        $activeFlatSlots = $includeFridayInFlat ? self::SLOTS : ['mid', 'peak', 'low'];

        foreach (self::SLOTS as $s) {
            if ($netConsumption[$s] <= 0.05) {
                continue;
            }

            $coveredByFlat = $canUseFlat && in_array($s, $activeFlatSlots, true) && (($hours[$s] ?? 0) > 0);
            $coveredBySlot = $canUseSlot && (($offerRates[$s] ?? 0) > 0);

            if (!$coveredByFlat && !$coveredBySlot) {
                if ($s === 'friday' && !$includeFridayInFlat) {
                    throw new InvalidArgumentException(
                        'مشترک در «اوج جمعه» مصرف دارد؛ برای صفر شدن تأمین از شبکه، یا گزینه «جمعه در بار ثابت» را فعال کنید یا «بار بازه‌ای» را با نرخ اوج‌بار مجاز نمایید.'
                    );
                }

                $slotName = self::SLOT_LABELS[$s] ?? $s;
                throw new InvalidArgumentException(
                    "امکان پوشش کامل مصرف بازه «{$slotName}» وجود ندارد؛ برای صفر شدن تأمین از شبکه، نرخ بار ثابت یا نرخ بازه‌ای «{$slotName}» را وارد کنید."
                );
            }
        }
    }

    /**
     * ارزیابی دقیق یک ترکیب از (تجدیدپذیر + بار ثابت + بار بازه‌ای) با BillEngine
     */
    protected function evaluateCombination(
        float $flatKw,
        array $renOption,
        array $remainingSlotCons,
        array $mandatoryPurchaseItems,
        float $mandatoryCost,
        float $mandatoryVat,
        array $hours,
        array $offerRates,
        bool $slotAllowed,
        bool $includeFridayInFlat,
        bool $enforceBasket,
        bool $zeroGridSupply,
        Rate $rate,
        ConsumData $consumData,
        Customer $customer
    ): ?array {
        $activeFlatSlots = $includeFridayInFlat ? self::SLOTS : ['mid', 'peak', 'low'];
        $vatMultiplier   = $this->getVatMultiplier($rate);

        // ۱. محاسبه انرژی بار ثابت در هر بازه
        $flatSlotsKwh = [];
        $totalFlatKwh = 0.0;
        foreach (self::SLOTS as $s) {
            $fKwh = in_array($s, $activeFlatSlots, true) ? round($flatKw * $hours[$s], 2) : 0.0;

            // جلوگیری از کسری کاذب ناشی از گردکردن اعشاری نقطه شکست
            if (abs(($remainingSlotCons[$s] ?? 0.0) - $fKwh) < 0.05) {
                $fKwh = round((float) ($remainingSlotCons[$s] ?? 0.0), 2);
            }

            $flatSlotsKwh[$s] = $fKwh;
            $totalFlatKwh += $fKwh;
        }
        $flatCost = round($totalFlatKwh * $offerRates['flat']);

        // ۲. تصمیم‌گیری خرید بار بازه‌ای تا سقف کسری خالص باقیمانده هر بازه
        $slotSlotsKwh = ['mid' => 0.0, 'peak' => 0.0, 'low' => 0.0, 'friday' => 0.0];
        $totalSlotKwh = 0.0;
        $slotCost     = 0.0;

        if ($zeroGridSupply) {
            // حالت الزام صفر شدن تأمین از شبکه: تمام کسری باقیمانده هر بازه باید خریداری شود
            foreach (self::SLOTS as $s) {
                $deficit = max(0.0, round(($remainingSlotCons[$s] ?? 0.0) - $flatSlotsKwh[$s], 2));
                if ($deficit <= 0.0) {
                    continue;
                }

                $sRate = (float) ($offerRates[$s] ?? 0.0);
                if (!$slotAllowed || $sRate <= 0) {
                    return null;
                }

                $slotSlotsKwh[$s] = $deficit;
                $totalSlotKwh    += $deficit;
                $slotCost        += round($deficit * $sRate);
            }
        } elseif ($slotAllowed) {
            // حالت اقتصادی آزاد: خرید بازه‌ای فقط در بازه‌هایی که مجموع هزینه را کاهش دهد
            $niabatRates  = $rate->niabatRate();
            $orderedSlots = self::SLOTS;
            usort($orderedSlots, fn(string $a, string $b) => ($niabatRates[$b] ?? 0) <=> ($niabatRates[$a] ?? 0));

            $currentOutflow = $this->calculateEconomicScenarioOutflow(
                $renOption,
                $flatSlotsKwh,
                $offerRates['flat'],
                $slotSlotsKwh,
                $offerRates,
                $remainingSlotCons,
                $mandatoryPurchaseItems,
                $rate,
                $consumData,
                $customer
            );

            foreach ($orderedSlots as $s) {
                $deficit = max(0.0, round(($remainingSlotCons[$s] ?? 0.0) - $flatSlotsKwh[$s], 2));
                $sRate   = (float) ($offerRates[$s] ?? 0.0);

                if ($deficit > 0 && $sRate > 0) {
                    $candidateSlots     = $slotSlotsKwh;
                    $candidateSlots[$s] = $deficit;

                    $candidateOutflow = $this->calculateEconomicScenarioOutflow(
                        $renOption,
                        $flatSlotsKwh,
                        $offerRates['flat'],
                        $candidateSlots,
                        $offerRates,
                        $remainingSlotCons,
                        $mandatoryPurchaseItems,
                        $rate,
                        $consumData,
                        $customer
                    );

                    if ($candidateOutflow < $currentOutflow) {
                        $slotSlotsKwh[$s] = $deficit;
                        $totalSlotKwh    += $deficit;
                        $slotCost        += round($deficit * $sRate);
                        $currentOutflow   = $candidateOutflow;
                    }
                }
            }
        }

        // بررسی شرط الزام سبد (ثابت ◄ بازه‌ای): در صورت خرید بازه‌ای باید بار ثابت نیز وجود داشته باشد
        if ($enforceBasket && $totalSlotKwh > 0 && $flatKw <= 0.0001) {
            return null;
        }

        // ۳. هزینه اقتصادی واقعی (بدون احتساب تخفیف مابه‌التفاوت روی مازاد مصرف‌نشده) جهت مقایسه عادلانه سناریوها
        $economicOutflow = $mandatoryCost + $mandatoryVat + $this->calculateEconomicScenarioOutflow(
                $renOption,
                $flatSlotsKwh,
                $offerRates['flat'],
                $slotSlotsKwh,
                $offerRates,
                $remainingSlotCons,
                $mandatoryPurchaseItems,
                $rate,
                $consumData,
                $customer
            );

        // ۴. اجرای نهایی BillEngine با مقادیر واقعی سبد انتخاب‌شده برای نمایش در صورتحساب
        $allItems = $this->assemblePurchaseItems(
            $mandatoryPurchaseItems,
            $renOption,
            $flatSlotsKwh,
            $offerRates['flat'],
            $slotSlotsKwh,
            $offerRates
        );

        $bag        = new PurchasesBag($allItems);
        $billResult = (new BillEngine($rate, $consumData, $bag, $customer))->calculate();

        $newPurchaseCost = $renOption['cost'] + $flatCost + $slotCost;
        $newPurchaseVat  = round($newPurchaseCost * ($vatMultiplier - 1));
        $billOutflow     = $this->getBillPayableWithTransit($billResult);
        $totalSystemCost = $mandatoryCost + $mandatoryVat + $newPurchaseCost + $newPurchaseVat + $billOutflow;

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
            'new_purchase_vat'  => $newPurchaseVat,
            'total_system_cost' => $totalSystemCost,
            'economic_outflow'  => $economicOutflow,
        ];
    }

    /**
     * محاسبه هزینه سناریو با تفکیک بخش مصرف‌شده (مشمول کاهش قبض) و بخش مازاد (مشمول بازخرید ۷۵٪)
     */
    protected function calculateEconomicScenarioOutflow(
        array $renOption,
        array $flatSlotsKwh,
        float $flatRate,
        array $slotSlotsKwh,
        array $offerRates,
        array $remainingSlotCons,
        array $mandatoryItems,
        Rate $rate,
        ConsumData $consumData,
        Customer $customer
    ): float {
        $vatMultiplier = $this->getVatMultiplier($rate);
        $unUsedRates   = $rate->unUsedRate();

        // جداسازی مقدار مصرف‌شده از مازاد عدم مصرف برای بار ثابت و بار بازه‌ای
        $consumedFlat         = ['mid' => 0.0, 'peak' => 0.0, 'low' => 0.0, 'friday' => 0.0];
        $consumedSlot         = ['mid' => 0.0, 'peak' => 0.0, 'low' => 0.0, 'friday' => 0.0];
        $surplusRefundWithVat = 0.0;

        foreach (self::SLOTS as $s) {
            $rem = $remainingSlotCons[$s] ?? 0.0;

            $cFlat        = min($flatSlotsKwh[$s] ?? 0.0, $rem);
            $remAfterFlat = max(0.0, $rem - $cFlat);
            $cSlot        = min($slotSlotsKwh[$s] ?? 0.0, $remAfterFlat);

            $consumedFlat[$s] = $cFlat;
            $consumedSlot[$s] = $cSlot;

            $totalNewInSlot = ($flatSlotsKwh[$s] ?? 0.0) + ($slotSlotsKwh[$s] ?? 0.0);
            $surplusInSlot  = max(0.0, $totalNewInSlot - ($cFlat + $cSlot));

            if ($surplusInSlot > 0) {
                $refundRate            = (float) ($unUsedRates[$s] ?? 0.0);
                $surplusRefundWithVat += ($surplusInSlot * $refundRate * $vatMultiplier);
            }
        }

        $items = $this->assemblePurchaseItems(
            $mandatoryItems,
            $renOption,
            $consumedFlat,
            $flatRate,
            $consumedSlot,
            $offerRates
        );

        $bag  = new PurchasesBag($items);
        $bill = (new BillEngine($rate, $consumData, $bag, $customer))->calculate();

        $totalFlatCost = array_sum($flatSlotsKwh) * $flatRate;
        $totalSlotCost = 0.0;
        foreach (self::SLOTS as $s) {
            $totalSlotCost += ($slotSlotsKwh[$s] ?? 0.0) * ($offerRates[$s] ?? 0.0);
        }

        $newPurchaseGross = ($renOption['cost'] + $totalFlatCost + $totalSlotCost) * $vatMultiplier;

        return $newPurchaseGross + $this->getBillPayableWithTransit($bill) - $surplusRefundWithVat;
    }

    /**
     * ساخت یکپارچه آرایه PurchaseData برای سناریو
     */
    protected function assemblePurchaseItems(
        array $mandatoryItems,
        array $renOption,
        array $flatSlotsKwh,
        float $flatRate,
        array $slotSlotsKwh,
        array $offerRates
    ): array {
        $items = $mandatoryItems;

        if (($renOption['total_kwh'] ?? 0) > 0) {
            $items[] = new PurchaseData(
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

        if (array_sum($flatSlotsKwh) > 0) {
            $items[] = new PurchaseData(
                peak:       $flatSlotsKwh['peak'],
                mid:        $flatSlotsKwh['mid'],
                low:        $flatSlotsKwh['low'],
                friday:     $flatSlotsKwh['friday'],
                rate:       $flatRate,
                ratePeak:   $flatRate,
                rateMid:    $flatRate,
                rateLow:    $flatRate,
                rateFriday: $flatRate,
                type:       Purchase::TYPE_BILATERAL ?? 1
            );
        }

        $totalSlotKwh = array_sum($slotSlotsKwh);
        if ($totalSlotKwh > 0) {
            $slotCost = 0.0;
            foreach (self::SLOTS as $s) {
                $slotCost += $slotSlotsKwh[$s] * $offerRates[$s];
            }
            $avgSlotRate = round($slotCost / $totalSlotKwh, 2);

            $items[] = new PurchaseData(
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

        return $items;
    }

    /**
     * ساخت گزینه‌های کاندید برای تجدیدپذیر (۰ یا پوشش کامل سهمیه ماده ۱۶ به صورت بار ثابت)
     */
    protected function buildRenewableCandidates(
        array $consumption,
        array $hours,
        float $existingRenewableKwh,
        Rate $rate,
        float $offerRate,
        bool $isAllowed,
        bool $includeFridayInFlat = false
    ): array {
        $zeroOption = [
            'power_kw'  => 0.0,
            'total_kwh' => 0.0,
            'rate'      => $offerRate,
            'cost'      => 0.0,
            'slots'     => ['mid' => 0.0, 'peak' => 0.0, 'low' => 0.0, 'friday' => 0.0],
        ];

        if (!$isAllowed || $offerRate <= 0) {
            return [$zeroOption];
        }

        $made16Percent = (float) $rate->made16Percent();
        $totalCons     = array_sum($consumption);
        $requiredTotal = round($totalCons * ($made16Percent / 100), 2);
        $neededTotal   = max(0.0, round($requiredTotal - $existingRenewableKwh, 2));

        if ($neededTotal <= 0) {
            return [$zeroOption];
        }

        $useFridayInRen = $includeFridayInFlat && (($consumption['friday'] ?? 0) > 0);
        $activeRenSlots = $useFridayInRen ? self::SLOTS : ['mid', 'peak', 'low'];

        $activeHours = 0.0;
        foreach ($activeRenSlots as $s) {
            $activeHours += (float) ($hours[$s] ?? 0);
        }

        if ($activeHours <= 0) {
            $activeRenSlots = self::SLOTS;
            $activeHours    = array_sum($hours);
        }

        $slots   = ['mid' => 0.0, 'peak' => 0.0, 'low' => 0.0, 'friday' => 0.0];
        $powerKw = 0.0;

        if ($activeHours > 0) {
            $powerKw      = $neededTotal / $activeHours;
            $allocatedSum = 0.0;
            $maxHourSlot  = $activeRenSlots[0];

            foreach ($activeRenSlots as $s) {
                if (($hours[$s] ?? 0) > ($hours[$maxHourSlot] ?? 0)) {
                    $maxHourSlot = $s;
                }
                $slots[$s]     = round($powerKw * ($hours[$s] ?? 0), 2);
                $allocatedSum += $slots[$s];
            }

            $roundingDiff = round($neededTotal - $allocatedSum, 2);
            if ($roundingDiff != 0.0) {
                $slots[$maxHourSlot] = round($slots[$maxHourSlot] + $roundingDiff, 2);
            }
        }

        $fullOption = [
            'power_kw'  => round($powerKw, 2),
            'total_kwh' => $neededTotal,
            'rate'      => $offerRate,
            'cost'      => round($neededTotal * $offerRate),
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
        bool $enforceBasket,
        float $contractPower = 0.0
    ): array {
        if (!$flatAllowed) {
            return [0.0];
        }

        $activeSlots = $includeFridayInFlat ? self::SLOTS : ['mid', 'peak', 'low'];
        $breakpoints = [];

        foreach ($activeSlots as $s) {
            $h = $hours[$s] ?? 0;
            if ($h > 0 && $remainingSlotCons[$s] > 0) {
                $kw = round($remainingSlotCons[$s] / $h, 4);
                if ($contractPower > 0) {
                    $kw = min($kw, $contractPower);
                }
                $breakpoints[] = $kw;
            }
        }

        sort($breakpoints);
        $breakpoints = array_values(array_unique($breakpoints));

        if (empty($breakpoints)) {
            return [0.0];
        }

        if ($enforceBasket) {
            return $breakpoints;
        }

        return array_merge([0.0], $breakpoints);
    }

    /**
     * نرمال‌سازی خریدهای قبلی: تولید PurchaseData، محاسبه هزینه، تجمیع بازه‌ها و تفکیک تجدیدپذیر
     */
    protected function normalizeExistingPurchases(array $existingRows): array
    {
        $items        = [];
        $totalCost    = 0.0;
        $slotKwh      = ['mid' => 0.0, 'peak' => 0.0, 'low' => 0.0, 'friday' => 0.0];
        $renewableKwh = 0.0;
        $greenType    = Purchase::TYPE_GREEN_BOURSE ?? 3;

        foreach ($existingRows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $mid    = max(0.0, (float) ($row['mid_usage'] ?? 0));
            $peak   = max(0.0, (float) ($row['peak_usage'] ?? 0));
            $low    = max(0.0, (float) ($row['low_usage'] ?? 0));
            $friday = max(0.0, (float) ($row['friday_usage'] ?? 0));
            $rate   = max(0.0, (float) ($row['rate'] ?? 0));
            $type   = (int) ($row['type'] ?? (Purchase::TYPE_BILATERAL ?? 1));

            $rowSum = $mid + $peak + $low + $friday;
            if ($rowSum <= 0) {
                continue;
            }

            $rateForSlot = static function (string $key) use ($row, $rate): float {
                $value = $row[$key] ?? null;

                return $value === null || $value === ''
                    ? $rate
                    : max(0.0, (float) $value);
            };

            $ratePeak   = $rateForSlot('peak_rate');
            $rateMid    = $rateForSlot('mid_rate');
            $rateLow    = $rateForSlot('low_rate');
            $rateFriday = $rateForSlot('friday_rate');

            $items[] = new PurchaseData(
                peak:       $peak,
                mid:        $mid,
                low:        $low,
                friday:     $friday,
                rate:       $rate,
                ratePeak:   $ratePeak,
                rateMid:    $rateMid,
                rateLow:    $rateLow,
                rateFriday: $rateFriday,
                type:       $type
            );

            $totalCost += ($mid * $rateMid) + ($peak * $ratePeak) + ($low * $rateLow) + ($friday * $rateFriday);

            $slotKwh['mid']    += $mid;
            $slotKwh['peak']   += $peak;
            $slotKwh['low']    += $low;
            $slotKwh['friday'] += $friday;

            if ($type === $greenType) {
                $renewableKwh += $rowSum;
            }
        }

        return [
            'items'         => $items,
            'cost'          => round($totalCost),
            'slot_kwh'      => $slotKwh,
            'renewable_kwh' => round($renewableKwh, 2),
        ];
    }

    protected function getBillPayableWithTransit(BillResult $bill): float
    {
        // در مبنای ثابت مشاور، currentPeriodTotal شامل ترانزیت نیست؛
        // هزینه ترانزیت و مالیاتش همیشه جداگانه به جمع سناریو اضافه می‌شود.
        return (float) $bill->currentPeriodTotal() + (float) $bill->transitPriceWithTax();
    }

    protected function getVatMultiplier(Rate $rate): float
    {
        $taxPercent = method_exists($rate, 'taxPercent')
            ? (float) $rate->taxPercent()
            : (float) ($rate->toArray()['tax_percent'] ?? $rate->toArray()['tax'] ?? 10.0);

        return 1 + ($taxPercent / 100);
    }

    protected function buildModifiedRateArray(array $baseRateData, array $input): array
    {
        $customRates = $input['custom_rates'] ?? [];
        $hours       = $input['hours'] ?? [];

        $merged = array_merge($baseRateData, $customRates);

        if (isset($hours['mid']))    $merged['mid_hour_count']    = (int) round($hours['mid']);
        if (isset($hours['peak']))   $merged['peak_hour_count']   = (int) round($hours['peak']);
        if (isset($hours['low']))    $merged['low_hour_count']    = (int) round($hours['low']);
        if (isset($hours['friday'])) $merged['friday_hour_count'] = (int) round($hours['friday']);

        return $merged;
    }

    protected function explainRenewableDecision(
        array $chosenRen,
        array $consumption,
        float $existingRenewableKwh,
        Rate $rate,
        float $offerRate,
        bool $isAllowed
    ): array {
        $percent       = $rate->made16Percent();
        $totalCons     = array_sum($consumption);
        $requiredKwh   = round($totalCons * ($percent / 100), 2);
        $neededKwh     = max(0.0, round($requiredKwh - $existingRenewableKwh, 2));
        $penaltyRate   = $rate->renewableRate();
        $fuelRelief    = $rate->powerPlantFuel();
        $vatMultiplier = $this->getVatMultiplier($rate);
        $approxBenefit = round(($penaltyRate + $fuelRelief) * $vatMultiplier);

        $reason = match (true) {
            !$isAllowed => 'خرید تجدیدپذیر در تنظیمات سبد غیرفعال شده است.',
            $offerRate <= 0 => 'نرخ پیشنهادی برای خرید تجدیدپذیر وارد نشده است (۰ ریال).',
            $neededKwh <= 0 => 'تعهد ماده ۱۶ قبلاً از طریق خریدهای اجباری پوشش داده شده است.',
            $chosenRen['total_kwh'] > 0 => "خرید به صرفه است: نرخ پیشنهادی (" . number_format($offerRate) . " ریال) از مجموع معافیت جریمه ماده ۱۶، سوخت نیروگاهی و مابه‌التفاوت کمتر است.",
            default => $offerRate > $approxBenefit
                ? "عدم خرید در برآورد اولیه منطقی است: نرخ پیشنهادی (" . number_format($offerRate) . " ریال/kWh) از صرفه‌جویی تقریبی هر kWh (" . number_format($approxBenefit) . " ریال) بیشتر است. تصمیم نهایی با مقایسه هزینه کل سناریوها انجام می‌شود."
                : "با اینکه نرخ پیشنهادی (" . number_format($offerRate) . " ریال/kWh) از صرفه‌جویی تقریبی هر kWh (" . number_format($approxBenefit) . " ریال) کمتر است، مقایسه نهایی هزینه کل، سناریوی بدون خرید تجدیدپذیر را کم‌هزینه‌تر تشخیص داده است."
        };

        return array_merge($chosenRen, [
            'obligation_percent' => $percent,
            'required_kwh'       => $requiredKwh,
            'existing_kwh'       => $existingRenewableKwh,
            'needed_kwh'         => $neededKwh,
            'penalty_rate'       => $penaltyRate,
            'fuel_relief_rate'   => round($fuelRelief),
            'reason'             => $reason,
        ]);
    }

    protected function buildSlotBalanceTable(
        array $consumption,
        array $existingSlotTotals,
        array $hours,
        array $bestEvaluation,
        Rate $rate
    ): array {
        $unUsedRates = $rate->unUsedRate();
        $niabatRates = $rate->niabatRate();
        $rows = [];

        foreach (self::SLOTS as $s) {
            $gross   = round($consumption[$s], 2);
            $exist   = round((float) ($existingSlotTotals[$s] ?? 0), 2);
            $ren     = round((float) ($bestEvaluation['renewable']['slots'][$s] ?? 0), 2);
            $flat    = round((float) ($bestEvaluation['flat']['slots'][$s] ?? 0), 2);
            $slotBuy = round((float) ($bestEvaluation['slot']['slots'][$s] ?? 0), 2);

            $totalBought = round($exist + $ren + $flat + $slotBuy, 2);
            $diff        = round($totalBought - $gross, 2);

            if (abs($diff) < 0.05) {
                $diff = 0.0;
            }

            $unmetGrid  = $diff < 0 ? abs($diff) : 0.0;
            $unusedKwh  = $diff > 0 ? $diff : 0.0;
            $refundRate = (float) ($unUsedRates[$s] ?? 0);

            $rows[$s] = [
                'label'             => self::SLOT_LABELS[$s],
                'hours'             => $hours[$s],
                'gross_consumption' => $gross,
                'existing_kwh'      => $exist,
                'renewable_kwh'     => $ren,
                'flat_kwh'          => $flat,
                'slot_kwh'          => $slotBuy,
                'total_purchased'   => $totalBought,
                'unmet_grid_kwh'    => $unmetGrid,
                'niabat_rate'       => round($niabatRates[$s] ?? 0),
                'unused_kwh'        => $unusedKwh,
                'refund_rate_75'    => round($refundRate),
                'refund_credit'     => round($unusedKwh * $refundRate),
            ];
        }

        return $rows;
    }
}
