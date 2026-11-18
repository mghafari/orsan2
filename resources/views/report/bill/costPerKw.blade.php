@php
    // تبدیل ارقام لاتین به فارسی با تفکیک سه‌رقمی
    $toFa = function ($number, $decimals = 0) {
        if (!is_numeric($number)) return $number;
        $formatted = number_format((float)$number, $decimals, '.', ',');
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, $formatted);
    };

    $costPercentages = method_exists($costPerKw, 'percent') ? $costPerKw->percent() : [];
    $totalAllCosts   = 0;
    foreach ($costPercentages as $item) {
        $totalAllCosts += (float) ($item['price'] ?? 0);
    }

    $chartItems = array_filter($costPercentages, fn ($item) => (float) ($item['price'] ?? 0) > 0);
    $visibleCostItems = array_filter($costPercentages, fn ($item) => (float) ($item['price'] ?? 0) != 0.0);
    $costChartLabels = array_keys($chartItems);
    $costChartSeries = array_values(array_map(fn ($item) => (float) $item['price'], $chartItems));

    $unitCost = method_exists($costPerKw, 'cost') ? (float) $costPerKw->cost() : 0.0;
    $savingPercent = isset($profit) && method_exists($profit, 'electricPriceBenefitPercent')
        ? round((float) $profit->electricPriceBenefitPercent(), 1)
        : 0.0;
@endphp

<div class="row g-3 mb-3 align-items-stretch" dir="rtl">
    {{-- ۱. جدول سهم هزینه‌ها --}}
    <div class="col-xl-6 col-lg-12">
        <div class="card custom-card shadow-sm border-0 h-100 mb-0">
            <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold fs-16 text-custom-brown">
                    <i class="ri-pie-chart-2-line align-middle me-1"></i> ساختار بهای تمام‌شده و سهم هزینه‌ها
                </h6>
                <span class="badge bg-light text-muted border fs-13">
                    ارزش کل سبد انرژی
                </span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle text-center mb-0">
                        <thead class="table-custom-header fs-14 fw-bold">
                        <tr>
                            <th class="py-3 text-start ps-4">سرفصل هزینه</th>
                            <th class="py-3">مبلغ پرداختی (ریال)</th>
                            <th class="py-3 bg-light">سهم از کل (%)</th>
                        </tr>
                        </thead>

                        <tbody class="table-custom-body fs-15">
                        @foreach($visibleCostItems as $label => $data)
                            @php
                                $price   = (float) ($data['price'] ?? 0);
                                $percent = (float) ($data['percent'] ?? 0);
                                $hasCost = $price > 0;
                            @endphp
                            <tr class="{{ $hasCost ? '' : 'opacity-50' }}">
                                <td class="text-start ps-4 fw-bold text-dark py-3">
                                    <i class="ri-checkbox-blank-circle-fill fs-9 me-2 {{ $hasCost ? 'text-custom-green' : 'text-muted' }}"></i>
                                    {{ $label }}
                                </td>
                                <td class="py-3 fs-16 {{ $hasCost ? 'fw-bolder text-dark' : 'text-muted' }}">
                                    {{ $toFa($price) }}
                                </td>
                                <td class="py-3 bg-light">
                                    <span class="badge {{ $hasCost ? 'bg-light text-dark border' : 'bg-transparent text-muted' }} fs-14 fw-bold px-2 py-1">
                                        ٪{{ $toFa($percent, 1) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>

                        <tfoot class="table-light fw-bold text-center border-top border-2 fs-16">
                        <tr>
                            <td class="py-3 text-start ps-4 text-dark fs-16 fw-bolder">مجموع کل هزینه‌ها</td>
                            <td class="py-3 fs-17 text-custom-green fw-bolder">{{ $toFa($totalAllCosts) }}</td>
                            <td class="py-3 bg-light text-dark fs-16 fw-bolder">۱۰۰٪</td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ۲. نمودار دایره‌ای توزیع هزینه‌ها --}}
    <div class="col-xl-3 col-md-6">
        <div class="card custom-card shadow-sm border-0 h-100 mb-0">
            <div class="card-header bg-transparent border-bottom py-3">
                <span class="fw-bold text-dark fs-14">توزیع گرافیکی هزینه‌های دوره</span>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center p-2">
                <div id="pie-cost" style="width: 100%;"></div>
            </div>
        </div>
    </div>

    {{-- ۳. کارت‌های شاخص کلیدی (KPIs) درشت و کامپکت بدون گپ --}}
    <div class="col-xl-3 col-md-6 d-flex flex-column gap-3">
        {{-- کارت بهای تمام‌شده هر کیلووات ساعت --}}
        <div class="card custom-card border-0 shadow-sm p-3 flex-fill d-flex flex-column justify-content-between mb-0">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted fs-13 fw-semibold">بهای تمام‌شده هر کیلووات‌ساعت</span>
                <div class="avatar avatar-sm bg-custom-green text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <i class="ri-scales-3-line fs-20"></i>
                </div>
            </div>
            <div>
                <h3 class="fw-bolder text-custom-green mb-0 fs-26">
                    {{ $toFa($unitCost, 1) }}
                </h3>
                <span class="fs-12 text-muted fw-semibold">ریال به ازای هر کیلووات‌ساعت مصرفی</span>
            </div>
            <div class="border-top pt-2 mt-2 fs-11 text-muted">
                شامل بهای انرژی، عوارض، ترانزیت و بورس
            </div>
        </div>

        {{-- کارت درصد صرفه‌جویی --}}
        <div class="card custom-card border-0 shadow-sm p-3 flex-fill d-flex flex-column justify-content-between mb-0">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="text-muted fs-13 fw-semibold">صرفه‌جویی در انرژی پایه شبکه</span>
                <div class="avatar avatar-sm bg-custom-brown text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <i class="ri-percent-line fs-20"></i>
                </div>
            </div>
            <div>
                <h3 class="fw-bolder mb-0 fs-26 {{ $savingPercent >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $savingPercent > 0 ? '+' : '' }}{{ $toFa($savingPercent, 1) }}٪
                </h3>
                <span class="fs-12 text-muted fw-semibold">نسبت به تأمین ۱۰۰٪ انرژی از شبکه سراسری</span>
            </div>
            <div class="border-top pt-2 mt-2 fs-11 text-muted">
                ناشی از جایگزینی خرید دوجانبه و بورس به‌جای تعرفه نیابت
            </div>
        </div>
    </div>
