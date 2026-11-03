<div class="card custom-card shadow-sm border-0 h-100">
    <div class="card-header bg-transparent border-bottom py-3">
        <h6 class="card-title fw-bold text-custom-brown mb-0">
            <i class="ri-shield-flash-line align-middle me-1"></i>
        </h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle text-center mb-0">
                <thead class="table-custom-header">
                <tr>
                    <th>بازه زمانی</th>
                    <th>انرژی تأمین‌شده (kWh)</th>
                    <th>نرخ نیابت (ریال)</th>
                    <th>مبلغ (ریال)</th>
                </tr>
                </thead>
                <tbody class="table-custom-body">
                @php
                    $niabatAmounts = $niabatCalculator->amount();
                    $niabatRates = $rate->niabatRate();
                    $niabatPrices = $niabatCalculator->price();
                  //  dd($niabatCalculator);
                @endphp
                @foreach($rows as $row)
                    <tr>
                        <td class="fw-medium">{{ $row['label'] }}</td>
                        <td class="font-monospace">{{ number_format($niabatAmounts[$row['key']] ?? 0) }}</td>
                        <td class="font-monospace text-muted">{{ number_format($niabatRates[$row['key']] ?? 0) }}</td>
                        <td class="font-monospace fw-bold text-custom-green">{{ number_format($niabatPrices[$row['key']] ?? 0) }}</td>
                    </tr>
                @endforeach
                <tr class="fw-bold bg-light">
                    <td>مجموع</td>
                    <td class="font-monospace">{{ number_format(array_sum($niabatAmounts)) }}</td>
                    <td>-</td>
                    <td class="font-monospace fs-15 text-custom-green">{{ number_format($bill->niabatPrice) }}</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
