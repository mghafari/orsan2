@php
    $maxDemand       = $bill->maxDemand();
    $contractPower   = $bill->contractPower();
    $excessDemand    = $bill->excessDemand();
    $hasDemandAbuse  = $bill->hasDemandAbuse();
    $hasDemandPenalty = $bill->hasDemandPenalty();
    $unusedCapacity  = max(0, $contractPower - $maxDemand);

    $lfSummary       = $bill->loadFactorSummary();
    $loadFactorVal   = $bill->loadFactor();
    $avgPowerKw      = $lfSummary['average_power_kw'] ?? round($bill->totalActiveConsumption() / 720, 1);
    $par             = $avgPowerKw > 0 ? round($maxDemand / $avgPowerKw, 2) : 0;
@endphp

<div class="load-factor-tab-wrapper">

    {{-- ۱. چهار شاخص مهندسی توان --}}
    <div class="row g-3 mb-4">
        {{-- دیماند مصرفی --}}
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card custom-card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted fs-12 fw-medium">دیماند ماکزیمم قرائت‌شده</span>
                        <div class="avatar avatar-sm bg-danger-subtle text-danger rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="ri-speed-up-line fs-18"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold  text-dark mb-1 fs-20">
                        {{ number_format($maxDemand) }}
                        <span class="fs-12 fw-normal text-muted">kW</span>
                    </h4>
                    <span class="fs-11 text-muted">بالاترین توان لحظه‌ای در دوره</span>
                </div>
            </div>
        </div>

        {{-- قدرت قراردادی مجاز --}}
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card custom-card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted fs-12 fw-medium">قدرت مجاز قراردادی</span>
                        <div class="avatar avatar-sm bg-success-subtle text-success rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="ri-shield-check-line fs-18"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold  text-dark mb-1 fs-20">
                        {{ number_format($contractPower) }}
                        <span class="fs-12 fw-normal text-muted">kW</span>
                    </h4>
                    <span class="fs-11 text-muted">سقف مجاز بدون جریمه</span>
                </div>
            </div>
        </div>

        {{-- توان میانگین دوره --}}
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card custom-card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted fs-12 fw-medium">توان متوسط کارکرد (P_avg)</span>
                        <div class="avatar avatar-sm bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="ri-line-chart-line fs-18"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold  text-primary mb-1 fs-20">
                        {{ number_format($avgPowerKw) }}
                        <span class="fs-12 fw-normal text-muted">kW</span>
                    </h4>
                    <span class="fs-11 text-muted">بار متوسط پایدار خطوط</span>
                </div>
            </div>
        </div>

        {{-- درصد ضریب بار --}}
        <div class="col-xl-3 col-md-6 col-12">
            <div class="card custom-card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted fs-12 fw-medium">ضریب بار (Load Factor)</span>
                        <div class="avatar avatar-sm bg-info-subtle text-info rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="ri-pie-chart-line fs-18"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold  text-dark mb-1 fs-20" dir="ltr">
                        {{ $loadFactorVal }}%
                    </h4>
                    <span class="badge bg-{{ $lfSummary['badge_color'] ?? 'info' }}-subtle text-{{ $lfSummary['badge_color'] ?? 'info' }} fs-11">
                        {{ $lfSummary['status_label'] ?? 'معمولی' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- ۲. تحلیل گرافیکی ضریب بار و سطوح توان --}}
    <div class="card custom-card shadow-sm border-0 mb-4">
        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="card-title mb-0 fw-bold text-dark fs-13">
                <i class="ri-dashboard-line align-middle me-1 text-primary"></i>
                تحلیل گرافیکی بهره‌وری و توزیع سطوح توان الکتریکی
            </h6>
            <span class="badge bg-light text-muted border  fs-11">
                ساعات محاسبه دوره: ۷۲۰ ساعت
            </span>
        </div>
        <div class="card-body p-3">
            <div class="row align-items-center g-3">
                {{-- گیج شعاعی --}}
                <div class="col-xl-4 col-md-5 col-12 text-center border-end">
                    <div id="tab-lf-gauge" style="min-height: 250px;"></div>
                    <div class="mt-n2">
                        <span class="fs-12 text-muted d-block">نسبت بار میانگین به پیک دیماند</span>
                        <strong class="fs-13 text-dark">ضریب بهره‌وری خطوط: {{ $loadFactorVal }}%</strong>
                    </div>
                </div>

                {{-- نمودار میله‌ای راست‌به‌چپ سطوح توان --}}
                <div class="col-xl-8 col-md-7 col-12">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fs-12 text-muted fw-semibold">مقایسه دیماند با ظرفیت قراردادی و توان متوسط (kW):</span>
                        <span class="fs-11 text-muted">نسبت پیک به میانگین (PAR): {{ $par }}</span>
                    </div>

                    <div id="tab-lf-hierarchy" style="min-height: 200px;"></div>

                    <div class="row g-2 text-center pt-2 border-top mt-2">
                        <div class="col-4 border-end">
                            <span class="text-muted fs-11 d-block">دیماند پیک لحظه‌ای:</span>
                            <span class="fw-bold  text-danger fs-13">{{ number_format($maxDemand) }} kW</span>
                        </div>
                        <div class="col-4 border-end">
                            <span class="text-muted fs-11 d-block">قدرت مجاز قراردادی:</span>
                            <span class="fw-bold  text-success fs-13">{{ number_format($contractPower) }} kW</span>
                        </div>
                        <div class="col-4">
                            <span class="text-muted fs-11 d-block">ظرفیت رزرو خالی:</span>
                            <span class="fw-bold  text-primary fs-13">{{ number_format($unusedCapacity) }} kW</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ۳. وضعیت دیماند و جریمه تجاوز از قدرت --}}
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card custom-card shadow-sm border-0 border-start border-4 {{ $hasDemandAbuse ? 'border-danger' : 'border-success' }}">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-bold text-dark fs-13">
                        <i class="ri-speed-up-line align-middle me-1 {{ $hasDemandAbuse ? 'text-danger' : 'text-success' }}"></i>
                        وضعیت انطباق مصرف با قدرت مجاز قراردادی
                    </h6>
                    <span class="badge {{ $hasDemandAbuse ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }} fs-11">
                        @if($hasDemandAbuse)
                            {{ $hasDemandPenalty ? 'تجاوز از قدرت؛ جریمه محاسبه شد' : 'تجاوز از قدرت؛ جریمه اعمال نشد' }}
                        @else
                            منطبق بر قرارداد
                        @endif
                    </span>
                </div>
                <div class="card-body p-3">
                    @if($hasDemandAbuse)
                        <div class="text-danger d-flex align-items-start mb-2">
                            <i class="ri-alert-fill fs-18 me-2 mt-1"></i>
                            <div>
                                <strong>تجاوز از قدرت مجاز رخ داده است:</strong>
                                توان برداشتی به میزان <strong>{{ number_format($excessDemand) }} kW</strong> از سقف قرارداد بیشتر بوده است.
                                @if($hasDemandPenalty)
                                    مبلغ <strong>{{ number_format($bill->abuseOfPowerPrice) }} ریال</strong> جریمه در صورتحساب محاسبه شده است.
                                @else
                                    جریمهٔ دیماند در صورتحساب این دوره لحاظ نشده و مبلغ آن <strong>صفر ریال</strong> است.
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="text-success d-flex align-items-center mb-2">
                            <i class="ri-checkbox-circle-fill fs-18 me-2"></i>
                            <div>
                                <strong>وضعیت دیماند کاملاً مطلوب است:</strong>
                                حداکثر توان برداشتی در تمام طول دوره پایین‌تر از سقف قراردادی بوده و جریمه تجاوز از قدرت صفر ریال است.
                            </div>
                        </div>
                    @endif
                    <div class="text-muted fs-12 mt-2 pt-2 border-top">
                        @if($hasDemandAbuse)
                            ظرفیت رزرو امن وجود ندارد؛ دیماند فعلی <strong>{{ number_format($excessDemand) }} کیلووات</strong> از قدرت قراردادی بیشتر است.
                        @else
                            ظرفیت استفاده‌نشده تا سقف قرارداد <strong>{{ number_format($unusedCapacity) }} کیلووات</strong> است.
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
    (function() {
        function renderLoadFactorTabCharts() {
            if (typeof ApexCharts === 'undefined') {
                setTimeout(renderLoadFactorTabCharts, 120);
                return;
            }

            // ۱. گیج شعاعی ضریب بار
            const gaugeEl = document.getElementById("tab-lf-gauge");
            if (gaugeEl) {
                gaugeEl.innerHTML = '';
                const val = {{ (float) $loadFactorVal }};
                const color = val >= 70 ? '#10b981' : (val >= 50 ? '#f59e0b' : '#ef4444');

                new ApexCharts(gaugeEl, {
                    series: [val],
                    chart: { type: 'radialBar', height: 250, sparkline: { enabled: true } },
                    plotOptions: {
                        radialBar: {
                            startAngle: -100,
                            endAngle: 100,
                            track: { background: "#f1f5f9", strokeWidth: '95%' },
                            dataLabels: {
                                name: { show: true, fontSize: '12px', color: '#64748b', offsetY: -10 },
                                value: {
                                    offsetY: 5,
                                    fontSize: '24px',
                                    fontWeight: '700',
                                    fontFamily: 'inherit',
                                    formatter: v => v + '%'
                                }
                            }
                        }
                    },
                    fill: { colors: [color] },
                    labels: ['ضریب بار (LF)']
                }).render();
            }

            // ۲. نمودار میله‌ای سطوح توان (RTL)
            const hierEl = document.getElementById("tab-lf-hierarchy");
            if (hierEl) {
                hierEl.innerHTML = '';
                new ApexCharts(hierEl, {
                    series: [{
                        name: 'توان الکتریکی',
                        data: [{{ (float) $contractPower }}, {{ (float) $maxDemand }}, {{ (float) $avgPowerKw }}]
                    }],
                    chart: {
                        type: 'bar',
                        height: 200,
                        fontFamily: 'inherit',
                        toolbar: { show: false }
                    },
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            distributed: true,
                            borderRadius: 6,
                            barHeight: '52%',
                            dataLabels: { position: 'bottom' }
                        }
                    },
                    colors: ['#10b981', '#ef4444', '#3b82f6'],
                    yaxis: {
                        opposite: true,
                        labels: { style: { fontFamily: 'inherit', fontSize: '12px', fontWeight: 600 } }
                    },
                    xaxis: {
                        categories: ['قدرت مجاز قراردادی', 'دیماند ماکزیمم (پیک)', 'توان میانگین خطوط'],
                        reversed: true,
                        labels: {
                            style: { fontFamily: 'inherit', fontSize: '11px' },
                            formatter: v => Number(v).toLocaleString('fa-IR') + ' kW'
                        }
                    },
                    dataLabels: {
                        enabled: true,
                        textAnchor: 'start',
                        offsetX: -6,
                        style: { fontFamily: 'inherit', fontSize: '11px', fontWeight: 700, colors: ['#334155'] },
                        formatter: v => Number(v).toLocaleString('fa-IR') + ' kW'
                    },
                    legend: { show: false },
                    tooltip: {
                        theme: 'light',
                        y: { formatter: v => Number(v).toLocaleString('fa-IR') + ' کیلووات' }
                    }
                }).render();
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener("DOMContentLoaded", renderLoadFactorTabCharts);
        } else {
            renderLoadFactorTabCharts();
        }

        const btn = document.getElementById('tab-loadfactor-btn');
        if (btn) {
            btn.addEventListener('shown.bs.tab', function() {
                setTimeout(renderLoadFactorTabCharts, 50);
            });
        }
    })();
</script>
