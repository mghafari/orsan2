<?php

namespace App\Services\Procurement;

use App\Models\Customer;
use App\Services\Report\CostPerKW;
use InvalidArgumentException;

class ScenarioComparisonService
{
    public function __construct(
        protected OptimalProcurementService $optimizer
    ) {}

    /**
     * اجرای هم‌زمان و مقایسه ۴ سناریوی خرید برق با لحاظ یا عدم لحاظ برق تجدیدپذیر
     */
    public function compare(Customer $customer, array $baseRateData, array $input): array
    {
        $includeRenewable = filter_var($input['include_renewable'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $definitions = [
            'base_flat' => [
                'key'         => 'base_flat',
                'number'      => 1,
                'title'       => 'سناریو ۱: بهینه خرید بار پایه (ثابت)',
                'short_title' => 'خرید بار پایه (ثابت)',
                'subtitle'    => 'تأمین اقتصادی بار پایه به‌صورت یکنواخت در ساعات شبانه‌روز',
                'badge_color' => '#1a4d2e',
                'icon'        => 'ri-flashlight-line',
                'overrides'   => [
                    'allowed' => [
                        'flat'      => true,
                        'slot'      => false,
                        'renewable' => $includeRenewable,
                    ],
                    'enforce_basket'   => false,
                    'zero_grid_supply' => false,
                ],
            ],
            'basket_mix' => [
                'key'         => 'basket_mix',
                'number'      => 2,
                'title'       => 'سناریو ۲: سبد ترکیبی (بار پایه و بازه‌ای)',
                'short_title' => 'سبد خرید (پایه + بازه‌ای)',
                'subtitle'    => 'پوشش بار پایه با قرارداد ثابت و تکمیل کسری بازه‌ها با خرید بازه‌ای',
                'badge_color' => '#8b5a2b',
                'icon'        => 'ri-pie-chart-2-line',
                'overrides'   => [
                    'allowed' => [
                        'flat'      => true,
                        'slot'      => true,
                        'renewable' => $includeRenewable,
                    ],
                    'enforce_basket'   => true,
                    'zero_grid_supply' => false,
                ],
            ],
            'slot_only' => [
                'key'         => 'slot_only',
                'number'      => 3,
                'title'       => 'سناریو ۳: خرید بهینه بازه‌ای',
                'short_title' => 'خرید بهینه بازه‌ای',
                'subtitle'    => 'خرید متناسب با مصرف هر بازه زمانی بدون تعهد بار پایه ثابت',
                'badge_color' => '#2563eb',
                'icon'        => 'ri-time-line',
                'overrides'   => [
                    'allowed' => [
                        'flat'      => false,
                        'slot'      => true,
                        'renewable' => $includeRenewable,
                    ],
                    'enforce_basket'   => false,
                    'zero_grid_supply' => false,
                ],
            ],
            'zero_grid_flat' => [
                'key'         => 'zero_grid_flat',
                'number'      => 4,
                'title'       => 'سناریو ۴: بار ثابت با شرط صفر شدن تأمین شبکه',
                'short_title' => 'بار ثابت (تأمین شبکه = ۰)',
                'subtitle'    => 'پوشش ۱۰۰٪ مصرف از طریق بار ثابت به‌طوری که خرید از شبکه صفر شود',
                'badge_color' => '#0f766e',
                'icon'        => 'ri-plug-line',
                'overrides'   => [
                    'allowed' => [
                        'flat'      => true,
                        'slot'      => false,
                        'renewable' => $includeRenewable,
                    ],
                    'enforce_basket'   => false,
                    'zero_grid_supply' => true,
                ],
            ],
        ];

        $scenarios       = [];
        $baselineSummary = null;

        foreach ($definitions as $key => $def) {
            $scenarioInput = array_merge($input, $def['overrides']);

            try {
                $this->guardOfferRatesForScenario($key, $scenarioInput, $includeRenewable);
                $optResult = $this->optimizer->optimize($customer, $baseRateData, $scenarioInput);

                $fin          = $optResult['financial_summary'];
                $plan         = $optResult['purchases'];
                $slotBalance  = collect($optResult['slot_balance']);
                $totalGross   = (float) $slotBalance->sum('gross_consumption');
                $totalHours   = (float) collect($optResult['applied_hours'] ?? [])->sum();

                $renKwh       = (float) ($plan['renewable']['total_kwh'] ?? 0);
                $flatKwh      = (float) ($plan['flat']['total_kwh'] ?? 0);
                $slotKwh      = (float) ($plan['slot']['total_kwh'] ?? 0);
                $totalNewKwh  = $renKwh + $flatKwh + $slotKwh;

                $unmetGridKwh = (float) $slotBalance->sum('unmet_grid_kwh');
                $unusedKwh    = (float) $slotBalance->sum('unused_kwh');
                $refundCredit = (float) $slotBalance->sum('refund_credit');

                $baseUnitCost = (new CostPerKW($optResult['baseline_bill']))->cost();
                $optUnitCost  = (new CostPerKW($optResult['simulated_bill']))->cost();

                if ($baselineSummary === null) {
                    $baselineSummary = [
                        'total_gross_kwh'    => $totalGross,
                        'total_hours'        => $totalHours,
                        'avg_power_kw'       => $totalHours > 0 ? round($totalGross / $totalHours, 1) : 0,
                        'baseline_outflow'   => (float) $fin['baseline_total_outflow'],
                        'baseline_unit_cost' => $baseUnitCost,
                        'mandatory_cost'     => (float) ($fin['mandatory_purchase_cost'] ?? 0) + (float) ($fin['mandatory_purchase_vat'] ?? 0),
                    ];
                }

                $scenarios[$key] = array_merge($def, [
                    'feasible' => true,
                    'error'    => null,
                    'result'   => $optResult,
                    'metrics'  => [
                        'flat_power_kw'          => (float) ($plan['flat']['power_kw'] ?? 0),
                        'renewable_kwh'          => $renKwh,
                        'flat_kwh'               => $flatKwh,
                        'slot_kwh'               => $slotKwh,
                        'total_new_kwh'          => $totalNewKwh,
                        'unmet_grid_kwh'         => $unmetGridKwh,
                        'unused_kwh'             => $unusedKwh,
                        'refund_credit'          => $refundCredit,
                        'new_renewable_cost'     => (float) ($fin['new_renewable_cost'] ?? 0),
                        'new_flat_cost'          => (float) ($fin['new_flat_cost'] ?? 0),
                        'new_slot_cost'          => (float) ($fin['new_slot_cost'] ?? 0),
                        'new_purchase_net'       => (float) ($fin['total_new_purchase_cost'] ?? 0),
                        'new_purchase_with_vat'  => (float) ($fin['total_new_purchase_cost'] ?? 0) + (float) ($fin['new_purchase_vat'] ?? 0),
                        'simulated_bill_payable' => (float) ($fin['simulated_bill_payable'] ?? 0),
                        'simulated_transit'      => (float) ($fin['simulated_transit_total'] ?? 0),
                        'bill_plus_transit'      => (float) ($fin['simulated_bill_payable'] ?? 0) + (float) ($fin['simulated_transit_total'] ?? 0),
                        'optimal_total_outflow'  => (float) ($fin['optimal_total_outflow'] ?? 0),
                        'net_profit'             => (float) ($fin['net_profit'] ?? 0),
                        'raw_net_diff'           => (float) ($fin['raw_net_diff'] ?? 0),
                        'profit_percent'         => (float) ($fin['profit_percent'] ?? 0),
                        'unit_cost_per_kwh'      => $optUnitCost,
                        'saved_per_kwh'          => round($baseUnitCost - $optUnitCost, 1),
                    ],
                ]);
            } catch (InvalidArgumentException $e) {
                $scenarios[$key] = array_merge($def, [
                    'feasible' => false,
                    'error'    => $e->getMessage(),
                    'result'   => null,
                    'metrics'  => null,
                ]);
            }
        }

        // رتبه‌بندی اقتصادی سناریوهای قابل اجرا بر اساس کمترین هزینه کل (optimal_total_outflow)
        $feasibleScenarios = array_filter($scenarios, fn(array $s) => $s['feasible']);
        uasort($feasibleScenarios, fn(array $a, array $b) => $a['metrics']['optimal_total_outflow'] <=> $b['metrics']['optimal_total_outflow']);

        $bestKey     = array_key_first($feasibleScenarios);
        $bestOutflow = $bestKey !== null ? $feasibleScenarios[$bestKey]['metrics']['optimal_total_outflow'] : 0.0;

        $rank = 1;
        foreach ($feasibleScenarios as $k => $s) {
            $scenarios[$k]['rank']              = $rank++;
            $scenarios[$k]['is_best']           = ($k === $bestKey);
            $scenarios[$k]['diff_from_best']    = round($s['metrics']['optimal_total_outflow'] - $bestOutflow);
        }

        foreach ($scenarios as $k => $s) {
            if (!$s['feasible']) {
                $scenarios[$k]['rank']           = null;
                $scenarios[$k]['is_best']        = false;
                $scenarios[$k]['diff_from_best'] = null;
            }
        }

        return [
            'include_renewable' => $includeRenewable,
            'baseline'          => $baselineSummary,
            'best_scenario_key' => $bestKey,
            'scenarios'         => $scenarios,
        ];
    }

    /**
     * بررسی وارد شدن نرخ‌های مورد نیاز هر سناریو پیش از اجرا
     */
    protected function guardOfferRatesForScenario(string $key, array $input, bool $includeRenewable): void
    {
        $rates = $input['offer_rates'] ?? [];

        if ($includeRenewable && (float) ($rates['renewable'] ?? 0) <= 0) {
            throw new InvalidArgumentException('برای لحاظ کردن برق تجدیدپذیر، وارد کردن نرخ پیشنهادی تجدیدپذیر الزامی است.');
        }

        if (in_array($key, ['base_flat', 'basket_mix', 'zero_grid_flat'], true) && (float) ($rates['flat'] ?? 0) <= 0) {
            throw new InvalidArgumentException('نرخ پیشنهادی بار ثابت وارد نشده است.');
        }

        if (in_array($key, ['basket_mix', 'slot_only'], true)) {
            $hasAnySlotRate = ((float) ($rates['mid'] ?? 0) > 0)
                || ((float) ($rates['peak'] ?? 0) > 0)
                || ((float) ($rates['low'] ?? 0) > 0);

            if (!$hasAnySlotRate) {
                throw new InvalidArgumentException('نرخ‌های پیشنهادی بار بازه‌ای (میان‌باری، اوج‌بار یا کم‌باری) وارد نشده است.');
            }
        }
    }
}
