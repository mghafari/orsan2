@php
    if (!function_exists('to_fa')) {
        function to_fa($number, $decimals = 0) {
            if ($number === null || $number === '') return '۰';
            if (!is_numeric($number)) return (string) $number;
            $formatted = number_format((float) $number, $decimals, '.', ',');
            return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], $formatted);
        }
    }

    $rate       = $bill->rate;
    $consum     = $bill->consum;
    $dayCount   = max(1, (int) ($rate?->dayCount() ?: ($consum?->days_count ?? 30)));
    $totalHours = $dayCount * 24;
    $unUsedRates = $rate ? $rate->unUsedRate() : ['mid' => 0, 'peak' => 0, 'low' => 0, 'friday' => 0];

    // ۱. خواندن عناوین رسمی ۱۰ نوع قرارداد مستقیماً از مدل Purchase
    $allTypes = \App\Models\Purchase::TYPE_TITLE;

    // ۲. تجمیع مقادیر خرید هر نوع قرارداد به تفکیک ۴ بازه زمانی (از مدل Purchase / PurchasesBag)
    $rawPurchases = $consumption->purchases ?? collect();
    $purchasesByType = [];

    foreach ($allTypes as $typeId => $typeTitle) {
        $items = $rawPurchases->where('type', $typeId);

        if ($items->isNotEmpty()) {
            $pData = new \App\ValueObjects\PurchaseData(
                peak:   (float) $items->sum('peak_usage'),
                mid:    (float) $items->sum('mid_usage'),
                low:    (float) $items->sum('low_usage'),
                friday: (float) $items->sum('friday_usage'),
                type:   (int) $typeId
            );
        } else {
            // فالبک به PurchasesBag در صورت عدم بارگذاری رابطه مدل
            $bag = $bill->purchases;
            $pData = match ($typeId) {
                \App\Models\Purchase::TYPE_BILATERAL          => $bag ? $bag->bilateral()    : \App\ValueObjects\PurchaseData::empty($typeId),
                \App\Models\Purchase::TYPE_BOURSE             => $bag ? $bag->bourse()       : \App\ValueObjects\PurchaseData::empty($typeId),
                \App\Models\Purchase::TYPE_GREEN_BOURSE       => $bag ? $bag->renewable()    : \App\ValueObjects\PurchaseData::empty($typeId),
                \App\Models\Purchase::TYPE_CUT_IMMUNE         => $bag ? $bag->dontCutOff()   : \App\ValueObjects\PurchaseData::empty($typeId),
                \App\Models\Purchase::TYPE_SAVING_CERTIFICATE => $bag ? $bag->energySaving() : \App\ValueObjects\PurchaseData::empty($typeId),
                default                                       => \App\ValueObjects\PurchaseData::empty($typeId),
            };
        }

        $purchasesByType[$typeId] = $pData;
    }

    // ۳. تعیین ستون‌های قابل نمایش: ۳ قرارداد اصلی + هر قراردادی از کدهای ۴ تا ۱۰ که در این دوره خرید دارد
    $alwaysVisibleTypes = [
        \App\Models\Purchase::TYPE_BILATERAL,
        \App\Models\Purchase::TYPE_BOURSE,
        \App\Models\Purchase::TYPE_GREEN_BOURSE,
    ];

    $activeColumns = [];
    foreach ($allTypes as $typeId => $typeTitle) {
        if (in_array($typeId, $alwaysVisibleTypes, true) || $purchasesByType[$typeId]->total() > 0) {
            $activeColumns[$typeId] = $typeTitle;
        }
    }

    // ۴. محاسبه مجموع کل خرید از تمامی ۱۰ نوع قرارداد
    $totAllPurchased = array_sum(array_map(fn($p) => $p->total(), $purchasesByType));
    $totAllUsed        = 0.0;
    $totAllUnUsed      = 0.0;
    $totAllUnUsedPrice = 0.0;
@endphp

