<div class="card custom-card shadow-sm border-0 h-100">
    <div class="card-header bg-transparent border-bottom py-3 d-flex align-items-center justify-content-between">
        <h6 class="card-title fw-bold text-custom-brown mb-0">
            <i class="ri-git-commit-line align-middle me-1"></i> مابه‌التفاوت اجرای مقررات
        </h6>
        @if(method_exists($diffCalculator, 'totalFreeBoardAmount') && $diffCalculator->totalFreeBoardAmount() > 0)
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fs-11">
                شامل تابلوی آزاد (نرخ ECA)
            </span>
        @endif
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle text-center mb-0">
                <thead class="table-custom-header">
                <tr>
                    <th>بازه زمانی / منبع</th>
                    <th>مصرف مشمول (kWh)</th>
                    <th>نرخ مابه‌التفاوت (ریال)</th>
                    <th>مبلغ (ریال)</th>
                </tr>
                </thead>
                <tbody class="table-custom-body">
                @php
                    $diffAmounts = $diffCalculator->amount();
                    $diffRates   = $rate->differnceRate();

                    // استخراج ارقام تابلوی آزاد و نرخ ECA
                    $hasFreeBoard = method_exists($diffCalculator, 'totalFreeBoardAmount') && $diffCalculator->totalFreeBoardAmount() > 0;
                    $fbAmounts    = $hasFreeBoard ? $diffCalculator->freeBoardEffectiveAmount() : [];
                    $fbPrices     = $hasFreeBoard ? $diffCalculator->freeBoardPrice() : [];
                    $totalFbKwh   = $hasFreeBoard ? $diffCalculator->totalFreeBoardAmount() : 0;
                    $totalFbPrice = $hasFreeBoard ? $diffCalculator->totalFreeBoardPrice() : 0;
                    $ecaRate      = $hasFreeBoard ? $diffCalculator->getEcaRate() : 0;
                @endphp

                {{-- سطرهای بازه‌های زمانی متعارف (میان‌بار، اوج‌بار، کم‌بار، جمعه) --}}
                @foreach($rows as $row)
                    @php
                        $key = $row['key'];
                        $stdKwh = $diffAmounts[$key] ?? 0;
                        $stdRate = $diffRates[$key] ?? 0;
                        $stdPrice = $stdKwh * $stdRate;
                    @endphp
                    <tr>
                        <td class="fw-medium text-dark">{{ $row['label'] }}</td>
                        <td class="font-monospace">{{ number_format($stdKwh) }}</td>
                        <td class="font-monospace text-muted">{{ number_format($stdRate) }}</td>
                        <td class="font-monospace fw-bold text-dark">{{ number_format($stdPrice) }}</td>
                    </tr>
                @endforeach

                {{-- سطر مستقل تابلوی برق آزاد (ECA) در صورت وجود خرید موثر --}}
                @if($hasFreeBoard)
                    <tr class="bg-warning-subtle bg-opacity-25 border-top border-warning-subtle">
                        <td class="fw-bold text-warning-emphasis">
                            <i class="ri-flashlight-line text-warning me-1"></i> تابلوی برق آزاد (ECA)
                        </td>
                        <td class="font-monospace fw-semibold">{{ number_format($totalFbKwh) }}</td>
                        <td class="font-monospace text-muted">{{ number_format($ecaRate) }}</td>
                        <td class="font-monospace fw-bold text-warning-emphasis">{{ number_format($totalFbPrice) }}</td>
                    </tr>
                @endif

                {{-- سطر مجموع کل صورتحساب مابه‌التفاوت --}}
                <tr class="fw-bold bg-light border-top">
                    <td>مجموع کل دوره</td>
                    <td class="font-monospace text-primary">
                        {{ number_format(array_sum($diffAmounts) + $totalFbKwh) }}
                    </td>
                    <td>-</td>
                    <td class="font-monospace fs-15 text-custom-green">
                        {{ number_format($bill->differencePrice ?? $diffCalculator->totalPrice()) }}
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
