@php
    $purchases = $bill->purchases;
    $rate      = $bill->rate;
    $consum    = $bill->consum;
    $dayCount  = $rate ? $rate->dayCount() : 30;

    // واکشی داده‌های هر قرارداد بر پایه مدل شیءگرا
    $bilateral    = $purchases ? $purchases->bilateral()   : \App\ValueObjects\PurchaseData::empty();
    $bourse       = $purchases ? $purchases->bourse()      : \App\ValueObjects\PurchaseData::empty();
    $renewable    = $purchases ? $purchases->renewable()   : \App\ValueObjects\PurchaseData::empty();
    $dontCutOff   = $purchases ? $purchases->dontCutOff()  : \App\ValueObjects\PurchaseData::empty();
    $energySaving = $purchases ? $purchases->energySaving(): \App\ValueObjects\PurchaseData::empty();

    $unUsedRates = $rate ? $rate->unUsedRate() : ['mid' => 0, 'peak' => 0, 'low' => 0, 'friday' => 0];

    // مقادیر مجموع
    $totBilateral    = $bilateral->total();
    $totBourse       = $bourse->total();
    $totRenewable    = $renewable->total();
    $totDontCutOff   = $dontCutOff->total();
    $totEnergySaving = $energySaving->total();

    $totAllPurchased   = $totBilateral + $totBourse + $totRenewable + $totDontCutOff + $totEnergySaving;
    $totAllUsed        = 0;
    $totAllUnUsed      = 0;
    $totAllUnUsedPrice = 0;