<div class="row" dir="rtl">
    <div class="col-12 mb-4">
        <div class="card custom-card shadow-sm border-0">
            <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold text-custom-brown">
                    <i class="ri-funds-box-line align-middle me-1 text-success"></i> گزارش جامع خریدهای انرژی به تفکیک بازه‌های زمانی و نوع قرارداد
                </h6>
                <span class="badge bg-light text-muted border fs-12">
                    تعداد روزهای دوره: {{ to_fa($dayCount) }} روز ({{ to_fa($totalHours) }} ساعت)
                </span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle text-center mb-0">
                        <thead class="table-custom-header">
                        <tr>
                            <th class="py-3 text-start ps-3">بازه زمانی</th>
                            @foreach($activeColumns as $typeId => $typeTitle)
                                <th class="py-3">{{ $typeTitle }} (kWh)</th>
                            @endforeach
                            <th class="py-3 bg-light">جمع کل خرید (kWh)</th>
                            <th class="py-3">مصرف‌شده (kWh)</th>
                            <th class="py-3">درصد جذب خرید</th>
                            <th class="py-3">مازاد مصرف‌نشده</th>
                            <th class="py-3">نرخ بازخرید (ریال)</th>
                            <th class="py-3 bg-light">مبلغ بازخرید (ریال)</th>
                        </tr>
                        </thead>

                        <tbody class="table-custom-body">
                        @foreach($rows as $row)
                            @php
                                $key = $row['key']; // mid, peak, low, friday

                                // جمع خرید در این بازه زمانی از تمام ۱۰ نوع قرارداد
                                $sumPurchased = 0.0;
                                foreach ($purchasesByType as $typeId => $pObj) {
                                    $sumPurchased += (float) ($pObj->{$key} ?? 0);
                                }

                                $consumVal   = (float) ($consum->{$key} ?? 0);
                                $used        = min($sumPurchased, $consumVal);
                                $unUsed      = max(0.0, $sumPurchased - $consumVal);
                                $usedPercent = $sumPurchased > 0 ? round(($used / $sumPurchased) * 100, 1) : null;

                                $uRate  = (float) ($unUsedRates[$key] ?? 0);
                                $uPrice = round($unUsed * $uRate);

                                $totAllUsed        += $used;
                                $totAllUnUsed      += $unUsed;
                                $totAllUnUsedPrice += $uPrice;
                            @endphp
                            <tr>
                                <td class="fw-bold text-start ps-3">{{ $row['label'] }}</td>

                                @foreach($activeColumns as $typeId => $typeTitle)
                                    @php $bandVal = (float) ($purchasesByType[$typeId]->{$key} ?? 0); @endphp
                                    <td class="{{ $bandVal > 0 ? 'fw-semibold text-dark' : 'text-muted' }}">
                                        {{ to_fa($bandVal) }}
                                    </td>
                                @endforeach

                                <td class="fw-bold bg-light text-dark">
                                    {{ to_fa($sumPurchased) }}
                                </td>
                                <td class="text-muted fw-semibold">{{ to_fa($used) }}</td>
                                <td>
                                    @if($usedPercent !== null)
                                        <span class="badge {{ $usedPercent >= 90 ? 'bg-success-subtle text-success' : ($usedPercent >= 50 ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger') }} fs-12 px-2 py-1">
                                            ٪{{ to_fa($usedPercent, 1) }}
                                        </span>
                                    @else
                                        <span class="text-muted fs-12">—</span>
                                    @endif
                                </td>
                                <td class="{{ $unUsed > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                                    {{ to_fa($unUsed) }}
                                </td>
                                <td class="text-muted">{{ to_fa($uRate) }}</td>
                                <td class="fw-bold bg-light {{ $uPrice > 0 ? 'text-custom-green' : 'text-muted' }}">
                                    {{ to_fa($uPrice) }}
                                </td>
                            </tr>
                        @endforeach

                        @php
                            $totAllUsedPercent = $totAllPurchased > 0
                                ? round(($totAllUsed / $totAllPurchased) * 100, 1)
                                : 0;
                            $finalUnUsedPrice = ($bill->unUsedPurchaseDeduction ?? 0) > 0
                                ? $bill->unUsedPurchaseDeduction
                                : $totAllUnUsedPrice;
                        @endphp

                        {{-- ردیف مجموع دوره --}}
                        <tr class="fw-bold bg-light border-top border-bottom border-2">
                            <td class="text-start ps-3">مجموع دوره (kWh)</td>
                            @foreach($activeColumns as $typeId => $typeTitle)
                                <td>{{ to_fa($purchasesByType[$typeId]->total()) }}</td>
                            @endforeach
                            <td class="fs-15 text-custom-brown">{{ to_fa($totAllPurchased) }}</td>
                            <td class="text-dark">{{ to_fa($totAllUsed) }}</td>
                            <td class="text-dark">
                                {{ $totAllPurchased > 0 ? '٪' . to_fa($totAllUsedPercent, 1) : '—' }}
                            </td>
                            <td class="{{ $totAllUnUsed > 0 ? 'text-danger' : 'text-muted' }}">
                                {{ to_fa($totAllUnUsed) }}
                            </td>
                            <td class="text-muted">—</td>
                            <td class="fs-15 text-custom-green">{{ to_fa($finalUnUsedPrice) }}</td>
                        </tr>

                        {{-- ردیف میانگین توان نامی (MW) --}}
                        <tr class="fw-semibold text-muted bg-white">
                            <td class="text-start ps-3">میانگین توان (MW)</td>
                            @foreach($activeColumns as $typeId => $typeTitle)
                                <td>{{ to_fa($purchasesByType[$typeId]->avgAnHour($dayCount), 3) }}</td>
                            @endforeach
                            <td class="text-dark fw-bold">{{ to_fa(($totAllPurchased / $totalHours) / 1000, 3) }}</td>
                            <td>{{ to_fa(($totAllUsed / $totalHours) / 1000, 3) }}</td>
                            <td>{{ $totAllPurchased > 0 ? '٪' . to_fa($totAllUsedPercent, 1) : '—' }}</td>
                            <td>{{ to_fa(($totAllUnUsed / $totalHours) / 1000, 3) }}</td>
                            <td>—</td>
                            <td>—</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
