@extends('layouts.master')

@php
    $selectedCustomerId = request('customer_id', $customer->id ?? null);
    $selectedPeriodId   = request('period_id', $period->id ?? null);

    // واکشی رکورد مصرف مرتبط جهت دکمه ویرایش مصرف
    $consumptionRecord = null;
    if (isset($bill) && $bill) {
        $consumptionRecord = $bill->consumption
            ?? ($consumption ?? \App\Models\Consumption::where('customer_id', $selectedCustomerId)
                ->where('period_id', $selectedPeriodId)
                ->first());
    }

    // تابع کمکی برای تبدیل مطمئن تمام ارقام به فارسی با تفکیک سه‌رقمی
    $toFa = function ($number, $decimals = 0) {
        if (!is_numeric($number)) return $number;
        $formatted = number_format((float)$number, $decimals, '.', ',');
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, $formatted);
    };
@endphp

@section('title', 'تحلیل و صدور صورتحساب انرژی')

@section('content')

    <div class="container-fluid py-4" dir="rtl">

        {{-- ۱. نوار فیلتر و ابزارها --}}
        <div class="card custom-card border-0 shadow-sm mb-4" style="border-right: 4px solid #143d2b !important;">
            <div class="card-body p-3">
                <form method="GET" action="{{ url()->current() }}" class="row g-2 align-items-end">
                    <div class="col-xl-4 col-md-4 col-12">
                        <label class="form-label fs-13 fw-semibold text-muted mb-1">انتخاب مشترک:</label>
                        <select name="customer_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- انتخاب کنید --</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ (string)$selectedCustomerId === (string)$c->id ? 'selected' : '' }}>
                                    {{ $c->name }} (شناسه: {{ $toFa($c->bill_identifier ?? $c->code ?? $c->id) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-3 col-md-4 col-12">
                        <label class="form-label fs-13 fw-semibold text-muted mb-1">دوره صورتحساب:</label>
                        <select name="period_id" class="form-select form-select-sm searchable-select" onchange="this.form.submit()">
                            <option value="">-- انتخاب کنید --</option>
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" {{ (string)$selectedPeriodId === (string)$p->id ? 'selected' : '' }}>
                                    {{ $p->name ?? $p->title ?? (($p->month_name ?? $toFa($p->month)) . ' ' . $toFa($p->year)) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-5 col-md-4 col-12">
                        @if(isset($bill) && $bill)
                            <div class="d-flex flex-wrap justify-content-md-end justify-content-start align-items-center gap-2">
                                {{-- دکمه ویرایش مصرف --}}
                                @if($consumptionRecord)
                                    @can('consumptions.create')
                                        @if(!$consumptionRecord->is_locked)
                                            <a href="{{ route('consumptions.edit', $consumptionRecord->id) }}"
                                               class="btn btn-sm text-white d-inline-flex align-items-center gap-1 shadow-sm"
                                               style="background-color: #143d2b;">
                                                <i class="ri-edit-box-line fs-15"></i>
                                                <span>ویرایش مصرف</span>
                                            </a>
                                        @else
                                            <button type="button"
                                                    class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1"
                                                    title="این رکورد قفل شده و غیرقابل ویرایش است"
                                                    disabled>
                                                <i class="ri-lock-2-line fs-15"></i>
                                                <span>مصرف قفل‌شده</span>
                                            </button>
                                        @endif
                                    @endcan
                                @endif

                                {{-- دکمه PDF رسمی --}}
                                <a href="{{ route('reports.bill.pdf', ['customer_id' => $customer->id ?? $selectedCustomerId, 'period_id' => $period->id ?? $selectedPeriodId]) }}"
                                   target="_blank"
                                   class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                                    <i class="ri-file-pdf-2-line fs-15"></i>
                                    <span>دریافت نسخه PDF رسمی</span>
                                </a>

                                {{-- دکمه خروجی اکسل --}}
                                <a href="{{ route('reports.bill.excel', ['customer_id' => $customer->id ?? $selectedCustomerId, 'period_id' => $period->id ?? $selectedPeriodId]) }}"
                                   class="btn btn-success btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                                    <i class="ri-file-excel-2-line fs-15"></i>
                                    <span>خروجی اکسل (XLSX)</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        @if(isset($error) && $error)
            <div class="alert alert-danger border-0 shadow-sm mb-4">
                <i class="ri-error-warning-line me-2 align-middle"></i> {{ $error }}
            </div>
        @endif

        @if(isset($bill) && $bill)
            @php
                // هماهنگ با جدول آنالیز: فقط هزینه جاری و سبد خرید، بدون بدهی/تعدیلات.
                $grandTotalCost       = array_sum($costPerKw->getAllCosts());
                $totalProfitVal       = $profit->totalProfit();
                $profitPercent        = $profit->totalBenefitPercent();
                $effectiveRate        = $costPerKw->cost();
                $hasRenewable         = ($bill->purchases && $bill->purchases->renewable()->total() > 0);

                // داده‌های سناریوی مالی (با بورس در برابر بدون بورس)
                $baseBillWithoutPurchases = $profit->billWithoutAnyPurchase();
                $costWithoutPurchases = $baseBillWithoutPurchases->currentPeriodTotal()
                    + ($bill->isUnifiedBill() ? 0 : $costPerKw->getTransitCostWithTax());

                $resolvedAudit = $audit ?? null;

                // شمارش وضعیت‌های تحلیل هوشمند برای نمایش نشانگر روی تب هفتم
                $insightsList  = collect($analysis['insights'] ?? []);
                $warningCount  = $insightsList->where('type', 'warning')->count();
                $totalInsights = $insightsList->count();
            @endphp

            {{-- ۲. کارت‌های خلاصه مدیریتی (KPIs با ارقام درشت و فارسی) --}}
            <div class="row g-3 mb-4">
                {{-- هزینه سبد انرژی --}}
                <div class="col-xl-4 col-md-6 col-12">
                    <div class="card custom-card border-0 shadow-sm h-100 border-start border-4 border-primary">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fs-13 fw-semibold d-block mb-1">کل هزینه جاری سبد انرژی (قبض + همه خریدها + ترانزیت)</span>
                                <h3 class="fw-bolder text-dark mb-0 fs-28">
                                    {{ $toFa($grandTotalCost) }} <span class="fs-13 fw-normal text-muted">ریال</span>
                                </h3>
                            </div>
                            <div class="avatar avatar-md bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                                <i class="ri-wallet-3-line fs-24"></i>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- سود معاملات بورس و دوجانبه --}}
                <div class="col-xl-4 col-md-6 col-12">
                    <div class="card custom-card border-0 shadow-sm h-100 border-start border-4 {{ $totalProfitVal >= 0 ? 'border-success' : 'border-danger' }}">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fs-13 fw-semibold d-block mb-1">سود خالص معاملات بورس و دوجانبه</span>
                                <h3 class="fw-bolder {{ $totalProfitVal >= 0 ? 'text-success' : 'text-danger' }} mb-0 fs-28 d-flex align-items-center">
                                    <span>{{ $totalProfitVal > 0 ? '+' : '' }}{{ $toFa($totalProfitVal) }}</span>
                                    <span class="badge {{ $totalProfitVal >= 0 ? 'bg-success' : 'bg-danger' }} fs-13 fw-bold ms-2 px-2 py-1">
                                        {{ $profitPercent > 0 ? '+' : '' }}{{ $toFa($profitPercent) }}٪
                                    </span>
                                </h3>
                            </div>
                            <div class="avatar avatar-md {{ $totalProfitVal >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                                <i class="ri-funds-line fs-24"></i>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- بهای تمام‌شده موثر --}}
                <div class="col-xl-4 col-md-12 col-12">
                    <div class="card custom-card border-0 shadow-sm h-100 border-start border-4 border-warning">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fs-13 fw-semibold d-block mb-1">بهای تمام‌شده موثر هر کیلووات‌ساعت</span>
                                <h3 class="fw-bolder text-dark mb-0 fs-28">
                                    {{ $toFa($effectiveRate, 1) }} <span class="fs-13 fw-normal text-muted">ریال / kWh</span>
                                </h3>
                            </div>
                            <div class="avatar avatar-md bg-warning-subtle text-warning rounded-circle d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                                <i class="ri-scales-3-line fs-24"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ۳. تب‌های ناوبری هفت‌گانه --}}
            <div class="card custom-card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom p-2">
                    <ul class="nav nav-pills nav-fill gap-1 flex-wrap" id="billTab" role="tablist">
                        {{-- تب ۱: مصارف --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active py-2 px-2 fs-13 fw-bold text-nowrap" id="tab-consumption-btn" data-bs-toggle="tab" data-bs-target="#tab-consumption" type="button" role="tab">
                                <i class="ri-flashlight-line me-1 align-middle"></i> ۱. مصارف انرژی
                            </button>
                        </li>

                        {{-- تب ۲: پایش دیماند و ضریب بار --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 px-2 fs-13 fw-bold text-nowrap" id="tab-loadfactor-btn" data-bs-toggle="tab" data-bs-target="#tab-loadfactor" type="button" role="tab">
                                <i class="ri-dashboard-line me-1 align-middle"></i> ۲. دیماند و ضریب بار
                            </button>
                        </li>

                        {{-- تب ۳: ریز هزینه‌ها --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 px-2 fs-13 fw-bold text-nowrap" id="tab-bill-costs-btn" data-bs-toggle="tab" data-bs-target="#tab-bill-costs" type="button" role="tab">
                                <i class="ri-file-list-3-line me-1 align-middle"></i> ۳. ریز هزینه‌ها
                            </button>
                        </li>

                        {{-- تب ۴: معاملات بورس --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 px-2 fs-13 fw-bold text-nowrap" id="tab-market-purchases-btn" data-bs-toggle="tab" data-bs-target="#tab-market-purchases" type="button" role="tab">
                                <i class="ri-exchange-line me-1 align-middle"></i> ۴. بورس و دوجانبه
                                <span class="badge bg-success-subtle text-success fs-10 ms-1">+ تجدیدپذیر</span>
                            </button>
                        </li>

                        {{-- تب ۵: آنالیز بهای تمام‌شده --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 px-2 fs-13 fw-bold text-nowrap" id="tab-cost-analysis-btn" data-bs-toggle="tab" data-bs-target="#tab-cost-analysis" type="button" role="tab">
                                <i class="ri-pie-chart-2-line me-1 align-middle"></i> ۵. بهای تمام‌شده
                            </button>
                        </li>

                        {{-- تب ۶: ممیزی و صحت‌سنجی رسمی --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 px-2 fs-13 fw-bold text-nowrap" id="tab-verification-btn" data-bs-toggle="tab" data-bs-target="#tab-verification" type="button" role="tab">
                                <i class="ri-shield-check-line me-1 align-middle text-primary"></i> ۶. صحت‌سنجی و ممیزی
                                @if(isset($resolvedAudit) && $resolvedAudit->hasOfficialBill)
                                    <span class="badge {{ $resolvedAudit->isAudited ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} fs-10 ms-1">
                                        {{ $resolvedAudit->isAudited ? 'منطبق' : 'مغایرت' }}
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-muted fs-10 ms-1">بدون سند</span>
                                @endif
                            </button>
                        </li>

                        {{-- تب ۷: تحلیل مدیریتی و توصیه‌های هوشمند --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 px-2 fs-13 fw-bold text-nowrap" id="tab-smart-analysis-btn" data-bs-toggle="tab" data-bs-target="#tab-smart-analysis" type="button" role="tab">
                                <i class="ri-sparkling-2-line me-1 align-middle text-warning"></i> ۷. تحلیل و توصیه‌های هوشمند
                                @if($warningCount > 0)
                                    <span class="badge bg-danger-subtle text-danger fs-10 ms-1">{{ $toFa($warningCount) }} هشدار</span>
                                @elseif($totalInsights > 0)
                                    <span class="badge bg-success-subtle text-success fs-10 ms-1">{{ $toFa($totalInsights) }} نکته</span>
                                @endif
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 px-2 fs-13 fw-bold text-nowrap" id="tab-period-rates-btn" data-bs-toggle="tab" data-bs-target="#tab-period-rates" type="button" role="tab" aria-controls="tab-period-rates" aria-selected="false">
                                <i class="ri-price-tag-3-line me-1 align-middle"></i> ۸. نرخ‌های دوره
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- ۴. محتوای تب‌ها --}}
            <div class="tab-content" id="billTabContent">
                <div class="tab-pane fade" id="tab-period-rates" role="tabpanel" aria-labelledby="tab-period-rates-btn">
                    @include('report.bill.tabPeriodRates')
                </div>

                {{-- تب ۱: مصارف --}}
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

                {{-- تب ۳: ریز هزینه‌ها --}}
                <div class="tab-pane fade" id="tab-bill-costs" role="tabpanel">
                    @include('report.bill.tabBillCosts', ['bill' => $bill])
                </div>

                {{-- تب ۴: معاملات بورس و دوجانبه --}}
                <div class="tab-pane fade" id="tab-market-purchases" role="tabpanel">
                    <div class="mb-4">
                        @include('report.bill.bilateralTable', ['bill' => $bill, 'rows' => $rows])
                    </div>

                    @if($hasRenewable)
                        <div class="mb-4">
                            @include('report.bill.renewableTable', ['bill' => $bill, 'rows' => $rows])
                        </div>
                    @endif

                    <div class="mb-4">
                        @include('report.bill.benefitPurchase', ['profit' => $profit])
                    </div>
                </div>

                {{-- تب ۵: آنالیز بهای تمام‌شده --}}
                <div class="tab-pane fade" id="tab-cost-analysis" role="tabpanel">
                    @include('report.bill.costPerKw', ['costPerKw' => $costPerKw, 'profit' => $profit])
                </div>

                {{-- تب ۶: ممیزی و صحت‌سنجی رسمی --}}
                <div class="tab-pane fade" id="tab-verification" role="tabpanel">
                    @include('report.bill.tabVerification', [
                        'audit' => $resolvedAudit
                    ])
                </div>

                {{-- تب ۷: تحلیل مدیریتی و توصیه‌های بهینه‌سازی هوشمند --}}
                <div class="tab-pane fade" id="tab-smart-analysis" role="tabpanel">
                    @if(!empty($analysis['insights']) || !empty($analysis['executive_summary']))
                        @php
                            $positiveCount = $insightsList->where('type', 'positive')->count();
                            $actionCount   = $insightsList->where('type', 'action')->count();
                        @endphp

                        <div class="card custom-card shadow-sm border-0 mb-4">
                            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <h6 class="card-title mb-0 fw-bold fs-15" style="color: #4e342e;">
                                        <i class="ri-sparkling-2-line align-middle me-1 text-warning"></i>
                                        تحلیل مدیریتی و توصیه‌های بهینه‌سازی هوشمند صورتحساب
                                    </h6>
                                    <span class="text-muted fs-12">ارزیابی خودکار شاخص‌های مصرف، سبد خرید، جرایم فنی و انطباق ممیزی دوره</span>
                                </div>

                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    @if($positiveCount > 0)
                                        <span class="badge bg-success-subtle text-success fs-11 px-2 py-1">
                                            {{ $toFa($positiveCount) }} نقطه قوت
                                        </span>
                                    @endif
                                    @if($warningCount > 0)
                                        <span class="badge bg-danger-subtle text-danger fs-11 px-2 py-1">
                                            {{ $toFa($warningCount) }} هشدار مالی/فنی
                                        </span>
                                    @endif
                                    @if($actionCount > 0)
                                        <span class="badge bg-warning-subtle text-warning fs-11 px-2 py-1">
                                            {{ $toFa($actionCount) }} اقدام پیشنهادی
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="card-body p-3">
                                {{-- پاراگراف جمع‌بندی اجرایی --}}
                                @if(!empty($analysis['executive_summary']))
                                    <div class="p-3 rounded-3 mb-4 fs-13 text-dark text-start"
                                         style="background: #f8fafc; border: 1px solid #e2e8f0; border-right: 4px solid #143d2b; line-height: 1.9; text-align: justify;">
                                        <strong class="d-block mb-1 fs-14" style="color: #143d2b;">
                                            <i class="ri-file-text-line align-middle me-1"></i> جمع‌بندی اجرایی صورتحساب:
                                        </strong>
                                        {{ $analysis['executive_summary'] }}
                                    </div>
                                @endif

                                {{-- کارت‌های تحلیلی و توصیه‌های اصلاحی --}}
                                @if(!empty($analysis['insights']))
                                    <div class="row g-3">
                                        @foreach($analysis['insights'] as $item)
                                            @php
                                                $cardStyle = match($item['type'] ?? 'action') {
                                                    'positive' => ['bg' => '#f0fdf4', 'border' => '#bbf7d0', 'iconBg' => '#dcfce7', 'iconColor' => 'text-success'],
                                                    'warning'  => ['bg' => '#fef2f2', 'border' => '#fecaca', 'iconBg' => '#fee2e2', 'iconColor' => 'text-danger'],
                                                    default    => ['bg' => '#fffbeb', 'border' => '#fde68a', 'iconBg' => '#fef3c7', 'iconColor' => 'text-warning'],
                                                };
                                                $colClass = ($loop->last && $loop->odd) ? 'col-12' : 'col-xl-6 col-12';
                                            @endphp
                                            <div class="{{ $colClass }}">
                                                <div class="p-3 rounded-3 h-100 text-start"
                                                     style="background: {{ $cardStyle['bg'] }}; border: 1px solid {{ $cardStyle['border'] }};">
                                                    <div class="d-flex align-items-start gap-3">
                                                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0 {{ $cardStyle['iconColor'] }}"
                                                              style="width: 38px; height: 38px; background: {{ $cardStyle['iconBg'] }};">
                                                            <i class="{{ $item['icon'] }} fs-18"></i>
                                                        </span>
                                                        <div class="flex-grow-1">
                                                            <strong class="d-block fs-13 text-dark mb-1">{{ $item['title'] }}</strong>
                                                            <p class="mb-0 fs-12 text-muted" style="line-height: 1.8; text-align: justify;">{{ $item['text'] }}</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="card custom-card border-0 shadow-sm">
                            <div class="card-body text-center py-5">
                                <i class="ri-sparkling-2-line fs-36 text-muted d-block mb-2"></i>
                                <h6 class="fw-bold text-dark">اطلاعات تحلیلی برای این دوره موجود نیست</h6>
                                <p class="text-muted fs-13 mb-0">پس از تکمیل داده‌های مصرف و محاسبه صورتحساب، تحلیل مدیریتی در این بخش نمایش داده می‌شود.</p>
                            </div>
                        </div>
                    @endif
                </div>

            </div>
        @endif
    </div>

    {{-- ۵. اسکریپت‌های چارت و مدیریت تب‌ها --}}
    @if(isset($bill) && $bill)
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                if (typeof ApexCharts === 'undefined') return;

                const scenarioEl = document.querySelector("#chart-scenario-compare");
                if (scenarioEl) {
                    const scenarioOptions = {
                        series: [{
                            name: 'مبلغ پرداختی (ریال)',
                            data: [{{ (float) $grandTotalCost }}, {{ (float) $costWithoutPurchases }}]
                        }],
                        chart: {
                            type: 'bar',
                            height: 270,
                            fontFamily: 'inherit',
                            toolbar: { show: false }
                        },
                        plotOptions: {
                            bar: {
                                distributed: true,
                                borderRadius: 6,
                                columnWidth: '42%',
                                dataLabels: { position: 'top' }
                            }
                        },
                        colors: ['#1a4d2e', '#c5221f'],
                        xaxis: {
                            categories: ['سناریوی فعلی (با خریدهای ثبت‌شده)', 'سناریوی بدون خرید (۱۰۰٪ تعرفه شبکه)'],
                            labels: {
                                style: {
                                    fontSize: '13px',
                                    fontWeight: 700
                                }
                            }
                        },
                        yaxis: {
                            labels: {
                                formatter: function (val) {
                                    return Math.round(val / 1000000).toLocaleString('fa-IR') + ' م.ر';
                                },
                                style: {
                                    fontSize: '12px',
                                    fontWeight: 600
                                }
                            }
                        },
                        dataLabels: {
                            enabled: true,
                            formatter: function (val) {
                                return Math.round(val).toLocaleString('fa-IR') + ' ریال';
                            },
                            offsetY: -22,
                            style: {
                                fontSize: '13px',
                                fontWeight: 700,
                                colors: ["#2d3748"]
                            }
                        },
                        legend: { show: false },
                        tooltip: {
                            y: {
                                formatter: function (val) {
                                    return Math.round(val).toLocaleString('fa-IR') + ' ریال';
                                }
                            }
                        }
                    };
                    const scenarioChart = new ApexCharts(scenarioEl, scenarioOptions);
                    scenarioChart.render();
                }
            });
        </script>

        @if(view()->exists('charts.piechartConsum'))
            @include('charts.piechartConsum', ['bill' => $bill, 'rows' => $rows])
        @endif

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
                        window.dispatchEvent(new Event('resize'));
                    });
                });
            });
        </script>
    @endif
@endsection
