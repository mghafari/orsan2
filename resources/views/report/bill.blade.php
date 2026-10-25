@extends('layouts.master')

@php
    $selectedCustomerId = request('customer_id',$customer->id ?? null);
    $selectedPeriodId   = request('period_id',$period->id ?? null);
@endphp

@section('content')
    <div class="container-fluid py-4" dir="rtl">

        {{-- ۱. نوار فیلتر و ابزارها --}}
        <div class="card custom-card border-0 shadow-sm mb-4">
            <div class="card-body p-3">
                <form method="GET" action="{{ url()->current() }}" class="row g-2 align-items-center">
                    <div class="col-md-4 col-12">
                        <label class="form-label fs-12 text-muted mb-1">انتخاب مشترک:</label>
                        <select name="customer_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- انتخاب کنید --</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ $selectedCustomerId ==$c->id ? 'selected' : '' }}>
                                    {{ $c->name }} (شناسه: {{ $c->code ?? $c->id }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4 col-12">
                        <label class="form-label fs-12 text-muted mb-1">دوره صورتحساب:</label>
                        <select name="period_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- انتخاب کنید --</option>
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" {{ $selectedPeriodId ==$p->id ? 'selected' : '' }}>
                                    {{ $p->title ?? ($p->year . ' / ' .$p->month) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4 col-12 text-md-end text-start mt-md-4 mt-2">
                        @if(isset($bill) &&$bill)
                            <button type="button" class="btn btn-sm btn-outline-secondary me-1" onclick="window.print()">
                                <i class="ri-printer-line align-middle me-1"></i> چاپ گزارش
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        @if(isset($error) &&$error)
            <div class="alert alert-danger border-0 shadow-sm mb-4">
                <i class="ri-error-warning-line me-2 align-middle"></i> {{ $error }}
            </div>
        @endif

        @if(isset($bill) &&$bill)
            @php
                $grandTotalCost =$bill->totalPrice() + $profit->totalCost();$totalProfitVal = $profit->totalProfit();$profitPercent  = $profit->totalBenefitPercent();$effectiveRate  = $costPerKw->cost();$hasRenewable   = ($bill->purchases &&$bill->purchases->renewable()->total() > 0);

                // داده‌های سناریوی مالی (با بورس در برابر بدون بورس)
                $costWithoutPurchases = $grandTotalCost + max(0,$totalProfitVal);
            @endphp

            {{-- ۲. کارت‌های خلاصه مدیریتی (KPIs) --}}
            <div class="row g-3 mb-4">
                <div class="col-xl-4 col-md-6 col-12">
                    <div class="card custom-card border-0 shadow-sm h-100 border-start border-4 border-primary">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fs-12 fw-medium d-block mb-1">کل هزینه سبد انرژی (قبض + بورس + ترانزیت)</span>
                                <h4 class="fw-bold font-monospace text-dark mb-0 fs-20">
                                    {{ number_format($grandTotalCost) }} <span class="fs-12 fw-normal text-muted">ریال</span>
                                </h4>
                            </div>
                            <div class="avatar avatar-md bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                <i class="ri-wallet-3-line fs-20"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-md-6 col-12">
                    <div class="card custom-card border-0 shadow-sm h-100 border-start border-4 {{ $totalProfitVal >= 0 ? 'border-success' : 'border-danger' }}">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fs-12 fw-medium d-block mb-1">سود خالص معاملات بورس و دوجانبه</span>
                                <h4 class="fw-bold font-monospace {{ $totalProfitVal >= 0 ? 'text-success' : 'text-danger' }} mb-0 fs-20">
                                    {{ $totalProfitVal > 0 ? '+' : '' }}{{ number_format($totalProfitVal) }}
                                    <span class="badge {{ $totalProfitVal >= 0 ? 'bg-success' : 'bg-danger' }} fs-11 ms-2 font-monospace">
                                    {{ $profitPercent > 0 ? '+' : '' }}{{$profitPercent }}%
                                </span>
                                </h4>
                            </div>
                            <div class="avatar avatar-md {{ $totalProfitVal >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                <i class="ri-funds-line fs-20"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-md-12 col-12">
                    <div class="card custom-card border-0 shadow-sm h-100 border-start border-4 border-warning">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fs-12 fw-medium d-block mb-1">بهای تمام‌شده موثر هر کیلووات‌ساعت</span>
                                <h4 class="fw-bold font-monospace text-dark mb-0 fs-20">
                                    {{ number_format($effectiveRate, 1) }} <span class="fs-12 fw-normal text-muted">ریال / kWh</span>
                                </h4>
                            </div>
                            <div class="avatar avatar-md bg-warning-subtle text-warning rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                <i class="ri-scales-3-line fs-20"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ۳. تب‌های ناوبری چهارگانه --}}
            <div class="card custom-card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom p-2">
                    <ul class="nav nav-pills nav-fill gap-2" id="billTab" role="tablist">
                        {{-- تب ۱: مصارف --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active py-2 fs-13 fw-semibold" id="tab-consumption-btn" data-bs-toggle="tab" data-bs-target="#tab-consumption" type="button" role="tab">
                                <i class="ri-flashlight-line me-1 align-middle"></i> ۱. مصارف انرژی (اکتیو و راکتیو)
                            </button>
                        </li>

                        {{-- تب ۲: پایش دیماند و ضریب بار (جدید) --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 fs-13 fw-semibold" id="tab-loadfactor-btn" data-bs-toggle="tab" data-bs-target="#tab-loadfactor" type="button" role="tab">
                                <i class="ri-dashboard-line me-1 align-middle"></i> ۲. پایش دیماند و ضریب بار
                            </button>
                        </li>

                        {{-- تب ۳: ریز هزینه‌ها --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 fs-13 fw-semibold" id="tab-bill-costs-btn" data-bs-toggle="tab" data-bs-target="#tab-bill-costs" type="button" role="tab">
                                <i class="ri-file-list-3-line me-1 align-middle"></i> ۳. ریز هزینه‌های صورتحساب
                            </button>
                        </li>

                        {{-- تب ۴: معاملات بورس --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 fs-13 fw-semibold" id="tab-market-purchases-btn" data-bs-toggle="tab" data-bs-target="#tab-market-purchases" type="button" role="tab">
                                <i class="ri-exchange-line me-1 align-middle"></i> ۴. معاملات بورس و دوجانبه
                                <span class="badge bg-success-subtle text-success fs-10 ms-1">+ تجدیدپذیر</span>
                            </button>
                        </li>

                        {{-- تب ۵: آنالیز بهای تمام‌شده --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 fs-13 fw-semibold" id="tab-cost-analysis-btn" data-bs-toggle="tab" data-bs-target="#tab-cost-analysis" type="button" role="tab">
                                <i class="ri-pie-chart-2-line me-1 align-middle"></i> ۵. آنالیز بهای تمام‌شده
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- ۴. محتوای تب‌ها --}}
            <div class="tab-content" id="billTabContent">

                {{-- تب ۱: مصارف (شامل مصارف اکتیو، راکتیو و توزیع زمانی مصرف) --}}
                <div class="tab-pane fade show active" id="tab-consumption" role="tabpanel">
                    @include('report.bill.tabConsumption', [
                        'bill'   => $bill,
                        'change' => $change,
                        'rows'   => $rows
                    ])
                </div>
                {{-- تب ۲: دیماند و ضریب بار --}}
                <div class="tab-pane fade" id="tab-loadfactor" role="tabpanel">
                    @include('report.bill.tabLoadFactor', ['bill' => $bill])
                </div>

                {{-- تب ۳: ریز هزینه‌های صورتحساب و ترانزیت --}}
                <div class="tab-pane fade" id="tab-bill-costs" role="tabpanel">
                    @include('report.bill.tabBillCosts', ['bill' => $bill])
                </div>

                {{-- تب ۳: معاملات بورس و دوجانبه --}}
                <div class="tab-pane fade" id="tab-market-purchases" role="tabpanel">
                    <div class="mb-4">
                        @include('report.bill.bilateralTable', ['bill' => $bill, 'rows' =>$rows])
                    </div>

                    @if($hasRenewable)
                        <div class="mb-4">
                            @include('report.bill.renewableTable', ['bill' => $bill, 'rows' =>$rows])
                        </div>
                    @endif

                    <div class="mb-4">
                        @include('report.bill.benefitPurchase', ['profit' => $profit])
                    </div>
                </div>

                {{-- تب ۴: آنالیز بهای تمام‌شده --}}
                <div class="tab-pane fade" id="tab-cost-analysis" role="tabpanel">
                    @include('report.bill.costPerKw', ['costPerKw' => $costPerKw, 'profit' =>$profit])
                </div>

            </div>
        @endif
    </div>

    {{-- اسکریپت رندر نمودار سناریوی مالی تب ۲ --}}
    @if(isset($bill) &&$bill)
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                if (typeof ApexCharts === 'undefined') return;

                const scenarioEl = document.querySelector("#chart-scenario-compare");
                if (scenarioEl) {
                    const scenarioOptions = {
                        series: [{
                            name: 'مبلغ پرداختی (ریال)',
                            data: [{{ (float) $grandTotalCost }}, {{ (float)$costWithoutPurchases }}]
                        }],
                        chart: {
                            type: 'bar',
                            height: 260,
                            fontFamily: 'inherit',
                            toolbar: { show: false }
                        },
                        plotOptions: {
                            bar: {
                                distributed: true,
                                borderRadius: 6,
                                columnWidth: '40%',
                                dataLabels: { position: 'top' }
                            }
                        },
                        colors: ['#1a4d2e', '#c5221f'],
                        xaxis: {
                            categories: ['سناریوی فعلی (با خرید بورس و دوجانبه)', 'سناریوی بدون خرید (۱۰۰٪ تعرفه شبکه)'],
                            labels: { style: { fontSize: '12px', fontWeight: 600 } }
                        },
                        yaxis: {
                            labels: {
                                formatter: function (val) {
                                    return (val / 1000000).toLocaleString('fa-IR') + ' م.ر';
                                }
                            }
                        },
                        dataLabels: {
                            enabled: true,
                            formatter: function (val) {
                                return Number(val).toLocaleString('fa-IR') + ' ریال';
                            },
                            offsetY: -20,
                            style: { fontSize: '11px', colors: ["#304758"] }
                        },
                        legend: { show: false },
                        tooltip: {
                            y: {
                                formatter: function (val) {
                                    return Number(val).toLocaleString('fa-IR') + ' ریال';
                                }
                            }
                        }
                    };
                    const scenarioChart = new ApexCharts(scenarioEl, scenarioOptions);
                    scenarioChart.render();
                }
            });
        </script>


    {{-- فراخوانی نمودارهای مصرف و هزینه --}}
    @if(view()->exists('charts.piechartConsum'))
        @include('charts.piechartConsum', ['bill' => $bill, 'rows' =>$rows])
    @endif

    @if(view()->exists('charts.piechartCost'))
        @include('charts.piechartCost', ['costPerKw' => $costPerKw])
    @endif

    {{-- اسکریپت همگام‌سازی تب‌ها و بازترسیم خودکار ApexCharts --}}
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const hash = window.location.hash;
            if (hash) {
                const targetButton = document.querySelector(`button[data-bs-target="${hash}"]`);
                if (targetButton) {
                    const tabInstance = new bootstrap.Tab(targetButton);
                    tabInstance.show();
                }
            }

            const tabButtons = document.querySelectorAll('button[data-bs-toggle="tab"]');
            tabButtons.forEach(button => {
                button.addEventListener('shown.bs.tab', function (e) {
                    const targetHash = e.target.getAttribute('data-bs-target');
                    history.replaceState(null, null, targetHash);

                    // با فعال شدن تب پنهان، ابعاد چارت‌ها مجدداً محاسبه و ترسیم می‌شود
                    window.dispatchEvent(new Event('resize'));
                });
            });
        });
    </script>
    @endif
@endsection
