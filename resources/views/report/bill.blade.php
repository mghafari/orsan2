@extends('layouts.master')

@section('title', isset($customer) ? 'تحلیل صورتحساب - ' . $customer->name : 'تحلیل و گزارش صورتحساب')

@push('styles')
    <style>
        :root {
            --primary-green: #1a4d2e;
            --primary-green-dark: #133a22;
            --primary-brown: #8b5a2b;
            --primary-brown-dark: #6e4420;
            --bg-light-gray: #f8fafc;
        }

        .text-custom-green { color: var(--primary-green) !important; }
        .text-custom-brown { color: var(--primary-brown) !important; }
        .bg-custom-green { background-color: var(--primary-green) !important; color: #fff !important; }
        .bg-custom-brown { background-color: var(--primary-brown) !important; color: #fff !important; }

        .btn-custom-green {
            background-color: var(--primary-green);
            color: #fff;
            border: none;
            transition: all 0.25s ease;
        }
        .btn-custom-green:hover {
            background-color: var(--primary-green-dark);
            color: #fff;
            box-shadow: 0 4px 12px rgba(26, 77, 46, 0.25);
        }

        .bill-header-card {
            background: linear-gradient(135deg, var(--primary-green) 0%, #173d27 60%, var(--primary-brown) 100%);
            border-radius: 1rem;
            color: white;
            box-shadow: 0 8px 24px rgba(26, 77, 46, 0.18);
        }

        .kpi-card {
            background: #ffffff;
            border-radius: 0.85rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            transition: all 0.25s ease;
        }
        .kpi-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 18px rgba(26, 77, 46, 0.12);
            border-color: #cbd5e1;
        }

        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 0.75rem;
            margin-bottom: 1.25rem;
        }
        .section-header h5 {
            color: var(--primary-brown);
            font-weight: 700;
            margin: 0;
            font-size: 1.1rem;
        }

        .table-custom-header th {
            background-color: #f1f5f9 !important;
            color: #334155;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
            font-size: 0.875rem;
            border-bottom: 2px solid #cbd5e1;
        }
        .table-custom-body td {
            text-align: center;
            vertical-align: middle;
            font-size: 0.9rem;
        }

        .badge-subtle-success { background-color: #e6f4ea; color: #137333; }
        .badge-subtle-danger { background-color: #fce8e6; color: #c5221f; }
        .badge-subtle-warning { background-color: #fef7e0; color: #b06000; }
    </style>
@endpush

@section('content')
    <div class="container-fluid px-3 px-md-4 py-3">

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 d-flex align-items-center" role="alert">
                <i class="ri-error-warning-fill fs-20 me-2"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(isset($error))
            <div class="alert alert-warning shadow-sm border-0 d-flex align-items-center mb-4" role="alert">
                <i class="ri-alert-line fs-20 me-2"></i>
                <div>{{ $error }}</div>
            </div>
        @endif

        {{-- ماژول انتخاب مشترک و دوره --}}
        @include('report.bill.selectCustomerPeriod')

        @if(isset($bill) && isset($customer) && isset($period))

            {{-- ۱. نوار اطلاعات هدر و کلیدهای عملیاتی --}}
            <div class="bill-header-card p-4 mb-4">
                <div class="row align-items-center gy-3">
                    <div class="col-lg-7 col-md-12">
                        <div class="d-flex align-items-center flex-wrap gap-4">
                            <div>
                                <span class="fs-12 text-light opacity-75 d-block">مشترک صنعتی:</span>
                                <h3 class="fs-20 fw-bold mb-0 text-white">
                                    <i class="ri-building-line align-middle text-warning me-1"></i>
                                    {{ $customer->name }}
                                </h3>
                            </div>
                            <div class="border-start border-light border-opacity-25 ps-4">
                                <span class="fs-12 text-light opacity-75 d-block">دوره صورتحساب:</span>
                                <span class="fs-16 fw-bold text-light">
                                    <i class="ri-calendar-check-line align-middle me-1"></i>
                                    {{ $period->month_name ?? \App\Models\PeriodType::MONTH_TITLE[$period->month] ?? $period->month }} {{ $period->year }}
                                </span>
                            </div>
                            <div class="border-start border-light border-opacity-25 ps-4">
                                <span class="fs-12 text-light opacity-75 d-block">قدرت قراردادی / دیماند:</span>
                                <span class="fs-15 font-monospace fw-bold text-white">
                                    {{ number_format($consumption->contract_power ?? 0) }} /
                                    <span class="text-warning">{{ number_format($consumption->use_power ?? 0) }} kW</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5 col-md-12 text-lg-end">
                        <div class="d-flex align-items-center justify-content-lg-end gap-2 flex-wrap">
                            @if(isset($consumption))
                                <a href="{{ route('consumptions.edit', $consumption->id) }}" class="btn btn-sm btn-outline-light px-3 shadow-sm">
                                    <i class="ri-edit-line align-middle me-1"></i> ویرایش مصرف
                                </a>
                            @endif

                            <a href="{{ route('reports.bill.pdf', ['customer_id' => $customer->id, 'period_id' => $period->id]) }}"
                               target="_blank"
                               class="btn btn-sm btn-warning text-dark fw-bold px-3 shadow-sm">
                                <i class="ri-file-pdf-2-line align-middle me-1"></i> دریافت نسخه PDF
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ۲. کارت‌های شاخص کلیدی مالی و انرژی (KPI Highlights) --}}
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-sm-6">
                    <div class="kpi-card p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted fs-13 fw-medium">مبلغ کل قابل پرداخت</span>
                            <div class="avatar avatar-sm bg-custom-green rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                <i class="ri-bank-card-line fs-18"></i>
                            </div>
                        </div>
                        <h4 class="fw-bold font-monospace text-custom-green mb-1 fs-20">
                            {{ number_format($bill->totalPrice()) }} <span class="fs-12 fw-normal text-muted">ریال</span>
                        </h4>
                        <div class="fs-12 text-muted">
                            صورتحساب دوره: <span class="fw-bold">{{ number_format($bill->currentPeriodTotal()) }}</span>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="kpi-card p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted fs-13 fw-medium">کل انرژی مصرفی</span>
                            <div class="avatar avatar-sm bg-custom-brown rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                <i class="ri-flashlight-line fs-18"></i>
                            </div>
                        </div>
                        @php
                            $totalKwh = ($consumption->all_mid_use ?? 0) + ($consumption->all_pik_use ?? 0) + ($consumption->all_low_use ?? 0) + ($consumption->all_friday_use ?? 0);
                        @endphp
                        <h4 class="fw-bold font-monospace text-dark mb-1 fs-20">
                            {{ number_format($totalKwh) }} <span class="fs-12 fw-normal text-muted">kWh</span>
                        </h4>
                        <div class="fs-12">
                            @if(isset($change))
                                تغییر نسبت به دوره قبل:
                                <span class="fw-bold font-monospace {{ $change >= 0 ? 'text-danger' : 'text-success' }}" dir="ltr">
                                    {{ $change > 0 ? '+' : '' }}{{ $change }}%
                                </span>
                            @else
                                <span class="text-muted">بدون سابقه قبلی</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="kpi-card p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted fs-13 fw-medium">بهای تمام‌شده هر کیلووات</span>
                            <div class="avatar avatar-sm bg-info text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                <i class="ri-scales-3-line fs-18"></i>
                            </div>
                        </div>
                        <h4 class="fw-bold font-monospace text-dark mb-1 fs-20">
                            {{ isset($costPerKw) && method_exists($costPerKw, 'calculate') ? number_format($costPerKw->calculate(), 1) : number_format($totalKwh > 0 ? ($bill->currentPeriodTotal() / $totalKwh) : 0, 1) }}
                            <span class="fs-12 fw-normal text-muted">ریال/kWh</span>
                        </h4>
                        <div class="fs-12 text-muted">
                            ضریب بدی مصرف (PF): <span class="fw-bold font-monospace">{{ $bill->details['power_factor'] ?? '-' }}</span>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="kpi-card p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted fs-13 fw-medium">سود حاصل از خریدها</span>
                            <div class="avatar avatar-sm bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                                <i class="ri-line-chart-line fs-18"></i>
                            </div>
                        </div>
                        @php
                            $totalProfit = isset($profit) && method_exists($profit, 'totalProfit') ? $profit->totalProfit() : 0;
                        @endphp
                        <h4 class="fw-bold font-monospace text-success mb-1 fs-20">
                            {{ number_format($totalProfit) }} <span class="fs-12 fw-normal text-muted">ریال</span>
                        </h4>
                        <div class="fs-12 text-muted">
                            صرفه‌جویی با بورس و دوجانبه
                        </div>
                    </div>
                </div>
            </div>

            {{-- ۳. جدول مقادیر کنتور و مصارف چهارگانه دوره --}}
            @include('report.bill.consum', ['bill' => $bill, 'change' => $change, 'rows' => $rows])

            {{-- ۴. تحلیل خریدهای بورس و قراردادهای دوجانبه --}}
            <div class="row g-3 mb-4">
                <div class="col-xl-12 col-12">
                    @include('report.bill.bilateralTable', ['bill' => $bill, 'rows' => $rows])
                </div>
                <div class="col-xl-12 col-12">
                    @include('report.bill.renewableTable', ['bill' => $bill, 'rows' => $rows])
                </div>
            </div>

            {{-- ۵. مابه‌التفاوت اجرای مقررات و تأمین انرژی (نیابت) --}}
            <div class="row g-3 mb-4">
                <div class="col-xl-6 col-12">
                    @include('report.bill.differenceTable', ['bill' => $bill, 'rows' => $rows])
                </div>
                <div class="col-xl-6 col-12">
                    @include('report.bill.niabatTable', ['bill' => $bill, 'rows' => $rows])
                </div>
            </div>

            {{-- ۶. جدول و کارت‌های هزینه‌های جانبی شبکه و توان راکتیو --}}
            <div class="row g-3 mb-4">
                <div class="col-lg-4 col-md-6 col-12">
                    @include('report.bill.totalCostCard', ['bill' => $bill])
                </div>
                <div class="col-lg-4 col-md-6 col-12">
                    @include('report.bill.transitCard', ['bill' => $bill])
                </div>
                <div class="col-lg-4 col-md-12 col-12">
                    @include('report.bill.reactiveCard', ['bill' => $bill])
                </div>
            </div>

            {{-- ۷. تحلیل سودآوری سبد خرید و بهای تمام‌شده واحد انرژی --}}
            <div class="row g-3 mb-4">
                <div class="col-xl-12 col-12">
                    @include('report.bill.benefitPurchase', ['bill' => $bill])
                </div>
                <div class="col-xl-12 col-12">
                    @include('report.bill.costPerKw', ['bill' => $bill])
                </div>
            </div>

        @endif
    </div>
@endsection

@if(isset($bill))
    @push('scripts')
        {{-- رسم نمودار سهم بازه‌های مصرف یا وضعیت خریدها --}}
        @include('charts.piechartConsum')
    @endpush
@endif
