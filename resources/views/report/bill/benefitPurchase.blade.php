@php
    $totalPurchaseAmount = 0;
    $totalPurchaseCost   = 0;
    $totalProfit         = 0;

    // واکشی انواع خرید از مدل Purchase
    $purchaseTypes = method_exists(\App\Models\Purchase::class, 'types')
        ? \App\Models\Purchase::types()
        : [
            \App\Models\Purchase::TYPE_BILATERAL                  => 'قرارداد دوجانبه',
            \App\Models\Purchase::TYPE_BOURSE                     => 'بورس انرژی',
            \App\Models\Purchase::TYPE_GREEN_BOURSE               => 'تابلوی سبز (تجدیدپذیر)',
            \App\Models\Purchase::TYPE_DONT_CUTTOFF               => 'خرید بدون قطع',
            \App\Models\Purchase::TYPE_ENERGY_SAVING_CERTIFICATE  => 'گواهی صرفه‌جویی',
        ];
@endphp

<div class="card custom-card shadow-sm border-0 h-100">
    <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="card-title mb-0 fw-bold text-custom-brown">
            <i class="ri-funds-line align-middle me-1 text-success"></i> تحلیل سودآوری سبد خریدهای انرژی
        </h6>
        <span class="badge bg-light text-muted border font-monospace fs-12">
            مقایسه با تعرفه شبکه سراسری
        </span>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle text-center mb-0">
                <thead class="table-custom-header">
                <tr>
                    <th class="py-3">نوع قرارداد</th>
                    <th class="py-3">میزان خرید (kWh)</th>
                    <th class="py-3">نرخ میان‌باری (ریال)</th>
                    <th class="py-3">نرخ اوج‌بار (ریال)</th>
                    <th class="py-3">نرخ کم‌باری (ریال)</th>
                    <th class="py-3">نرخ جمعه (ریال)</th>
                    <th class="py-3">بهای پرداختی (ریال)</th>
                    <th class="py-3">سود خرید (ریال)</th>
                    <th class="py-3 bg-light">کاهش هزینه (%)</th>
                </tr>
                </thead>

                <tbody class="table-custom-body">
                @foreach ($purchaseTypes as $type => $title)
                    @php
                        // اجرای محاسبات فقط یک‌بار به‌ازای هر نوع خرید برای بهینه‌سازی سرعت
                        $res = $profit->result($type);

                        $hasPurchase = $res->amountPurchase > 0;
                        $isProfitable = $res->difference >= 0;

                        $totalPurchaseAmount += $res->amountPurchase;
                        $totalPurchaseCost   += $res->purchaseCost;
                        $totalProfit         += $res->difference;
                    @endphp

                    <tr class="{{ $hasPurchase ? '' : 'opacity-75' }}">
                        {{-- نوع قرارداد --}}
                        <td class="fw-bold text-dark py-3">
                            <i class="ri-checkbox-blank-circle-fill fs-9 me-1 {{ $hasPurchase ? ($isProfitable ? 'text-success' : 'text-danger') : 'text-muted' }}"></i>
                            {{ $title }}
                        </td>

                        {{-- میزان خرید --}}
                        <td class="font-monospace py-3 {{ $hasPurchase ? 'fw-bold text-dark' : 'text-muted' }}">
                            {{ number_format($res->amountPurchase) }}
                        </td>

                        {{-- نرخ میان‌باری --}}
                        <td class="font-monospace py-3 text-muted">
                            {{ $hasPurchase ? number_format($res->rate['mid'] ?? 0) : '-' }}
                        </td>

                        {{-- نرخ اوج‌بار --}}
                        <td class="font-monospace py-3 text-muted">
                            {{ $hasPurchase ? number_format($res->rate['peak'] ?? 0) : '-' }}
                        </td>

                        {{-- نرخ کم‌باری --}}
                        <td class="font-monospace py-3 text-muted">
                            {{ $hasPurchase ? number_format($res->rate['low'] ?? 0) : '-' }}
                        </td>

                        {{-- نرخ جمعه --}}
                        <td class="font-monospace py-3 text-muted">
                            {{ $hasPurchase ? number_format($res->rate['friday'] ?? 0) : '-' }}
                        </td>

                        {{-- بهای پرداختی با احتساب ارزش افزوده --}}
                        <td class="font-monospace py-3 text-dark">
                            {{ number_format($res->purchaseCost) }}
                        </td>

                        {{-- سود حاصل از خرید --}}
                        <td class="font-monospace py-3 fw-bold {{ $isProfitable ? 'text-success' : 'text-danger' }}">
                            {{ number_format($res->difference) }}
                        </td>

                        {{-- درصد کاهش هزینه --}}
                        <td class="py-3 bg-light">
                            @if($hasPurchase)
                                <span class="badge {{ $isProfitable ? 'bg-success' : 'bg-danger' }} font-monospace fs-12">
                                    {{ $res->percent > 0 ? '+' : '' }}{{ $res->percent }}%
                                </span>
                            @else
                                <span class="text-muted font-monospace fs-12">۰%</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>

                @php
                    // درصد سود تجمیعی واقعی به جای جمع ساده درصدها
                    $overallPercent = method_exists($profit, 'totalBenefitPercent')
                        ? $profit->totalBenefitPercent()
                        : ($totalPurchaseCost > 0 ? round(($totalProfit / ($totalPurchaseCost + $totalProfit)) * 100, 2) : 0);
                @endphp

                <tfoot class="table-light fw-bold text-center border-top border-2">
                <tr>
                    <td class="py-3 text-dark">جمع کل سبد خرید</td>
                    <td class="py-3 font-monospace fs-15 text-dark">{{ number_format($totalPurchaseAmount) }}</td>
                    <td class="py-3" colspan="4"></td>
                    <td class="py-3 font-monospace fs-15 text-dark">{{ number_format($totalPurchaseCost) }}</td>
                    <td class="py-3 font-monospace fs-15 text-success">{{ number_format($totalProfit) }}</td>
                    <td class="py-3 bg-light">
                        <span class="badge bg-custom-green font-monospace fs-13 px-2 py-1">
                            {{ $overallPercent > 0 ? '+' : '' }}{{ $overallPercent }}%
                        </span>
                    </td>
                </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
