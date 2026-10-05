@php
    $rate      = $bill->rate;
    $consum    = $bill->consum;
    $purchases = $bill->purchases;

    // واکشی داده‌های خرید تابلوی سبز (تجدیدپذیر)
    $renewable = $purchases ? $purchases->renewable() : \App\ValueObjects\PurchaseData::empty();

    $totalConsum   = $consum ? $consum->total() : 0;
    $made16Percent = $rate ? $rate->made16Percent() : 0;

    // ۱. میزان انرژی مشمول ماده ۱۶ (kWh)
    $subjectAmount = round($totalConsum * ($made16Percent / 100));

    // ۲. میزان خرید از بورس سبز (kWh)
    $purchasedAmount = $renewable->total();

    // ۳. نرخ خرید تابلوی سبز (ریال)
    $purchaseRate = $renewable->rate;

    // ۴. نرخ مصوب توانیر برای ماده ۱۶ (ریال)
    $tavanirRate = $rate ? $rate->renewableRate() : 0;

    // ۵. نرخ مابه‌‌التفاوت
    $diffRate = $rate ? $rate->renewableDiffRate() : max(0, $tavanirRate - (float)($rate->rate['main_rate'] ?? 0));

    // ۶. مازاد خرید تجدیدپذیر مصرف‌نشده
    $unUsedPurchased = max(0, $purchasedAmount - $subjectAmount);

    // ۷. انرژی پوشش‌داده‌شده با خرید
    $coveredAmount = min($purchasedAmount, $subjectAmount);

    // ۸. سود حاصل از خرید تابلوی سبز نسبت به نرخ توانیر
    $purchaseProfit = $coveredAmount > 0 ? max(0, ($tavanirRate - $purchaseRate) * $coveredAmount) : 0;

    // ۹. مبلغ نهایی تحمیل‌شده ماده ۱۶ در صورتحساب دوره
    $totalMade16Price = $bill->renewablePrice;
@endphp

<div class="card custom-card shadow-sm border-0 h-100">
    <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="card-title mb-0 fw-bold text-custom-brown">
            <i class="ri-leaf-line align-middle me-1 text-success"></i> مشمول ماده ۱۶ (انرژی‌های تجدیدپذیر)
        </h6>
        <span class="badge bg-light text-dark border font-monospace fs-12">
            سهم مصوب: {{ $made16Percent }}%
        </span>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle text-center mb-0">
                <thead class="table-custom-header">
                <tr>
                    <th class="py-3">میزان مشمول (kWh)</th>
                    <th class="py-3">میزان خرید (kWh)</th>
                    <th class="py-3">نرخ خرید (ریال)</th>
                    <th class="py-3">نرخ توانیر (ریال)</th>
                    <th class="py-3">نرخ مابه‌التفاوت (ریال)</th>
                    <th class="py-3">مازاد خرید (kWh)</th>
                    <th class="py-3">سود خرید (ریال)</th>
                    <th class="py-3 bg-light">مبلغ صورتحساب (ریال)</th>
                </tr>
                </thead>

                <tbody class="table-custom-body">
                <tr>
                    {{-- ۱. میزان مشمول --}}
                    <td class="font-monospace fw-bold text-dark py-3">
                        {{ number_format($subjectAmount) }}
                    </td>

                    {{-- ۲. میزان خرید --}}
                    <td class="font-monospace py-3 {{ $purchasedAmount > 0 ? 'text-success fw-bold' : 'text-muted' }}">
                        {{ number_format($purchasedAmount) }}
                    </td>

                    {{-- ۳. نرخ خرید --}}
                    <td class="font-monospace py-3 text-muted">
                        {{ number_format($purchaseRate) }}
                    </td>

                    {{-- ۴. نرخ توانیر --}}
                    <td class="font-monospace py-3 text-muted">
                        {{ number_format($tavanirRate) }}
                    </td>

                    {{-- ۵. نرخ مابه‌التفاوت --}}
                    <td class="font-monospace py-3 text-custom-brown">
                        {{ number_format($diffRate) }}
                    </td>

                    {{-- ۶. مازاد خرید --}}
                    <td class="font-monospace py-3 {{ $unUsedPurchased > 0 ? 'text-primary fw-bold' : 'text-muted' }}">
                        {{ number_format($unUsedPurchased) }}
                    </td>

                    {{-- ۷. سود خرید --}}
                    <td class="font-monospace py-3 text-success fw-bold">
                        {{ number_format($purchaseProfit) }}
                    </td>

                    {{-- ۸. مبلغ نهایی ماده ۱۶ در قبض --}}
                    <td class="font-monospace py-3 bg-light fw-bold fs-15 text-danger">
                        {{ number_format($totalMade16Price) }}
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
