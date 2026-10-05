@php
$costPercentages = $costPerKw->percent();
$totalAllCosts   = 0;
foreach ($costPercentages as $item) {
$totalAllCosts += (float) ($item['price'] ?? 0);
}
@endphp

<div class="row g-3 mb-4">
    {{-- ۱. جدول سهم هر بخش از هزینه‌های کل انرژی --}}
    <div class="col-xl-6 col-lg-12">
        <div class="card custom-card shadow-sm border-0 h-100">
            <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold text-custom-brown">
                    <i class="ri-pie-chart-2-line align-middle me-1"></i> ساختار بهای تمام‌شده و سهم هزینه‌ها
                </h6>
                <span class="badge bg-light text-muted border font-monospace fs-12">
                    ارزش کل سبد انرژی
                </span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle text-center mb-0">
                        <thead class="table-custom-header">
                        <tr>
                            <th class="py-3 text-start ps-4">سرفصل هزینه</th>
                            <th class="py-3">مبلغ پرداختی (ریال)</th>
                            <th class="py-3 bg-light">سهم از کل هزینه (%)</th>
                        </tr>
                        </thead>

                        <tbody class="table-custom-body">
                        @foreach($costPercentages as $label => $data)
                        @php
                        $price   = (float) ($data['price'] ?? 0);
                        $percent = (float) ($data['percent'] ?? 0);
                        $hasCost = $price > 0;
                        @endphp
                        <tr class="{{ $hasCost ? '' : 'opacity-50' }}">
                            <td class="text-start ps-4 fw-medium text-dark py-2">
                                <i class="ri-checkbox-blank-circle-fill fs-9 me-2 {{ $hasCost ? 'text-custom-green' : 'text-muted' }}"></i>
                                {{ $label }}
                            </td>
                            <td class="font-monospace py-2 {{ $hasCost ? 'fw-bold text-dark' : 'text-muted' }}">
                                {{ number_format($price) }}
                            </td>
                            <td class="py-2 bg-light">
                                    <span class="badge {{ $hasCost ? 'bg-light text-dark border' : 'bg-transparent text-muted' }} font-monospace fs-12">
                                        %{{ number_format($percent, 1) }}
                                    </span>
                            </td>
                        </tr>
                        @endforeach
                        </tbody>

                        <tfoot class="table-light fw-bold text-center border-top border-2">
                        <tr>
                            <td class="py-3 text-start ps-4 text-dark">مجموع کل هزینه‌ها</td>
                            <td class="py-3 font-monospace fs-15 text-custom-green">{{ number_format($totalAllCosts) }}</td>
                            <td class="py-3 bg-light font-monospace text-dark">۱۰۰%</td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ۲. نمودار دایره‌ای توزیع هزینه‌ها --}}
    <div class="col-xl-3 col-md-6">
        <div class="card custom-card shadow-sm border-0 h-100">
            <div class="card-header bg-transparent border-bottom py-3">
                <span class="fw-bold text-dark fs-13">توزیع گرافیکی هزینه‌های دوره</span>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center p-2">
                <div id="pie-cost" style="width: 100%; min-height: 280px;"></div>
            </div>
        </div>
    </div>

    {{-- ۳. کارت‌های شاخص کلیدی (KPIs) --}}
    <div class="col-xl-3 col-md-6 d-flex flex-column gap-3">
        {{-- کارت بهای تمام‌شده هر کیلووات ساعت --}}
        <div class="kpi-card p-3 flex-fill d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted fs-13 fw-medium">بهای تمام‌شده هر کیلووات‌ساعت</span>
                <div class="avatar avatar-sm bg-custom-green rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                    <i class="ri-scales-3-line fs-18 text-white"></i>
                </div>
            </div>
            <div>
                <h3 class="fw-bold font-monospace text-custom-green mb-0 fs-24">
                    {{ number_format($costPerKw->cost(), 1) }}
                </h3>
                <span class="fs-12 text-muted">ریال به ازای هر کیلووات‌ساعت مصرفی</span>
            </div>
            <div class="border-top pt-2 mt-2 fs-11 text-muted">
                شامل بهای انرژی، عوارض، ترانزیت و خریدهای بورس
            </div>
        </div>

        {{-- کارت درصد صرفه‌جویی در بهای انرژی --}}
        <div class="kpi-card p-3 flex-fill d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted fs-13 fw-medium">صرفه‌جویی در انرژی پایه شبکه</span>
                <div class="avatar avatar-sm bg-custom-brown rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                    <i class="ri-percent-line fs-18 text-white"></i>
                </div>
            </div>
            @php
            $savingPercent = round((float) $profit->electricPriceBenefitPercent(), 1);
            @endphp
            <div>
                <h3 class="fw-bold font-monospace mb-0 fs-24 {{ $savingPercent >= 0 ? 'text-success' : 'text-danger' }}" dir="ltr">
                    {{ $savingPercent > 0 ? '+' : '' }}{{ $savingPercent }}%
                </h3>
                <span class="fs-12 text-muted">نسبت به تأمین ۱۰۰٪ انرژی از شبکه سراسری</span>
            </div>
            <div class="border-top pt-2 mt-2 fs-11 text-muted">
                ناشی از جایگزینی خرید دوجانبه و بورس به‌جای تعرفه نیابت
            </div>
        </div>
    </div>
</div>

@if(view()->exists('charts.piechartCost'))
@include('charts.piechartCost')
@endif
