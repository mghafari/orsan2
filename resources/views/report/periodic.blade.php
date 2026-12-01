@extends('layouts.master')

@section('title', 'گزارش تحلیلی و روند دوره‌ای انرژی')

@section('content')
    @php
        if (!function_exists('to_fa')) {
            function to_fa($number, $decimals = 0) {
                if ($number === null || $number === '') return '۰';
                if (!is_numeric($number)) {
                    return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string) $number);
                }
                $formatted = number_format((float) $number, $decimals, '.', ',');
                return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], $formatted);
            }
        }

        $hasData  = isset($report) && $report->hasData();
        $summary  = $hasData ? $report->summary : [];
        $extremes = $hasData ? $report->extremes : [];
        $charts   = $hasData ? $report->charts : [];
    @endphp

    <style>
        :root {
            --orsan-green: #143d2b;
            --orsan-green-soft: #e8f5e9;
            --orsan-brown: #4e342e;
            --orsan-brown-soft: #efebe9;
            --orsan-gold: #c5a059;
        }
        .text-orsan-green { color: var(--orsan-green) !important; }
        .text-orsan-brown { color: var(--orsan-brown) !important; }
        .bg-orsan-green { background-color: var(--orsan-green) !important; color: #fff !important; }
        .bg-orsan-brown { background-color: var(--orsan-brown) !important; color: #fff !important; }
        .bg-orsan-green-soft { background-color: var(--orsan-green-soft) !important; }
        .bg-orsan-brown-soft { background-color: var(--orsan-brown-soft) !important; }

        .kpi-card-orsan {
            border: 1px solid #e2e8f0;
            border-top: 3.5px solid var(--orsan-green);
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .kpi-card-orsan:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(20, 61, 43, 0.09) !important;
        }
        .kpi-card-orsan.accent-brown  { border-top-color: var(--orsan-brown); }
        .kpi-card-orsan.accent-gold   { border-top-color: var(--orsan-gold); }
        .kpi-card-orsan.accent-danger { border-top-color: #dc2626; }
        .kpi-card-orsan.accent-teal   { border-top-color: #0f766e; }

        .orsan-6tabs {
            background: #ffffff;
            border-radius: 8px;
            padding: 6px 8px 0 8px;
            border: 1px solid #e2e8f0;
            flex-wrap: nowrap;
            overflow-x: auto;
        }
        .orsan-6tabs .nav-link {
            color: #475569;
            font-weight: 700;
            font-size: 13px;
            border: none;
            border-bottom: 3px solid transparent;
            padding: 10px 15px;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .orsan-6tabs .nav-link:hover {
            color: var(--orsan-green);
        }
        .orsan-6tabs .nav-link.active {
            color: var(--orsan-green);
            background: var(--orsan-green-soft);
            border-radius: 6px 6px 0 0;
            border-bottom-color: var(--orsan-green);
        }

        .table-orsan thead th {
            background-color: var(--orsan-green);
            color: #ffffff;
            font-weight: 700;
            font-size: 12px;
            white-space: nowrap;
            vertical-align: middle;
        }
        .table-orsan.brown-head thead th {
            background-color: var(--orsan-brown);
        }
        .num-ltr {
            direction: ltr;
            unicode-bidi: isolate;
            display: inline-block;
            font-variant-numeric: tabular-nums;
        }
    </style>

    <div class="container-fluid py-3" dir="rtl">

        {{-- نوار فیلتر و انتخاب بازه گزارش‌گیری --}}
        <div class="card custom-card shadow-sm border-0 mb-3">
            <div class="card-header bg-transparent border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="card-title mb-0 fw-bold text-orsan-green">
                        <i class="ri-line-chart-line align-middle me-1"></i>
                        گزارش تحلیلی روند دوره‌ای مصرف، بهای تمام‌شده و سبد خرید انرژی
                    </h5>
                    <span class="text-muted fs-12">تحلیل چنددوره‌ای شاخص‌های مدیریتی، مصرف، سبد قراردادها، بهای واحد، ضریب بار و جرایم فنی</span>
                </div>

                @if(isset($customer))
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="btn-group btn-group-sm" role="group">
                            @foreach([3 => '۳ دوره اخیر', 6 => '۶ دوره اخیر', 12 => '۱۲ دوره اخیر'] as $n => $presetLabel)
                                <a href="{{ url()->current() }}?customer_id={{ $customer->id }}&last_n={{ $n }}"
                                   class="btn {{ ($limitLast == $n && !$fromPeriodId && !$toPeriodId) ? 'bg-orsan-green' : 'btn-outline-secondary' }}">
                                    {{ $presetLabel }}
                                </a>
                            @endforeach
                        </div>

                        @if($hasData)
                            <a href="{{ route('reports.periodic.pdf', [
                                'customer_id'    => $customer->id,
                                'from_period_id' => $fromPeriodId,
                                'to_period_id'   => $toPeriodId,
                                'last_n'         => $limitLast,
                            ]) }}"
                               target="_blank"
                               class="btn btn-sm bg-orsan-brown fw-bold shadow-sm px-3">
                                <i class="ri-printer-line align-middle me-1"></i> نسخه قابل چاپ / PDF
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            <div class="card-body py-3">
                <form method="GET" action="{{ url()->current() }}" class="row g-3 align-items-end">
                    <div class="col-xl-4 col-md-6">
                        <label class="form-label fw-bold fs-13 text-dark">انتخاب مشترک صنعتی:</label>
                        <select name="customer_id" class="form-select" required>
                            @foreach($customers as $cust)
                                <option value="{{ $cust->id }}" {{ (isset($customer) && $customer->id == $cust->id) ? 'selected' : '' }}>
                                    {{ $cust->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-3 col-md-3 col-6">
                        <label class="form-label fw-semibold fs-13 text-muted">از دوره:</label>
                        <select name="from_period_id" class="form-select">
                            <option value="">ابتدای بازه (پیش‌فرض)</option>
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" {{ ($fromPeriodId ?? null) == $p->id ? 'selected' : '' }}>
                                    {{ $p->name ?? ($p->month_name . ' ' . $p->year) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-3 col-md-3 col-6">
                        <label class="form-label fw-semibold fs-13 text-muted">تا دوره:</label>
                        <select name="to_period_id" class="form-select">
                            <option value="">انتهای بازه (پیش‌فرض)</option>
                            @foreach($periods as $p)
                                <option value="{{ $p->id }}" {{ ($toPeriodId ?? null) == $p->id ? 'selected' : '' }}>
                                    {{ $p->name ?? ($p->month_name . ' ' . $p->year) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-2 col-12 d-grid">
                        <button type="submit" class="btn bg-orsan-green fw-bold">
                            <i class="ri-search-eye-line align-middle me-1"></i> تحلیل بازه
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- هشدار دوره‌های فاقد تعرفه --}}
        @if(isset($report) && $report->hasSkippedPeriods())
            <div class="alert alert-warning border-0 shadow-sm d-flex align-items-start gap-2 mb-3" role="alert">
                <i class="ri-error-warning-line fs-20 text-warning mt-1"></i>
                <div class="fs-13">
                    <strong class="d-block mb-1 text-dark">توجه: برخی از دوره‌ها به دلیل عدم تعریف نرخ تعرفه از محاسبات کنار گذاشته شدند:</strong>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($report->skippedPeriods as $skipped)
                            <span class="badge bg-warning-subtle text-dark border border-warning px-2 py-1">
                                {{ $skipped['period_label'] }} ({{ $skipped['reason'] }})
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        @if(!$hasData)
            <div class="card custom-card border-0 shadow-sm">
                <div class="card-body text-center py-5">
                    <i class="ri-folder-warning-line fs-40 text-muted d-block mb-2"></i>
                    <h6 class="fw-bold text-dark">دوره قابل محاسبه‌ای برای نمایش یافت نشد</h6>
                    <p class="text-muted fs-13 mb-0">
                        {{ (isset($report) && $report->hasSkippedPeriods())
                            ? 'برای دوره‌های ثبت‌شده این مشترک هنوز نرخ تعرفه تعریف نشده است. لطفاً ابتدا نرخ‌های دوره را ثبت کنید.'
                            : 'لطفاً مشترک یا بازه دوره‌های دیگری را انتخاب کرده و دکمه «تحلیل بازه» را بزنید.' }}
                    </p>
                </div>
            </div>
        @else

            {{-- نوار خلاصه بازه انتخاب‌شده --}}
            <div class="alert bg-orsan-brown-soft border-0 d-flex flex-wrap justify-content-between align-items-center py-2 px-3 mb-3 rounded-3">
                <div class="fs-13 text-orsan-brown fw-bold">
                    <i class="ri-building-2-line align-middle me-1"></i>
                    مشترک: <span class="text-dark">{{ $customer->name }}</span>
                    <span class="mx-2 text-muted">|</span>
                    بازه گزارش: <span class="text-dark">{{ $report->fromPeriod?->name ?? ($report->fromPeriod?->month_name . ' ' . $report->fromPeriod?->year) }}</span>
                    تا <span class="text-dark">{{ $report->toPeriod?->name ?? ($report->toPeriod?->month_name . ' ' . $report->toPeriod?->year) }}</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-orsan-green px-3 py-2 fs-12">
                        تعداد دوره‌های محاسبه‌شده: {{ to_fa($summary['periods_count'] ?? 0) }} دوره
                    </span>
                    <span class="badge bg-white text-dark border px-3 py-2 fs-12">
                        اسناد ممیزی‌شده: {{ to_fa($summary['audited_count'] ?? 0) }} از {{ to_fa($summary['periods_count'] ?? 0) }}
                    </span>
                </div>
            </div>

            {{-- منوی ۶ تب اصلی گزارش دوره‌ای --}}
            <ul class="nav nav-tabs orsan-6tabs shadow-sm mb-3" id="periodicSixTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="tab-btn-summary" data-bs-toggle="tab" data-bs-target="#pane-summary" type="button" role="tab">
                        <i class="ri-dashboard-line align-middle me-1"></i> خلاصه مدیریتی
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-btn-consumption" data-bs-toggle="tab" data-bs-target="#pane-consumption" type="button" role="tab">
                        <i class="ri-flashlight-line align-middle me-1"></i> روند مصرف
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-btn-purchases" data-bs-toggle="tab" data-bs-target="#pane-purchases" type="button" role="tab">
                        <i class="ri-exchange-funds-line align-middle me-1"></i> خرید و سود
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-btn-unitcost" data-bs-toggle="tab" data-bs-target="#pane-unitcost" type="button" role="tab">
                        <i class="ri-scales-3-line align-middle me-1"></i> بهای تمام‌شده
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-btn-loadfactor" data-bs-toggle="tab" data-bs-target="#pane-loadfactor" type="button" role="tab">
                        <i class="ri-speed-up-line align-middle me-1"></i> ضریب بار
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-btn-penalties" data-bs-toggle="tab" data-bs-target="#pane-penalties" type="button" role="tab">
                        <i class="ri-alarm-warning-line align-middle me-1"></i> جرایم
                        @if(($summary['total_penalties'] ?? 0) > 0)
                            <span class="badge bg-danger rounded-pill ms-1 fs-10">!</span>
                        @endif
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="periodicSixTabsContent">

                {{-- =====================================================================
                     تب ۱: خلاصه مدیریتی (شامل تحلیل مدیریتی در ابتدا + کارت‌های KPI + جدول خلاصه)
                ===================================================================== --}}
                <div class="tab-pane fade show active" id="pane-summary" role="tabpanel" aria-labelledby="tab-btn-summary">

                    {{-- بخش تحلیل مدیریتی خودکار در ابتدای گزارش --}}
                    @if(!empty($report->analysis['insights']) || !empty($report->analysis['executive_summary']))
                        <div class="card custom-card shadow-sm border-0 mb-3">
                            <div class="card-header bg-transparent border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <h6 class="card-title mb-0 fw-bold text-orsan-brown fs-14">
                                    <i class="ri-sparkling-2-line align-middle me-1 text-warning"></i>
                                    تحلیل مدیریتی و توصیه‌های بهینه‌سازی هوشمند
                                </h6>
                                <span class="badge bg-orsan-brown-soft text-orsan-brown fs-11 px-3 py-1">تولید خودکار بر پایه داده‌های بازه</span>
                            </div>
                            <div class="card-body p-3">
                                {{-- پاراگراف جمع‌بندی هیئت‌مدیره --}}
                                @if(!empty($report->analysis['executive_summary']))
                                    <div class="p-3 rounded-3 mb-3 fs-13 text-dark text-start" style="background: #f8fafc; border: 1px solid #e2e8f0; border-right: 4px solid var(--orsan-green); line-height: 1.85; text-align: justify;">
                                        <strong class="text-orsan-green d-block mb-1">
                                            <i class="ri-file-text-line align-middle me-1"></i> جمع‌بندی اجرایی گزارش:
                                        </strong>
                                        {{ $report->analysis['executive_summary'] }}
                                    </div>
                                @endif

                                {{-- کارت‌های تحلیلی و توصیه‌های عملیاتی --}}
                                @if(!empty($report->analysis['insights']))
                                    <div class="row g-3">
                                        @foreach($report->analysis['insights'] as $item)
                                            @php
                                                $badgeStyle = match($item['type'] ?? 'action') {
                                                    'positive' => ['bg' => '#f0fdf4', 'border' => '#bbf7d0', 'iconBg' => '#dcfce7', 'iconColor' => 'text-success'],
                                                    'warning'  => ['bg' => '#fef2f2', 'border' => '#fecaca', 'iconBg' => '#fee2e2', 'iconColor' => 'text-danger'],
                                                    default    => ['bg' => '#fffbeb', 'border' => '#fde68a', 'iconBg' => '#fef3c7', 'iconColor' => 'text-warning'],
                                                };
                                                $colClass = ($loop->last && $loop->odd) ? 'col-12' : 'col-xl-6 col-12';
                                            @endphp
                                            <div class="{{ $colClass }}">
                                                <div class="p-3 rounded-3 h-100 text-start" style="background: {{ $badgeStyle['bg'] }}; border: 1px solid {{ $badgeStyle['border'] }};">
                                                    <div class="d-flex align-items-start gap-3">
                                                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0 {{ $badgeStyle['iconColor'] }}"
                                                              style="width: 36px; height: 36px; background: {{ $badgeStyle['iconBg'] }};">
                                                            <i class="{{ $item['icon'] }} fs-18"></i>
                                                        </span>
                                                        <div class="flex-grow-1">
                                                            <strong class="d-block fs-13 text-dark mb-1">{{ $item['title'] }}</strong>
                                                            <p class="mb-0 fs-12 text-muted" style="line-height: 1.75; text-align: justify;">{{ $item['text'] }}</p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- ۸ کارت کلیدی مدیریتی (با قابلیت کلیک برای پرش به تب تخصصی) --}}
                    <div class="row g-3 mb-3">
                        <div class="col-xl-3 col-md-6">
                            <div class="card custom-card kpi-card-orsan shadow-sm h-100 mb-0" onclick="switchPeriodicTab('tab-btn-consumption')">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <span class="text-muted fw-semibold fs-12 d-block mb-1">مصرف کل انرژی اکتیو</span>
                                            <h5 class="fw-bolder text-dark mb-1 num-ltr">{{ to_fa($summary['total_active_kwh'] ?? 0) }} <small class="fs-11 fw-normal text-muted">kWh</small></h5>
                                        </div>
                                        <span class="avatar avatar-sm bg-orsan-green-soft text-orsan-green rounded-circle"><i class="ri-flashlight-line fs-18"></i></span>
                                    </div>
                                    <div class="border-top pt-2 mt-2 d-flex justify-content-between fs-11 text-muted">
                                        <span>میانگین دوره: <strong>{{ to_fa($summary['avg_monthly_kwh'] ?? 0) }}</strong></span>
                                        <span class="text-orsan-green">مشاهده روند &larr;</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <div class="card custom-card kpi-card-orsan accent-brown shadow-sm h-100 mb-0" onclick="switchPeriodicTab('tab-btn-unitcost')">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <span class="text-muted fw-semibold fs-12 d-block mb-1">هزینه کل سبد تأمین برق</span>
                                            <h5 class="fw-bolder text-orsan-brown mb-1 num-ltr">{{ to_fa($summary['total_basket_cost'] ?? 0) }} <small class="fs-11 fw-normal text-muted">ریال</small></h5>
                                        </div>
                                        <span class="avatar avatar-sm bg-orsan-brown-soft text-orsan-brown rounded-circle"><i class="ri-money-dollar-circle-line fs-18"></i></span>
                                    </div>
                                    <div class="border-top pt-2 mt-2 d-flex justify-content-between fs-11 text-muted">
                                        <span>بدون خرید: <strong>{{ to_fa($summary['total_without_buy_cost'] ?? 0) }}</strong></span>
                                        <span class="text-orsan-brown">جزئیات سبد &larr;</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <div class="card custom-card kpi-card-orsan accent-gold shadow-sm h-100 mb-0" onclick="switchPeriodicTab('tab-btn-unitcost')">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <span class="text-muted fw-semibold fs-12 d-block mb-1">بهای متوسط (میانگین وزنی)</span>
                                            <h5 class="fw-bolder text-dark mb-1 num-ltr">{{ to_fa($summary['weighted_unit_cost'] ?? 0, 1) }} <small class="fs-11 fw-normal text-muted">ریال/kWh</small></h5>
                                        </div>
                                        <span class="avatar avatar-sm bg-warning-subtle text-warning rounded-circle"><i class="ri-scales-3-line fs-18"></i></span>
                                    </div>
                                    <div class="border-top pt-2 mt-2 d-flex justify-content-between fs-11 text-muted">
                                        <span>بازه نرخ: <strong>{{ to_fa($extremes['lowest_unit_cost']['unit_cost_per_kwh'] ?? 0, 1) }}</strong> تا <strong>{{ to_fa($extremes['highest_unit_cost']['unit_cost_per_kwh'] ?? 0, 1) }}</strong></span>
                                        <span class="text-warning">روند نرخ &larr;</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <div class="card custom-card kpi-card-orsan shadow-sm h-100 mb-0" onclick="switchPeriodicTab('tab-btn-purchases')">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <span class="text-muted fw-semibold fs-12 d-block mb-1">سود خالص خرید انرژی</span>
                                            <h5 class="fw-bolder {{ ($summary['total_purchase_profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }} mb-1 num-ltr">
                                                {{ ($summary['total_purchase_profit'] ?? 0) > 0 ? '+' : '' }}{{ to_fa($summary['total_purchase_profit'] ?? 0) }} <small class="fs-11 fw-normal text-muted">ریال</small>
                                            </h5>
                                        </div>
                                        <span class="avatar avatar-sm bg-success-subtle text-success rounded-circle"><i class="ri-funds-line fs-18"></i></span>
                                    </div>
                                    <div class="border-top pt-2 mt-2 d-flex justify-content-between fs-11 text-muted">
                                        <span>سهم خرید: <strong>٪{{ to_fa($summary['avg_purchase_share'] ?? 0, 1) }}</strong></span>
                                        <span class="text-success">آنالیز قراردادها &larr;</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            @php $gridSavePct = (float) ($summary['weighted_grid_saving_pct'] ?? 0); @endphp
                            <div class="card custom-card kpi-card-orsan accent-teal shadow-sm h-100 mb-0" onclick="switchPeriodicTab('tab-btn-purchases')">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <span class="text-muted fw-semibold fs-12 d-block mb-1">صرفه‌جویی در انرژی پایه شبکه</span>
                                            <h5 class="fw-bolder {{ $gridSavePct >= 0 ? 'text-success' : 'text-danger' }} mb-1 num-ltr">
                                                {{ $gridSavePct > 0 ? '+' : '' }}{{ to_fa($gridSavePct, 1) }}٪
                                            </h5>
                                        </div>
                                        <span class="avatar avatar-sm bg-info-subtle text-info rounded-circle"><i class="ri-percent-line fs-18"></i></span>
                                    </div>
                                    <div class="border-top pt-2 mt-2 d-flex justify-content-between fs-11 text-muted">
                                        <span>نسبت سود به سبد: <strong class="text-orsan-green">٪{{ to_fa($summary['overall_basket_profit_pct'] ?? 0, 1) }}</strong></span>
                                        <span class="text-info">مقایسه شبکه &larr;</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <div class="card custom-card kpi-card-orsan accent-brown shadow-sm h-100 mb-0" onclick="switchPeriodicTab('tab-btn-loadfactor')">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <span class="text-muted fw-semibold fs-12 d-block mb-1">ضریب بار متوسط و پیک دیماند</span>
                                            <h5 class="fw-bolder text-dark mb-1">
                                                ٪{{ to_fa($summary['avg_load_factor'] ?? 0, 1) }}
                                                <small class="fs-11 fw-normal text-muted">(پیک: {{ to_fa($summary['max_demand_peak'] ?? 0) }} kW)</small>
                                            </h5>
                                        </div>
                                        <span class="avatar avatar-sm bg-info-subtle text-info rounded-circle"><i class="ri-dashboard-3-line fs-18"></i></span>
                                    </div>
                                    <div class="border-top pt-2 mt-2 d-flex justify-content-between fs-11 text-muted">
                                        <span>توان متوسط: <strong>{{ to_fa($summary['avg_power_kw'] ?? 0, 1) }} kW</strong></span>
                                        <span class="text-orsan-brown">پروفیل بار &larr;</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <div class="card custom-card kpi-card-orsan {{ ($summary['total_penalties'] ?? 0) > 0 ? 'accent-danger' : '' }} shadow-sm h-100 mb-0" onclick="switchPeriodicTab('tab-btn-penalties')">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <span class="text-muted fw-semibold fs-12 d-block mb-1">مجموع جرایم فنی بازه</span>
                                            <h5 class="fw-bolder {{ ($summary['total_penalties'] ?? 0) > 0 ? 'text-danger' : 'text-success' }} mb-1 num-ltr">
                                                {{ to_fa($summary['total_penalties'] ?? 0) }} <small class="fs-11 fw-normal text-muted">ریال</small>
                                            </h5>
                                        </div>
                                        <span class="avatar avatar-sm {{ ($summary['total_penalties'] ?? 0) > 0 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' }} rounded-circle"><i class="ri-alert-line fs-18"></i></span>
                                    </div>
                                    <div class="border-top pt-2 mt-2 d-flex justify-content-between fs-11 text-muted">
                                        <span>Cos &Phi; متوسط: <strong>{{ to_fa($summary['avg_cos_phi'] ?? 0, 2) }}</strong></span>
                                        <span class="text-danger">ریشه‌یابی جرایم &larr;</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <div class="card custom-card kpi-card-orsan shadow-sm h-100 mb-0">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <span class="text-muted fw-semibold fs-12 d-block mb-1">تعداد دوره‌های محاسبه‌شده</span>
                                            <h5 class="fw-bolder text-orsan-green mb-1">
                                                {{ to_fa($summary['periods_count'] ?? 0) }} <small class="fs-11 fw-normal text-muted">دوره ({{ to_fa($summary['total_hours'] ?? 0) }} ساعت)</small>
                                            </h5>
                                        </div>
                                        <span class="avatar avatar-sm bg-orsan-green-soft text-orsan-green rounded-circle"><i class="ri-calendar-check-line fs-18"></i></span>
                                    </div>
                                    <div class="border-top pt-2 mt-2 d-flex justify-content-between fs-11 text-muted">
                                        <span>تأیید ممیزی رسمی:</span>
                                        <strong class="text-dark">{{ to_fa($summary['audited_count'] ?? 0) }} از {{ to_fa($summary['periods_count'] ?? 0) }} دوره</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- جدول خلاصه عملکرد در یک نگاه --}}
                    <div class="card custom-card shadow-sm border-0">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h6 class="card-title mb-0 fw-bold text-orsan-green fs-14">خلاصه عملکرد دوره به دوره در یک نگاه</h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered align-middle text-center mb-0 table-orsan fs-12">
                                    <thead>
                                    <tr>
                                        <th class="py-3">دوره</th>
                                        <th class="py-3">مصرف کل (kWh)</th>
                                        <th class="py-3">هزینه کل سبد (ریال)</th>
                                        <th class="py-3">بهای واحد (ریال/kWh)</th>
                                        <th class="py-3">سود خالص خرید (ریال)</th>
                                        <th class="py-3">ضریب بار (٪)</th>
                                        <th class="py-3">مجموع جرایم (ریال)</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($report->rows as $row)
                                        <tr>
                                            <td class="fw-bold text-orsan-green text-nowrap">{{ $row['period_label'] }}</td>
                                            <td><span class="num-ltr">{{ to_fa($row['total_active_kwh']) }}</span></td>
                                            <td class="fw-bold"><span class="num-ltr">{{ to_fa($row['total_basket_cost']) }}</span></td>
                                            <td class="fw-bold text-orsan-brown"><span class="num-ltr">{{ to_fa($row['unit_cost_per_kwh'], 1) }}</span></td>
                                            <td class="fw-bold {{ $row['purchase_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                                <span class="num-ltr">{{ $row['purchase_profit'] > 0 ? '+' : '' }}{{ to_fa($row['purchase_profit']) }}</span>
                                            </td>
                                            <td>٪{{ to_fa($row['load_factor'], 1) }}</td>
                                            <td class="{{ $row['total_penalties'] > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                                                <span class="num-ltr">{{ to_fa($row['total_penalties']) }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                    <tfoot class="bg-orsan-green-soft fw-bolder">
                                    <tr>
                                        <td>جمع / میانگین بازه</td>
                                        <td><span class="num-ltr">{{ to_fa($summary['total_active_kwh'] ?? 0) }}</span></td>
                                        <td><span class="num-ltr">{{ to_fa($summary['total_basket_cost'] ?? 0) }}</span></td>
                                        <td><span class="num-ltr">{{ to_fa($summary['weighted_unit_cost'] ?? 0, 1) }}</span></td>
                                        <td class="{{ ($summary['total_purchase_profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                                            <span class="num-ltr">{{ ($summary['total_purchase_profit'] ?? 0) > 0 ? '+' : '' }}{{ to_fa($summary['total_purchase_profit'] ?? 0) }}</span>
                                        </td>
                                        <td>٪{{ to_fa($summary['avg_load_factor'] ?? 0, 1) }}</td>
                                        <td class="text-danger"><span class="num-ltr">{{ to_fa($summary['total_penalties'] ?? 0) }}</span></td>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- =====================================================================
                     تب ۲: روند مصرف
                ===================================================================== --}}
                <div class="tab-pane fade" id="pane-consumption" role="tabpanel" aria-labelledby="tab-btn-consumption">
                    <div class="card custom-card shadow-sm border-0 mb-3">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h6 class="card-title mb-0 fw-bold text-orsan-green fs-14">نمودار روند مصرف انرژی اکتیو به تفکیک میان‌باری، اوج‌بار، کم‌باری و اوج جمعه (kWh)</h6>
                        </div>
                        <div class="card-body">
                            <div id="chart-tab-consumption" style="min-height: 310px;"></div>
                        </div>
                    </div>

                    <div class="card custom-card shadow-sm border-0">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h6 class="card-title mb-0 fw-bold text-orsan-green fs-14">جدول تفکیک مصرف دوره‌ها بر حسب بازه‌های زمانی</h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered align-middle text-center mb-0 table-orsan fs-12">
                                    <thead>
                                    <tr>
                                        <th class="py-3">دوره</th>
                                        <th class="py-3">میان‌باری (kWh)</th>
                                        <th class="py-3">سهم میان‌باری</th>
                                        <th class="py-3">اوج‌بار (kWh)</th>
                                        <th class="py-3">سهم اوج‌بار</th>
                                        <th class="py-3">کم‌باری (kWh)</th>
                                        <th class="py-3">سهم کم‌باری</th>
                                        <th class="py-3">اوج جمعه (kWh)</th>
                                        <th class="py-3">سهم جمعه</th>
                                        <th class="py-3">جمع مصرف اکتیو (kWh)</th>
                                        <th class="py-3">تغییر نسبت به قبل</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($report->rows as $row)
                                        <tr>
                                            <td class="fw-bold text-orsan-green text-nowrap">{{ $row['period_label'] }}</td>
                                            <td><span class="num-ltr">{{ to_fa($row['mid_kwh']) }}</span></td>
                                            <td class="text-muted">٪{{ to_fa($row['mid_share'], 1) }}</td>
                                            <td><span class="num-ltr">{{ to_fa($row['peak_kwh']) }}</span></td>
                                            <td class="text-danger">٪{{ to_fa($row['peak_share'], 1) }}</td>
                                            <td><span class="num-ltr">{{ to_fa($row['low_kwh']) }}</span></td>
                                            <td class="text-success">٪{{ to_fa($row['low_share'], 1) }}</td>
                                            <td><span class="num-ltr">{{ to_fa($row['friday_kwh']) }}</span></td>
                                            <td class="text-muted">٪{{ to_fa($row['friday_share'], 1) }}</td>
                                            <td class="fw-bold bg-light"><span class="num-ltr">{{ to_fa($row['total_active_kwh']) }}</span></td>
                                            <td>
                                                <span class="badge {{ $row['change_percent'] > 0 ? 'bg-warning-subtle text-warning' : 'bg-info-subtle text-info' }} num-ltr">
                                                    {{ $row['change_percent'] > 0 ? '+' : '' }}{{ to_fa($row['change_percent'], 1) }}٪
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                    <tfoot class="bg-orsan-green-soft fw-bolder">
                                    @php
                                        $totAll  = max(1, $summary['total_active_kwh'] ?? 1);
                                        $sumMid  = $report->rows->sum('mid_kwh');
                                        $sumPeak = $report->rows->sum('peak_kwh');
                                        $sumLow  = $report->rows->sum('low_kwh');
                                        $sumFri  = $report->rows->sum('friday_kwh');
                                    @endphp
                                    <tr>
                                        <td>مجموع / سهم کل بازه</td>
                                        <td><span class="num-ltr">{{ to_fa($sumMid) }}</span></td>
                                        <td>٪{{ to_fa(($sumMid / $totAll) * 100, 1) }}</td>
                                        <td><span class="num-ltr">{{ to_fa($sumPeak) }}</span></td>
                                        <td>٪{{ to_fa(($sumPeak / $totAll) * 100, 1) }}</td>
                                        <td><span class="num-ltr">{{ to_fa($sumLow) }}</span></td>
                                        <td>٪{{ to_fa(($sumLow / $totAll) * 100, 1) }}</td>
                                        <td><span class="num-ltr">{{ to_fa($sumFri) }}</span></td>
                                        <td>٪{{ to_fa(($sumFri / $totAll) * 100, 1) }}</td>
                                        <td><span class="num-ltr">{{ to_fa($summary['total_active_kwh'] ?? 0) }}</span></td>
                                        <td>—</td>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- =====================================================================
                     تب ۳: خرید و سود
                ===================================================================== --}}
                <div class="tab-pane fade" id="pane-purchases" role="tabpanel" aria-labelledby="tab-btn-purchases">
                    <div class="row g-3 mb-3">
                        <div class="col-xl-6 col-12">
                            <div class="card custom-card shadow-sm border-0 h-100">
                                <div class="card-header bg-transparent border-bottom py-3">
                                    <h6 class="card-title mb-0 fw-bold text-orsan-green fs-14">مقایسه برآورد هزینه بدون خرید، هزینه واقعی سبد و سود خالص (ریال)</h6>
                                </div>
                                <div class="card-body">
                                    <div id="chart-tab-purchases-cost" style="min-height: 285px;"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-6 col-12">
                            <div class="card custom-card shadow-sm border-0 h-100">
                                <div class="card-header bg-transparent border-bottom py-3">
                                    <h6 class="card-title mb-0 fw-bold text-orsan-brown fs-14">روند صرفه‌جویی انرژی پایه شبکه و نسبت سود به کل سبد (٪)</h6>
                                </div>
                                <div class="card-body">
                                    <div id="chart-tab-purchases-ratios" style="min-height: 285px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- جدول ۱: عملکرد خرید و سود دوره به دوره --}}
                    <div class="card custom-card shadow-sm border-0 mb-3">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h6 class="card-title mb-0 fw-bold text-orsan-green fs-14">عملکرد خریدهای بورس و دوجانبه، برآورد هزینه بدون خرید و سود خالص هر دوره</h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered align-middle text-center mb-0 table-orsan fs-12">
                                    <thead>
                                    <tr>
                                        <th class="py-3">دوره</th>
                                        <th class="py-3">حجم خرید (kWh)</th>
                                        <th class="py-3">پوشش مصرف (٪)</th>
                                        <th class="py-3">بهای خرید قراردادها (ریال)</th>
                                        <th class="py-3">بستانکاری بازخرید (ریال)</th>
                                        <th class="py-3">برآورد هزینه بدون خرید (ریال)</th>
                                        <th class="py-3">هزینه واقعی سبد (ریال)</th>
                                        <th class="py-3">سود / زیان خالص (ریال)</th>
                                        <th class="py-3">صرفه‌جویی پایه شبکه (٪)</th>
                                        <th class="py-3">نسبت سود به سبد (٪)</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($report->rows as $row)
                                        <tr>
                                            <td class="fw-bold text-orsan-green text-nowrap">{{ $row['period_label'] }}</td>
                                            <td><span class="num-ltr">{{ to_fa($row['purchased_kwh']) }}</span></td>
                                            <td>٪{{ to_fa($row['purchase_share'], 1) }}</td>
                                            <td><span class="num-ltr">{{ to_fa($row['purchase_cost']) }}</span></td>
                                            <td class="text-info"><span class="num-ltr">{{ to_fa($row['unused_deduction']) }}</span></td>
                                            <td><span class="num-ltr">{{ to_fa($row['without_purchase_cost']) }}</span></td>
                                            <td class="fw-bold"><span class="num-ltr">{{ to_fa($row['total_basket_cost']) }}</span></td>
                                            <td class="fw-bold {{ $row['purchase_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                                <span class="num-ltr">{{ $row['purchase_profit'] > 0 ? '+' : '' }}{{ to_fa($row['purchase_profit']) }}</span>
                                            </td>
                                            <td class="fw-bold {{ $row['grid_base_saving_percent'] >= 0 ? 'text-info' : 'text-danger' }}">
                                                <span class="num-ltr">{{ $row['grid_base_saving_percent'] > 0 ? '+' : '' }}{{ to_fa($row['grid_base_saving_percent'], 1) }}٪</span>
                                            </td>
                                            <td class="fw-bold {{ $row['basket_profit_percent'] >= 0 ? 'text-success' : 'text-danger' }}">
                                                <span class="num-ltr">{{ $row['basket_profit_percent'] > 0 ? '+' : '' }}{{ to_fa($row['basket_profit_percent'], 1) }}٪</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                    <tfoot class="bg-orsan-green-soft fw-bolder">
                                    <tr>
                                        <td>جمع / میانگین بازه</td>
                                        <td><span class="num-ltr">{{ to_fa($summary['total_purchased_kwh'] ?? 0) }}</span></td>
                                        <td>٪{{ to_fa($summary['avg_purchase_share'] ?? 0, 1) }}</td>
                                        <td><span class="num-ltr">{{ to_fa($summary['total_purchase_cost'] ?? 0) }}</span></td>
                                        <td><span class="num-ltr">{{ to_fa($report->rows->sum('unused_deduction')) }}</span></td>
                                        <td><span class="num-ltr">{{ to_fa($summary['total_without_buy_cost'] ?? 0) }}</span></td>
                                        <td><span class="num-ltr">{{ to_fa($summary['total_basket_cost'] ?? 0) }}</span></td>
                                        <td class="{{ ($summary['total_purchase_profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                                            <span class="num-ltr">{{ ($summary['total_purchase_profit'] ?? 0) > 0 ? '+' : '' }}{{ to_fa($summary['total_purchase_profit'] ?? 0) }}</span>
                                        </td>
                                        <td class="text-info">٪{{ to_fa($summary['weighted_grid_saving_pct'] ?? 0, 1) }}</td>
                                        <td class="text-success">٪{{ to_fa($summary['overall_basket_profit_pct'] ?? 0, 1) }}</td>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- جدول ۲: تجمیع مقدار و سود خرید به تفکیک نوع قرارداد در کل بازه --}}
                    @if(!empty($summary['contract_totals']))
                        <div class="card custom-card shadow-sm border-0">
                            <div class="card-header bg-transparent border-bottom py-3">
                                <h6 class="card-title mb-0 fw-bold text-orsan-brown fs-14">تجمیع مقدار، هزینه و سودآوری خریدها به تفکیک نوع قرارداد در کل بازه</h6>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover table-bordered align-middle text-center mb-0 table-orsan brown-head fs-12">
                                        <thead>
                                        <tr>
                                            <th class="py-3">نوع قرارداد خرید</th>
                                            <th class="py-3">مجموع انرژی خریداری‌شده (kWh)</th>
                                            <th class="py-3">سهم از کل خریدها (٪)</th>
                                            <th class="py-3">مجموع بهای پرداختی خرید (ریال)</th>
                                            <th class="py-3">مجموع بهای معادل شبکه (ریال)</th>
                                            <th class="py-3">سود / زیان خالص قرارداد (ریال)</th>
                                            <th class="py-3">کاهش هزینه نسبت به شبکه (٪)</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @php $allBought = max(1, $summary['total_purchased_kwh'] ?? 1); @endphp
                                        @foreach($summary['contract_totals'] as $ct)
                                            <tr>
                                                <td class="fw-bold text-orsan-brown">{{ $ct['title'] }}</td>
                                                <td><span class="num-ltr">{{ to_fa($ct['kwh']) }}</span></td>
                                                <td>٪{{ to_fa(($ct['kwh'] / $allBought) * 100, 1) }}</td>
                                                <td><span class="num-ltr">{{ to_fa($ct['purchase_cost']) }}</span></td>
                                                <td><span class="num-ltr">{{ to_fa($ct['grid_equiv_cost']) }}</span></td>
                                                <td class="fw-bold {{ $ct['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                                    <span class="num-ltr">{{ $ct['profit'] > 0 ? '+' : '' }}{{ to_fa($ct['profit']) }}</span>
                                                </td>
                                                <td>
                                                    <span class="badge {{ $ct['saving_percent'] >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                                        {{ $ct['saving_percent'] > 0 ? '+' : '' }}{{ to_fa($ct['saving_percent'], 1) }}٪
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- =====================================================================
                     تب ۴: بهای تمام‌شده
                ===================================================================== --}}
                <div class="tab-pane fade" id="pane-unitcost" role="tabpanel" aria-labelledby="tab-btn-unitcost">
                    <div class="card custom-card shadow-sm border-0 mb-3">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h6 class="card-title mb-0 fw-bold text-orsan-brown fs-14">روند بهای تمام‌شده هر کیلووات‌ساعت (ریال/kWh) و ترکیب هزینه‌های تشکیل‌دهنده سبد</h6>
                        </div>
                        <div class="card-body">
                            <div id="chart-tab-unitcost" style="min-height: 315px;"></div>
                        </div>
                    </div>

                    @php $costHeaders = array_keys($summary['cost_header_totals'] ?? []); @endphp
                    <div class="card custom-card shadow-sm border-0">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h6 class="card-title mb-0 fw-bold text-orsan-green fs-14">جدول جزئیات هزینه‌های تشکیل‌دهنده سبد انرژی و بهای واحد هر دوره (ریال)</h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered align-middle text-center mb-0 table-orsan fs-12">
                                    <thead>
                                    <tr>
                                        <th class="py-3">دوره</th>
                                        @foreach($costHeaders as $hLabel)
                                            <th class="py-3">{{ $hLabel }}</th>
                                        @endforeach
                                        <th class="py-3">ارزش کل سبد (ریال)</th>
                                        <th class="py-3">مصرف کل (kWh)</th>
                                        <th class="py-3">بهای تمام‌شده (ریال/kWh)</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($report->rows as $row)
                                        <tr>
                                            <td class="fw-bold text-orsan-green text-nowrap">{{ $row['period_label'] }}</td>
                                            @foreach($costHeaders as $hLabel)
                                                @php $comp = $row['cost_components'][$hLabel] ?? ['price' => 0, 'percent' => 0]; @endphp
                                                <td>
                                                    <span class="num-ltr d-block">{{ to_fa($comp['price']) }}</span>
                                                    <small class="text-muted fs-10">٪{{ to_fa($comp['percent'], 1) }}</small>
                                                </td>
                                            @endforeach
                                            <td class="fw-bold bg-light"><span class="num-ltr">{{ to_fa($row['total_basket_cost']) }}</span></td>
                                            <td><span class="num-ltr">{{ to_fa($row['total_active_kwh']) }}</span></td>
                                            <td class="fw-bolder text-orsan-brown"><span class="num-ltr">{{ to_fa($row['unit_cost_per_kwh'], 1) }}</span></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                    <tfoot class="bg-orsan-green-soft fw-bolder">
                                    <tr>
                                        <td>جمع / میانگین بازه</td>
                                        @foreach($costHeaders as $hLabel)
                                            <td><span class="num-ltr">{{ to_fa($summary['cost_header_totals'][$hLabel] ?? 0) }}</span></td>
                                        @endforeach
                                        <td><span class="num-ltr">{{ to_fa($summary['total_basket_cost'] ?? 0) }}</span></td>
                                        <td><span class="num-ltr">{{ to_fa($summary['total_active_kwh'] ?? 0) }}</span></td>
                                        <td class="text-orsan-brown"><span class="num-ltr">{{ to_fa($summary['weighted_unit_cost'] ?? 0, 1) }}</span></td>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- =====================================================================
                     تب ۵: ضریب بار
                ===================================================================== --}}
                <div class="tab-pane fade" id="pane-loadfactor" role="tabpanel" aria-labelledby="tab-btn-loadfactor">
                    <div class="card custom-card shadow-sm border-0 mb-3">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h6 class="card-title mb-0 fw-bold text-orsan-green fs-14">پایش دیماند ماکزیمم، توان متوسط دوره، سقف قدرت قراردادی (kW) و درصد ضریب بار</h6>
                        </div>
                        <div class="card-body">
                            <div id="chart-tab-loadfactor" style="min-height: 300px;"></div>
                        </div>
                    </div>

                    <div class="card custom-card shadow-sm border-0">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h6 class="card-title mb-0 fw-bold text-orsan-brown fs-14">جدول شاخص‌های ضریب بار، ساعات دوره و ظرفیت دیماند</h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered align-middle text-center mb-0 table-orsan brown-head fs-12">
                                    <thead>
                                    <tr>
                                        <th class="py-3">دوره</th>
                                        <th class="py-3">روزهای دوره</th>
                                        <th class="py-3">ساعات دوره (h)</th>
                                        <th class="py-3">قدرت قراردادی (kW)</th>
                                        <th class="py-3">حداکثر دیماند (kW)</th>
                                        <th class="py-3">ظرفیت رزرو / مازاد (kW)</th>
                                        <th class="py-3">توان متوسط (kW)</th>
                                        <th class="py-3">ضریب بار (Load Factor)</th>
                                        <th class="py-3">وضعیت بهره‌وری بار</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($report->rows as $row)
                                        <tr>
                                            <td class="fw-bold text-orsan-brown text-nowrap">{{ $row['period_label'] }}</td>
                                            <td>{{ to_fa($row['days_count']) }} روز</td>
                                            <td><span class="num-ltr">{{ to_fa($row['period_hours']) }}</span></td>
                                            <td><span class="num-ltr">{{ to_fa($row['contract_power']) }}</span></td>
                                            <td class="fw-bold {{ $row['excess_demand'] > 0 ? 'text-danger' : 'text-dark' }}">
                                                <span class="num-ltr">{{ to_fa($row['max_demand']) }}</span>
                                            </td>
                                            <td>
                                                @if($row['excess_demand'] > 0)
                                                    <span class="badge bg-danger-subtle text-danger num-ltr">+{{ to_fa($row['excess_demand']) }} مازاد</span>
                                                @else
                                                    <span class="badge bg-success-subtle text-success num-ltr">{{ to_fa($row['reserve_power']) }} رزرو</span>
                                                @endif
                                            </td>
                                            <td><span class="num-ltr">{{ to_fa($row['avg_power_kw'], 1) }}</span></td>
                                            <td class="fw-bolder text-orsan-green">٪{{ to_fa($row['load_factor'], 1) }}</td>
                                            <td><span class="badge bg-light text-dark border">{{ $row['lf_status_label'] }}</span></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                    <tfoot class="bg-orsan-brown-soft fw-bolder">
                                    <tr>
                                        <td>جمع / میانگین بازه</td>
                                        <td>{{ to_fa($report->rows->sum('days_count')) }} روز</td>
                                        <td><span class="num-ltr">{{ to_fa($summary['total_hours'] ?? 0) }}</span></td>
                                        <td>—</td>
                                        <td>پیک: <span class="num-ltr">{{ to_fa($summary['max_demand_peak'] ?? 0) }}</span></td>
                                        <td>—</td>
                                        <td><span class="num-ltr">{{ to_fa($summary['avg_power_kw'] ?? 0, 1) }}</span></td>
                                        <td class="text-orsan-green">٪{{ to_fa($summary['avg_load_factor'] ?? 0, 1) }}</td>
                                        <td>—</td>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- =====================================================================
                     تب ۶: جرایم
                ===================================================================== --}}
                <div class="tab-pane fade" id="pane-penalties" role="tabpanel" aria-labelledby="tab-btn-penalties">
                    <div class="card custom-card shadow-sm border-0 mb-3">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h6 class="card-title mb-0 fw-bold text-danger fs-14">روند مبلغ جرایم راکتیو و تجاوز از قدرت (ریال) در مقایسه با ضریب توان (Cos &Phi;)</h6>
                        </div>
                        <div class="card-body">
                            <div id="chart-tab-penalties" style="min-height: 300px;"></div>
                        </div>
                    </div>

                    <div class="card custom-card shadow-sm border-0">
                        <div class="card-header bg-transparent border-bottom py-3">
                            <h6 class="card-title mb-0 fw-bold text-orsan-brown fs-14">جدول جرایم فنی (راکتیو و دیماند) همراه با شاخص‌های فنی علت‌یاب</h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered align-middle text-center mb-0 table-orsan brown-head fs-12">
                                    <thead>
                                    <tr>
                                        <th class="py-3">دوره</th>
                                        <th class="py-3">مصرف راکتیو (kVARh)</th>
                                        <th class="py-3">ضریب توان (Cos &Phi;)</th>
                                        <th class="py-3">ضریب زیان راکتیو</th>
                                        <th class="py-3">مبلغ جریمه راکتیو (ریال)</th>
                                        <th class="py-3">قدرت قراردادی (kW)</th>
                                        <th class="py-3">دیماند ماکزیمم (kW)</th>
                                        <th class="py-3">مازاد دیماند (kW)</th>
                                        <th class="py-3">جریمه تجاوز از قدرت (ریال)</th>
                                        <th class="py-3">مجموع جرایم دوره (ریال)</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($report->rows as $row)
                                        <tr>
                                            <td class="fw-bold text-orsan-brown text-nowrap">{{ $row['period_label'] }}</td>
                                            <td><span class="num-ltr">{{ to_fa($row['reactive_kvarh']) }}</span></td>
                                            <td>
                                                <span class="badge {{ $row['cos_phi'] >= 0.9 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                                    {{ to_fa($row['cos_phi'], 3) }}
                                                </span>
                                            </td>
                                            <td><span class="num-ltr">{{ to_fa($row['loss_factor'], 4) }}</span></td>
                                            <td class="{{ $row['reactive_price'] > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                                                <span class="num-ltr">{{ to_fa($row['reactive_price']) }}</span>
                                            </td>
                                            <td><span class="num-ltr">{{ to_fa($row['contract_power']) }}</span></td>
                                            <td><span class="num-ltr">{{ to_fa($row['max_demand']) }}</span></td>
                                            <td class="{{ $row['excess_demand'] > 0 ? 'text-danger fw-bold' : 'text-success' }}">
                                                <span class="num-ltr">{{ to_fa($row['excess_demand']) }}</span>
                                            </td>
                                            <td class="{{ $row['abuse_price'] > 0 ? 'text-danger fw-bold' : 'text-muted' }}">
                                                <span class="num-ltr">{{ to_fa($row['abuse_price']) }}</span>
                                            </td>
                                            <td class="fw-bolder bg-light {{ $row['total_penalties'] > 0 ? 'text-danger' : 'text-success' }}">
                                                <span class="num-ltr">{{ to_fa($row['total_penalties']) }}</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                    <tfoot class="bg-orsan-brown-soft fw-bolder">
                                    <tr>
                                        <td>جمع / میانگین بازه</td>
                                        <td><span class="num-ltr">{{ to_fa($summary['total_reactive_kvarh'] ?? 0) }}</span></td>
                                        <td>{{ to_fa($summary['avg_cos_phi'] ?? 0, 3) }}</td>
                                        <td>—</td>
                                        <td class="text-danger"><span class="num-ltr">{{ to_fa($summary['total_reactive_pen'] ?? 0) }}</span></td>
                                        <td>—</td>
                                        <td>پیک: <span class="num-ltr">{{ to_fa($summary['max_demand_peak'] ?? 0) }}</span></td>
                                        <td><span class="num-ltr">{{ to_fa($report->rows->sum('excess_demand')) }}</span></td>
                                        <td class="text-danger"><span class="num-ltr">{{ to_fa($summary['total_abuse_pen'] ?? 0) }}</span></td>
                                        <td class="text-danger"><span class="num-ltr">{{ to_fa($summary['total_penalties'] ?? 0) }}</span></td>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        @endif
    </div>

    <script>
        function switchPeriodicTab(tabButtonId) {
            const btn = document.getElementById(tabButtonId);
            if (btn && typeof bootstrap !== 'undefined') {
                bootstrap.Tab.getOrCreateInstance(btn).show();
                btn.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }
    </script>

    @if($hasData)
        <script>
            document.addEventListener("DOMContentLoaded", function () {
                if (typeof ApexCharts === 'undefined') return;

                const categories = @json($charts['categories'] ?? []);
                const toFaNum = (val) => Number(val || 0).toLocaleString('fa-IR');
                const renderedPanes = {};

                const chartBuilders = {
                    // نمودار تب ۲: روند مصرف
                    '#pane-consumption': function () {
                        new ApexCharts(document.querySelector("#chart-tab-consumption"), {
                            series: @json($charts['consumption_by_band'] ?? []),
                            chart: { type: 'bar', height: 310, stacked: true, fontFamily: 'Vazirmatn, Tahoma, sans-serif', toolbar: { show: false } },
                            colors: ['#143d2b', '#b91c1c', '#2e7d32', '#6d4c41'],
                            plotOptions: { bar: { borderRadius: 4, columnWidth: '42%' } },
                            dataLabels: { enabled: false },
                            xaxis: { categories: categories },
                            yaxis: { labels: { formatter: (v) => toFaNum(Math.round(v)) } },
                            tooltip: { y: { formatter: (v) => toFaNum(Math.round(v)) + ' kWh' } },
                            legend: { position: 'top' }
                        }).render();
                    },

                    // نمودارهای تب ۳: خرید و سود
                    '#pane-purchases': function () {
                        new ApexCharts(document.querySelector("#chart-tab-purchases-cost"), {
                            series: [
                                { name: 'برآورد هزینه بدون خرید (ریال)', type: 'line', data: @json($charts['without_purchase_series'] ?? []) },
                                { name: 'هزینه واقعی سبد (ریال)', type: 'line', data: @json($charts['basket_cost_series'] ?? []) },
                                { name: 'سود خالص خرید (ریال)', type: 'column', data: @json($charts['purchase_profit_series'] ?? []) }
                            ],
                            chart: { height: 285, type: 'line', fontFamily: 'Vazirmatn, Tahoma, sans-serif', toolbar: { show: false } },
                            colors: ['#94a3b8', '#4e342e', '#15803d'],
                            stroke: { width: [2.5, 3, 0], dashArray: [5, 0, 0], curve: 'smooth' },
                            plotOptions: { bar: { columnWidth: '38%', borderRadius: 4 } },
                            markers: { size: [4, 5, 0] },
                            xaxis: { categories: categories },
                            yaxis: { labels: { formatter: (v) => toFaNum(Math.round(v)) } },
                            tooltip: { y: { formatter: (v) => toFaNum(Math.round(v)) + ' ریال' } },
                            legend: { position: 'top' }
                        }).render();

                        new ApexCharts(document.querySelector("#chart-tab-purchases-ratios"), {
                            series: [
                                { name: 'صرفه‌جویی در انرژی پایه شبکه (٪)', type: 'column', data: @json($charts['grid_base_saving_series'] ?? []) },
                                { name: 'نسبت سود خرید به کل سبد (٪)', type: 'line', data: @json($charts['basket_profit_pct_series'] ?? []) }
                            ],
                            chart: { height: 285, type: 'line', fontFamily: 'Vazirmatn, Tahoma, sans-serif', toolbar: { show: false } },
                            colors: ['#0f766e', '#143d2b'],
                            stroke: { width: [0, 3], curve: 'smooth' },
                            plotOptions: { bar: { columnWidth: '36%', borderRadius: 4 } },
                            markers: { size: [0, 5] },
                            dataLabels: { enabled: true, formatter: (v) => toFaNum(v) + '٪', style: { fontSize: '10px' } },
                            xaxis: { categories: categories },
                            yaxis: { labels: { formatter: (v) => toFaNum(v) + '٪' } },
                            tooltip: { y: { formatter: (v) => toFaNum(v) + '٪' } },
                            legend: { position: 'top' }
                        }).render();
                    },

                    // نمودار تب ۴: بهای تمام‌شده و اجزای سبد
                    '#pane-unitcost': function () {
                        const stackedComponents = @json($charts['cost_stacked_series'] ?? []);
                        const unitCostLine = {
                            name: 'بهای تمام‌شده (ریال/kWh)',
                            type: 'line',
                            data: @json($charts['unit_cost_series'] ?? [])
                        };

                        const yAxes = stackedComponents.map((_, idx) => ({
                            seriesName: stackedComponents[0]?.name || 'هزینه سبد',
                            show: idx === 0,
                            title: idx === 0 ? { text: 'مبلغ اجزای سبد (ریال)' } : undefined,
                            labels: { formatter: (v) => toFaNum(Math.round(v)) }
                        }));

                        yAxes.push({
                            seriesName: 'بهای تمام‌شده (ریال/kWh)',
                            opposite: true,
                            title: { text: 'بهای واحد (ریال/kWh)' },
                            labels: { formatter: (v) => toFaNum(v) }
                        });

                        new ApexCharts(document.querySelector("#chart-tab-unitcost"), {
                            series: [...stackedComponents, unitCostLine],
                            chart: { height: 315, type: 'line', stacked: true, fontFamily: 'Vazirmatn, Tahoma, sans-serif', toolbar: { show: false } },
                            colors: ['#143d2b', '#2e7d32', '#6d4c41', '#c5a059', '#0f766e', '#475569', '#9a3412', '#1d4ed8', '#dc2626'],
                            stroke: { width: [...stackedComponents.map(() => 0), 3.5], curve: 'smooth' },
                            plotOptions: { bar: { columnWidth: '40%', borderRadius: 2 } },
                            markers: { size: [...stackedComponents.map(() => 0), 5] },
                            xaxis: { categories: categories },
                            yaxis: yAxes,
                            legend: { position: 'top' }
                        }).render();
                    },

                    // نمودار تب ۵: ضریب بار و دیماند
                    '#pane-loadfactor': function () {
                        new ApexCharts(document.querySelector("#chart-tab-loadfactor"), {
                            series: [
                                { name: 'دیماند ماکزیمم (kW)', type: 'column', data: @json($charts['max_demand_series'] ?? []) },
                                { name: 'توان متوسط دوره (kW)', type: 'column', data: @json($charts['avg_power_series'] ?? []) },
                                { name: 'قدرت قراردادی (kW)', type: 'line', data: @json($charts['contract_power_series'] ?? []) },
                                { name: 'ضریب بار (Load Factor %)', type: 'line', data: @json($charts['load_factor_series'] ?? []) }
                            ],
                            chart: { height: 300, type: 'line', fontFamily: 'Vazirmatn, Tahoma, sans-serif', toolbar: { show: false } },
                            colors: ['#143d2b', '#c5a059', '#dc2626', '#0f766e'],
                            stroke: { width: [0, 0, 2.5, 3], dashArray: [0, 0, 5, 0], curve: 'smooth' },
                            plotOptions: { bar: { columnWidth: '44%', borderRadius: 3 } },
                            markers: { size: [0, 0, 4, 5] },
                            xaxis: { categories: categories },
                            yaxis: [
                                { seriesName: 'دیماند ماکزیمم (kW)', title: { text: 'توان (kW)' }, labels: { formatter: (v) => toFaNum(Math.round(v)) } },
                                { seriesName: 'دیماند ماکزیمم (kW)', show: false },
                                { seriesName: 'دیماند ماکزیمم (kW)', show: false },
                                { seriesName: 'ضریب بار (Load Factor %)', opposite: true, min: 0, max: 100, title: { text: 'ضریب بار (٪)' }, labels: { formatter: (v) => toFaNum(v) + '٪' } }
                            ],
                            legend: { position: 'top' }
                        }).render();
                    },

                    // نمودار تب ۶: جرایم و ضریب توان
                    '#pane-penalties': function () {
                        new ApexCharts(document.querySelector("#chart-tab-penalties"), {
                            series: [
                                { name: 'جریمه راکتیو (ریال)', type: 'column', data: @json($charts['reactive_penalty_series'] ?? []) },
                                { name: 'جریمه تجاوز از قدرت (ریال)', type: 'column', data: @json($charts['abuse_penalty_series'] ?? []) },
                                { name: 'ضریب توان (Cos Φ)', type: 'line', data: @json($charts['cos_phi_series'] ?? []) }
                            ],
                            chart: { height: 300, type: 'line', stacked: true, fontFamily: 'Vazirmatn, Tahoma, sans-serif', toolbar: { show: false } },
                            colors: ['#d97706', '#dc2626', '#143d2b'],
                            stroke: { width: [0, 0, 3], curve: 'smooth' },
                            plotOptions: { bar: { columnWidth: '38%', borderRadius: 3 } },
                            markers: { size: [0, 0, 5] },
                            xaxis: { categories: categories },
                            yaxis: [
                                { seriesName: 'جریمه راکتیو (ریال)', title: { text: 'مبلغ جریمه (ریال)' }, labels: { formatter: (v) => toFaNum(Math.round(v)) } },
                                { seriesName: 'جریمه راکتیو (ریال)', show: false },
                                { seriesName: 'ضریب توان (Cos Φ)', opposite: true, min: 0.5, max: 1.0, title: { text: 'ضریب توان (Cos Φ)' }, labels: { formatter: (v) => Number(v).toFixed(2) } }
                            ],
                            legend: { position: 'top' }
                        }).render();
                    }
                };

                document.querySelectorAll('#periodicSixTabs button[data-bs-toggle="tab"]').forEach((tabBtn) => {
                    tabBtn.addEventListener('shown.bs.tab', function (event) {
                        const targetPane = event.target.getAttribute('data-bs-target');
                        if (targetPane && chartBuilders[targetPane] && !renderedPanes[targetPane]) {
                            chartBuilders[targetPane]();
                            renderedPanes[targetPane] = true;
                        }
                    });
                });
            });
        </script>
    @endif
@endsection