@endphp
<div class="row">
    <div class="col-12 mb-4">
        <div class="card custom-card shadow-sm border-0">
            <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold text-custom-brown">
                    <i class="ri-funds-box-line align-middle me-1"></i> گزارش جامع خریدهای بورس و دوجانبه
                </h6>
                <span class="badge bg-light text-muted border font-monospace fs-12">
                تعداد روزهای دوره: {{ $dayCount }} روز
            </span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle text-center mb-0">
                        <thead class="table-custom-header">
                        <tr>
                            <th class="py-3">بازه زمانی</th>
                            <th class="py-3">خرید دوجانبه (kWh)</th>
                            <th class="py-3">خرید بورس (kWh)</th>
                            <th class="py-3">خرید تجدیدپذیر (kWh)</th>
                            <th class="py-3">خرید بدون‌قطع (kWh)</th>
                            <th class="py-3">گواهی صرفه‌جویی (kWh)</th>
                            <th class="py-3 bg-light">جمع خرید</th>
                            <th class="py-3">مصرف‌شده</th>
                            <th class="py-3">درصد مصرف</th>
                            <th class="py-3">مصرف‌نشده</th>
                            <th class="py-3">نرخ بازخرید (ریال)</th>
                            <th class="py-3">مبلغ بازخرید (ریال)</th>
                        </tr>
                        </thead>

                        <tbody class="table-custom-body">
                        @foreach($rows as $row)
                            @php
                                $key = $row['key'];
                                $pBilateral    = (float) ($bilateral->{$key} ?? 0);
                                $pBourse       = (float) ($bourse->{$key} ?? 0);
                                $pRenewable    = (float) ($renewable->{$key} ?? 0);
                                $pDontCutOff   = (float) ($dontCutOff->{$key} ?? 0);
                                $pEnergySaving = (float) ($energySaving->{$key} ?? 0);

                                $sumPurchased = $pBilateral + $pBourse + $pRenewable + $pDontCutOff + $pEnergySaving;
                                $consumVal    = (float) ($consum->{$key} ?? 0);

                                // محاسبه دقیق میزان مصرف‌شده و مازاد مصرف‌نشده در بازه
                                $used        = min($sumPurchased, $consumVal);
                                $unUsed      = max(0, $sumPurchased - $consumVal);
                                $usedPercent = $sumPurchased > 0 ? round(($used / $sumPurchased) * 100, 1) : 0;

                                $uRate  = (float) ($unUsedRates[$key] ?? 0);
                                $uPrice = $unUsed * $uRate;

                                $totAllUsed        += $used;
                                $totAllUnUsed      += $unUsed;
                                $totAllUnUsedPrice += $uPrice;
                            @endphp
                            <tr>
                                <td class="fw-bold">{{ $row['label'] }}</td>
                                <td class="font-monospace">{{ number_format($pBilateral) }}</td>
                                <td class="font-monospace">{{ number_format($pBourse) }}</td>
                                <td class="font-monospace">{{ number_format($pRenewable) }}</td>
                                <td class="font-monospace">{{ number_format($pDontCutOff) }}</td>
                                <td class="font-monospace">{{ number_format($pEnergySaving) }}</td>
                                <td class="font-monospace fw-bold bg-light text-dark">
                                    {{ number_format($sumPurchased) }}
                                </td>
                                <td class="font-monospace text-muted">{{ number_format($used) }}</td>
                                <td>
                                <span class="badge {{ $usedPercent >= 90 ? 'bg-success' : ($usedPercent >= 50 ? 'bg-warning text-dark' : 'bg-danger') }} font-monospace">
                                    %{{ $usedPercent }}
                                </span>
                                </td>
                                <td class="font-monospace {{ $unUsed > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                                    {{ number_format($unUsed) }}
                                </td>
                                <td class="font-monospace text-muted">{{ number_format($uRate) }}</td>
                                <td class="font-monospace fw-bold text-custom-green">
                                    {{ number_format($uPrice) }}
                                </td>
                            </tr>
                        @endforeach

                        @php
                            $totAllUsedPercent = $totAllPurchased > 0 ? round(($totAllUsed / $totAllPurchased) * 100, 1) : 0;
                            $totalHours        = 24 * max(1, $dayCount);
                        @endphp

                        {{-- ردیف مجموع دوره‌ --}}
                        <tr class="fw-bold bg-light border-top border-bottom border-2">
                            <td>مجموع دوره</td>
                            <td class="font-monospace">{{ number_format($totBilateral) }}</td>
                            <td class="font-monospace">{{ number_format($totBourse) }}</td>
                            <td class="font-monospace">{{ number_format($totRenewable) }}</td>
                            <td class="font-monospace">{{ number_format($totDontCutOff) }}</td>
                            <td class="font-monospace">{{ number_format($totEnergySaving) }}</td>
                            <td class="font-monospace fs-15 text-custom-brown">{{ number_format($totAllPurchased) }}</td>
                            <td class="font-monospace text-muted">{{ number_format($totAllUsed) }}</td>
                            <td class="font-monospace text-dark">%{{ $totAllUsedPercent }}</td>
                            <td class="font-monospace text-danger">{{ number_format($totAllUnUsed) }}</td>
                            <td class="text-muted">-</td>
                            <td class="font-monospace fs-15 text-custom-green">{{ number_format($totAllUnUsedPrice) }}</td>
                        </tr>

                        {{-- ردیف میانگین توان نامی (MW) --}}
                        <tr class="fw-semibold text-muted bg-white">
                            <td>میانگین توان (MW)</td>
                            <td class="font-monospace">{{ number_format($bilateral->avgAnHour($dayCount), 3) }}</td>
                            <td class="font-monospace">{{ number_format($bourse->avgAnHour($dayCount), 3) }}</td>
                            <td class="font-monospace">{{ number_format($renewable->avgAnHour($dayCount), 3) }}</td>
                            <td class="font-monospace">{{ number_format($dontCutOff->avgAnHour($dayCount), 3) }}</td>
                            <td class="font-monospace">{{ number_format($energySaving->avgAnHour($dayCount), 3) }}</td>
                            <td class="font-monospace text-dark">{{ number_format(($totAllPurchased / $totalHours) / 1000, 3) }}</td>
                            <td class="font-monospace">{{ number_format(($totAllUsed / $totalHours) / 1000, 3) }}</td>
                            <td class="font-monospace">%{{ $totAllUsedPercent }}</td>
                            <td class="font-monospace">{{ number_format(($totAllUnUsed / $totalHours) / 1000, 3) }}</td>
                            <td>-</td>
                            <td>-</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>