</div>

{{-- فقط یک اسکریپت رندر چارت متصل به تب فعال --}}
<script>
    (function () {
        let chartInstance = null;

        function renderCostChart() {
            const chartElement = document.querySelector("#pie-cost");
            if (!chartElement || typeof ApexCharts === 'undefined') return;

            // جلوگیری از ایجاد فضای خالی اضافه با چک کردن ابعاد
            if (chartElement.offsetWidth === 0) return;

            if (chartInstance) {
                chartInstance.destroy();
            }

            const options = {
                series: @json($costChartSeries),
                labels: @json($costChartLabels),
                chart: {
                    height: 290,
                    type: "donut",
                    fontFamily: 'inherit',
                    toolbar: { show: false }
                },
                colors: ["#1a4d2e", "#8b5a2b", "#2a9d8f", "#e76f51", "#3a86ff", "#8338ec", "#ff006e", "#fb5607", "#588157", "#bc6c25"],
                stroke: { show: true, colors: ['#ffffff'], width: 2 },
                dataLabels: {
                    enabled: true,
                    formatter: function (val) {
                        return Math.round(val).toLocaleString('fa-IR') + "٪";
                    }
                },
                legend: {
                    position: "bottom",
                    fontSize: "12px",
                    itemMargin: { horizontal: 6, vertical: 2 }
                },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '65%',
                            labels: {
                                show: true,
                                name: { show: true, fontSize: '12px' },
                                value: {
                                    show: true,
                                    fontSize: '14px',
                                    fontWeight: 700,
                                    formatter: val => Number(val).toLocaleString('fa-IR') + ' ریال'
                                },
                                total: {
                                    show: true,
                                    label: 'مجموع هزینه',
                                    fontSize: '12px',
                                    formatter: w => {
                                        const sum = w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                        return Number(sum).toLocaleString('fa-IR') + ' ریال';
                                    }
                                }
                            }
                        }
                    }
                }
            };

            chartElement.innerHTML = '';
            chartInstance = new ApexCharts(chartElement, options);
            chartInstance.render();
        }

        // رندر به محض تغییر تب به آنالیز بهای تمام‌شده
        const costTabBtn = document.querySelector('#tab-cost-analysis-btn');
        if (costTabBtn) {
            costTabBtn.addEventListener('shown.bs.tab', function () {
                setTimeout(renderCostChart, 80);
            });
        }

        // اگر تب به طور پیش‌فرض فعال بود
        if (document.querySelector('#tab-cost-analysis').classList.contains('active')) {
            setTimeout(renderCostChart, 150);
        }
    })();
</script>
