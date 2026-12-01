@extends('layouts.master')

@section('title', 'داشبورد مدیریتی پایش انرژی')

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
    @endphp

    <style>
        :root {
            --orsan-green: #143d2b;
            --orsan-green-soft: #e8f5e9;
            --orsan-brown: #4e342e;
            --orsan-brown-soft: #efebe9;
            --orsan-gold: #c5a059;
            --orsan-blue: #0ea5e9;
        }
        .text-orsan-green { color: var(--orsan-green) !important; }
        .text-orsan-brown { color: var(--orsan-brown) !important; }
        .bg-orsan-green-soft { background-color: var(--orsan-green-soft) !important; }
        .bg-orsan-brown-soft { background-color: var(--orsan-brown-soft) !important; }

        /* دکمه‌های گرافیکی اقدام سریع */
        .action-tile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 16px;
            border-radius: 12px;
            text-decoration: none !important;
            color: #ffffff !important;
            position: relative;
            overflow: hidden;
            transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
        }
        .action-tile::after {
            content: "";
            position: absolute;
            top: -30%;
            left: -20%;
            width: 90px;
            height: 90px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            pointer-events: none;
        }
        .action-tile:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.18);
        }
        .action-tile.tile-green {
            background: linear-gradient(135deg, #143d2b 0%, #1e6b48 100%);
            border: 1px solid rgba(110, 231, 183, 0.25);
        }
        .action-tile.tile-brown {
            background: linear-gradient(135deg, #4e342e 0%, #795548 100%);
            border: 1px solid rgba(255, 224, 178, 0.25);
        }
        .action-tile.tile-gold {
            background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%);
            border: 1px solid rgba(204, 251, 241, 0.25);
        }
        .action-tile-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .action-tile-title {
            font-size: 13px;
            font-weight: 800;
            line-height: 1.2;
            display: block;
        }
        .action-tile-sub {
            font-size: 10.5px;
            opacity: 0.85;
            display: block;
            margin-top: 2px;
        }

        /* کارت‌های KPI */
        .kpi-card-orsan {
            border: 1px solid #e2e8f0;
            border-top: 3.5px solid var(--orsan-green);
            border-radius: 10px;
            transition: transform 0.16s ease, box-shadow 0.16s ease;
        }
        .kpi-card-orsan:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(20, 61, 43, 0.08) !important;
        }
        .kpi-card-orsan.accent-brown { border-top-color: var(--orsan-brown); }
        .kpi-card-orsan.accent-gold  { border-top-color: var(--orsan-gold); }
        .kpi-card-orsan.accent-teal  { border-top-color: #0f766e; }

        .num-ltr {
            direction: ltr;
            display: inline-block;
            font-variant-numeric: tabular-nums;
        }
    </style>

    <div class="container-fluid py-3" dir="rtl">

        {{-- لایه اول: انتخاب مشترک صنعتی + دکمه‌های گرافیکی اقدام سریع --}}
        <div class="card custom-card shadow-sm border-0 mb-4" style="border-right: 4px solid var(--orsan-green) !important;">
            <div class="card-body py-3">
                <div class="row g-3 align-items-center justify-content-between">

                    {{-- انتخاب مشترک صنعتی (همراه با جستجوی زنده Choices.js) --}}
                    <div class="col-xl-4 col-lg-5">
                        <label class="form-label fs-11 fw-bold text-muted mb-1">فیلتر داشبورد بر اساس مشترک صنعتی:</label>
                        <form method="GET" action="{{ route('dashboard') }}" class="d-flex align-items-center gap-2">
                            <div class="flex-grow-1">
                                <select name="customer_id" class="form-select" onchange="this.form.submit()">
                                    <option value="">همه مشترکین زیرمجموعه ({{ to_fa($customers->count()) }} مشترک)</option>
                                    @foreach($customers as $cust)
                                        <option value="{{ $cust->id }}" {{ ($selectedCustomer?->id === $cust->id) ? 'selected' : '' }}>
                                            {{ $cust->name }} {{ $cust->bill_identifier ? "({$cust->bill_identifier})" : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @if($selectedCustomer)
                                <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary text-nowrap py-2">
                                    <i class="ri-close-line"></i> همه
                                </a>
                            @endif
                        </form>
                    </div>

                    {{-- دکمه‌های گرافیکی ثبت مصرف جدید، مشاور خرید و گزارش دوره‌ای --}}
                    <div class="col-xl-8 col-lg-7">
                        <div class="d-flex flex-wrap justify-content-lg-end align-items-center gap-2">
                            @can('consumptions.create')
                                <a href="{{ route('consumptions.create', $selectedCustomer ? ['customer_id' => $selectedCustomer->id] : []) }}"
                                   class="action-tile tile-green">
                                    <span class="action-tile-icon">
                                        <i class="ri-flashlight-fill"></i>
                                    </span>
                                    <span>
                                        <span class="action-tile-title">ثبت مصرف جدید</span>
                                        <span class="action-tile-sub">ثبت قرائت کنتور و قبوض دوره</span>
                                    </span>
                                    <i class="ri-arrow-left-s-line fs-18 opacity-75 me-1"></i>
                                </a>
                            @endcan

                            @can('procurement.access')
                                <a href="{{ route('procurement.index', $selectedCustomer ? ['customer_id' => $selectedCustomer->id] : []) }}"
                                   class="action-tile tile-brown">
                                    <span class="action-tile-icon">
                                        <i class="ri-scales-3-fill"></i>
                                    </span>
                                    <span>
                                        <span class="action-tile-title">مشاوره خرید برق</span>
                                        <span class="action-tile-sub">بهینه‌سازی سبد بورس و دوجانبه</span>
                                    </span>
                                    <i class="ri-arrow-left-s-line fs-18 opacity-75 me-1"></i>
                                </a>
                            @endcan

                            @can('reports.periodic')
                                <a href="{{ route('reports.periodic.index', $selectedCustomer ? ['customer_id' => $selectedCustomer->id] : []) }}"
                                   class="action-tile tile-gold">
                                    <span class="action-tile-icon">
                                        <i class="ri-line-chart-fill"></i>
                                    </span>
                                    <span>
                                        <span class="action-tile-title">گزارش تحلیلی دوره‌ای</span>
                                        <span class="action-tile-sub">مقایسه روند و بهای تمام‌شده</span>
                                    </span>
                                    <i class="ri-arrow-left-s-line fs-18 opacity-75 me-1"></i>
                                </a>
                            @endcan
                        </div>
                    </div>

                </div>

                {{-- نوار اطلاعات فنی مشترک انتخاب‌شده و وضعیت پکیج --}}
                <div class="border-top mt-3 pt-2 d-flex flex-wrap justify-content-between align-items-center gap-2 fs-12 text-muted">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        @if($selectedCustomer)
                            <span><strong class="text-orsan-green">مشترک انتخابی:</strong> {{ $selectedCustomer->name }}</span>
                            <span>|</span>
                            <span><strong class="text-dark">قدرت قراردادی:</strong> {{ to_fa($selectedCustomer->contracted_demand ?? 0) }} kW</span>
                            <span>|</span>
                            <span><strong class="text-dark">سطح ولتاژ:</strong> {{ $selectedCustomer->voltage_level ?? '—' }}</span>
                            <span>|</span>
                            <span><strong class="text-dark">شناسه قبض:</strong> <span dir="ltr">{{ $selectedCustomer->bill_identifier ?? '—' }}</span></span>
                        @else
                            <span><i class="ri-building-2-line text-orsan-green me-1"></i> نمایش آمار تجمیعی <strong>{{ to_fa($customers->count()) }} مشترک صنعتی</strong></span>
                        @endif
                    </div>

                    @if($activePackage)
                        <span class="badge {{ $activePackage->remainingDays() <= 7 ? 'bg-warning-subtle text-dark border border-warning' : 'bg-light text-dark border' }} px-3 py-1.5 fs-11">
                            <i class="ri-vip-crown-2-line text-success me-1"></i>
                            {{ $activePackage->package->name }}:
                            <strong>{{ to_fa($activePackage->remainingDays()) }} روز مانده</strong>
                            ({{ to_fa($customers->count()) }}/{{ $activePackage->max_customers_snapshot === null ? '∞' : to_fa($activePackage->max_customers_snapshot) }} مشترک)
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- لایه دوم: ۴ کارت شاخص کلیدی عملکرد (KPI) --}}
        <div class="row g-3 mb-4">
            {{-- کارت ۱: مجموع مصرف اکتیو آخرین دوره --}}
            <div class="col-xl-3 col-md-6">
                <div class="card custom-card kpi-card-orsan shadow-sm h-100 mb-0">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-muted fw-semibold fs-12 d-block mb-1">مصرف کل اکتیو ({{ $kpis['latest_period_title'] }})</span>
                                <h5 class="fw-bolder text-dark mb-1 num-ltr">
                                    {{ to_fa($kpis['total_active_kwh']) }} <small class="fs-11 fw-normal text-muted">kWh</small>
                                </h5>
                            </div>
                            <span class="avatar avatar-sm bg-orsan-green-soft text-orsan-green rounded-circle">
                                <i class="ri-flashlight-line fs-18"></i>
                            </span>
                        </div>
                        <div class="border-top pt-2 mt-2 d-flex justify-content-between fs-11 text-muted">
                            <span>تغییر نسبت به دوره قبل:</span>
                            @php $g = $kpis['consumption_growth']; @endphp
                            <strong class="{{ $g > 0 ? 'text-danger' : ($g < 0 ? 'text-success' : 'text-dark') }} num-ltr">
                                {{ $g > 0 ? '+' : '' }}{{ to_fa($g, 1) }}٪
                            </strong>
                        </div>
                    </div>
                </div>
            </div>

            {{-- کارت ۲: تأمین از بورس و قراردادهای دوجانبه (اصلاح‌شده بر اساس مدل Purchase) --}}
            <div class="col-xl-3 col-md-6">
                <div class="card custom-card kpi-card-orsan accent-teal shadow-sm h-100 mb-0">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-muted fw-semibold fs-12 d-block mb-1">تأمین از بورس و دوجانبه (سهم: ٪{{ to_fa($kpis['purchase_share'], 1) }})</span>
                                <h5 class="fw-bolder text-orsan-green mb-1 num-ltr">
                                    {{ to_fa($kpis['purchased_kwh']) }} <small class="fs-11 fw-normal text-muted">kWh</small>
                                </h5>
                            </div>
                            <span class="avatar avatar-sm bg-info-subtle text-info rounded-circle">
                                <i class="ri-exchange-funds-line fs-18"></i>
                            </span>
                        </div>
                        <div class="border-top pt-2 mt-2 d-flex justify-content-between fs-11 text-muted">
                            <span>بورس: <strong class="text-dark">{{ to_fa($kpis['bourse_kwh']) }}</strong></span>
                            <span>دوجانبه: <strong class="text-dark">{{ to_fa($kpis['bilateral_kwh']) }}</strong></span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- کارت ۳ (جدید): هزینه تمام‌شده هر کیلووات‌ساعت انرژی --}}
            <div class="col-xl-3 col-md-6">
                <div class="card custom-card kpi-card-orsan accent-gold shadow-sm h-100 mb-0">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-muted fw-semibold fs-12 d-block mb-1">هزینه تمام‌شده هر کیلووات‌ساعت</span>
                                <h5 class="fw-bolder text-orsan-brown mb-1 num-ltr">
                                    {{ to_fa($kpis['unit_cost_per_kwh'], 1) }} <small class="fs-11 fw-normal text-muted">ریال/kWh</small>
                                </h5>
                            </div>
                            <span class="avatar avatar-sm bg-warning-subtle text-warning rounded-circle">
                                <i class="ri-money-dollar-circle-line fs-18"></i>
                            </span>
                        </div>
                        <div class="border-top pt-2 mt-2 d-flex justify-content-between fs-11 text-muted">
                            <span>نرخ دوره قبل:</span>
                            <strong class="text-dark">{{ to_fa($kpis['prev_unit_cost'], 1) }} ریال/kWh</strong>
                        </div>
                    </div>
                </div>
            </div>

            {{-- کارت ۴: بیشینه دیماند مصرفی و ضریب توان میانگین --}}
            <div class="col-xl-3 col-md-6">
                <div class="card custom-card kpi-card-orsan accent-brown shadow-sm h-100 mb-0">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="text-muted fw-semibold fs-12 d-block mb-1">بیشینه دیماند مصرفی دوره</span>
                                <h5 class="fw-bolder text-dark mb-1 num-ltr">
                                    {{ to_fa($kpis['max_use_power']) }} <small class="fs-11 fw-normal text-muted">kW</small>
                                </h5>
                            </div>
                            <span class="avatar avatar-sm bg-orsan-brown-soft text-orsan-brown rounded-circle">
                                <i class="ri-speed-up-line fs-18"></i>
                            </span>
                        </div>
                        <div class="border-top pt-2 mt-2 d-flex justify-content-between fs-11 text-muted">
                            <span>ضریب توان میانگین (Cos &Phi;):</span>
                            <strong class="{{ $kpis['avg_cos_phi'] >= 0.9 ? 'text-success' : 'text-danger' }}">
                                {{ to_fa($kpis['avg_cos_phi'], 2) }}
                            </strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- لایه سوم: نمودار اصلی «مصرف کل» (Area Chart) + نمودار سهم بازه‌های تعرفه‌ای --}}
        <div class="row g-3 mb-4">
            {{-- نمودار اصلی: روند مصرف کل به صورت Area Chart نرم --}}
            <div class="col-xl-8 col-12">
                <div class="card custom-card shadow-sm border-0 h-100">
                    <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0 fw-bold text-dark fs-15">
                            مصرف کل
                        </h6>
                        <span class="badge bg-light text-muted border fs-11">واحد: کیلووات‌ساعت (kWh)</span>
                    </div>
                    <div class="card-body pt-2">
                        @if(empty($charts['categories']))
                            <div class="text-center text-muted py-5 fs-13">هنوز داده‌ای برای ترسیم نمودار مصرف کل ثبت نشده است.</div>
                        @else
                            <div id="chart-dashboard-total-consumption" style="min-height: 330px;"></div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- نمودار جانبی: سهم بازه‌های تعرفه‌ای در آخرین دوره --}}
            <div class="col-xl-4 col-12">
                <div class="card custom-card shadow-sm border-0 h-100">
                    <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0 fw-bold text-orsan-brown fs-14">
                            <i class="ri-pie-chart-line align-middle me-1"></i>
                            توزیع بازه‌های تعرفه‌ای ({{ $kpis['latest_period_title'] }})
                        </h6>
                    </div>
                    <div class="card-body d-flex align-items-center justify-content-center">
                        @if(empty($charts['categories']))
                            <div class="text-center text-muted py-5 fs-13">داده‌ای موجود نیست.</div>
                        @else
                            <div id="chart-dashboard-tariff-bands" class="w-100" style="min-height: 320px;"></div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- لایه چهارم: جدول تمام‌عرض آخرین مصارف، خریدها و بهای تمام‌شده --}}
        <div class="card custom-card shadow-sm border-0 mb-4">
            <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="card-title mb-0 fw-bold text-orsan-green fs-14">
                        <i class="ri-file-list-3-line align-middle me-1"></i>
                        آخرین مصارف و صورتحساب‌های ثبت‌شده
                        @if($selectedCustomer)
                            <span class="text-orsan-brown">({{ $selectedCustomer->name }})</span>
                        @endif
                    </h6>
                </div>
                @can('consumptions.view')
                    <a href="{{ route('consumptions.index', $selectedCustomer ? ['customer_id' => $selectedCustomer->id] : []) }}"
                       class="btn btn-sm btn-outline-secondary fs-12">
                        مشاهده آرشیو کامل <i class="ri-arrow-left-s-line align-middle"></i>
                    </a>
                @endcan
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle text-center mb-0 fs-13">
                        <thead style="background-color: var(--orsan-green); color: #fff;">
                        <tr>
                            <th class="py-3">مشترک صنعتی</th>
                            <th class="py-3">دوره صورتحساب</th>
                            <th class="py-3">مصرف کل اکتیو (kWh)</th>
                            <th class="py-3">تأمین از بورس/دوجانبه (kWh)</th>
                            <th class="py-3">هزینه تمام‌شده (ریال/kWh)</th>
                            <th class="py-3">دیماند مصرفی (kW)</th>
                            <th class="py-3">ضریب توان</th>
                            <th class="py-3">وضعیت</th>
                            <th class="py-3">عملیات سریع</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($recentRecords as $row)
                            @php
                                $rowActive   = $row->computed_active_kwh;
                                $rowApparent = sqrt(($rowActive ** 2) + ((float)$row->reactive_use ** 2));
                                $rowCosPhi   = $rowApparent > 0 ? round($rowActive / $rowApparent, 2) : 1.00;
                                $periodLabel = $row->period?->name ?? ($row->period?->month_name . ' ' . $row->period?->year);
                            @endphp
                            <tr>
                                <td class="text-end px-3 fw-bold text-dark">{{ $row->customer->name ?? '—' }}</td>
                                <td class="text-orsan-green fw-semibold">{{ $periodLabel }}</td>
                                <td class="fw-bold bg-light"><span class="num-ltr">{{ to_fa($rowActive) }}</span></td>
                                <td class="text-info fw-semibold"><span class="num-ltr">{{ to_fa($row->computed_purchased_kwh) }}</span></td>
                                <td class="fw-bold text-orsan-brown"><span class="num-ltr">{{ to_fa($row->computed_unit_cost, 1) }}</span></td>
                                <td class="{{ ($row->contract_power > 0 && $row->use_power > $row->contract_power) ? 'text-danger fw-bold' : '' }}">
                                    <span class="num-ltr">{{ to_fa($row->use_power) }}</span>
                                </td>
                                <td>
                                        <span class="badge {{ $rowCosPhi >= 0.9 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                            {{ to_fa($rowCosPhi, 2) }}
                                        </span>
                                </td>
                                <td>
                                    @if($row->is_locked)
                                        <span class="badge bg-success-subtle text-success"><i class="ri-lock-line"></i> نهایی</span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning">باز</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-1">
                                        @can('reports.bill')
                                            <a href="{{ route('reports.bill', ['customer_id' => $row->customer_id, 'period_id' => $row->period_id]) }}"
                                               class="btn btn-sm btn-outline-success" title="مشاهده صورتحساب">
                                                <i class="ri-file-text-line"></i>
                                            </a>
                                            <a href="{{ route('reports.bill.pdf', ['customer_id' => $row->customer_id, 'period_id' => $row->period_id]) }}"
                                               class="btn btn-sm btn-outline-danger" title="دانلود PDF صورتحساب">
                                                <i class="ri-file-pdf-2-line"></i>
                                            </a>
                                        @endcan
                                        @can('consumptions.create')
                                            <a href="{{ route('consumptions.edit', $row) }}"
                                               class="btn btn-sm btn-outline-secondary" title="ویرایش مصرف">
                                                <i class="ri-edit-line"></i>
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-5 text-muted">
                                    هیچ رکورد مصرفی برای نمایش یافت نشد.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- بخش اختصاصی مدیر ارشد --}}
        @role('super_admin')
        @if(!empty($adminStats))
            <div class="card custom-card shadow-sm border-0" style="border-top: 3.5px solid var(--orsan-brown) !important;">
                <div class="card-header bg-transparent border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="card-title mb-0 fw-bold text-orsan-brown fs-14">
                        <i class="ri-shield-star-line align-middle me-1"></i>
                        نمای مدیریتی سامانه (ویژه مدیر ارشد)
                    </h6>
                    <div class="d-flex gap-2 fs-12">
                        <span class="badge bg-orsan-green px-3 py-2">کاربران فعال: {{ to_fa($adminStats['active_users_count']) }} نفر</span>
                        <span class="badge bg-orsan-brown px-3 py-2">کل مشترکین سامانه: {{ to_fa($adminStats['all_customers_count']) }} مشترک</span>
                    </div>
                </div>

                @if($adminStats['expiring_packages']->isNotEmpty())
                    <div class="card-body py-3">
                        <div class="fw-bold fs-12 text-danger mb-2">
                            <i class="ri-alarm-warning-line me-1"></i>
                            پکیج‌های در آستانه انقضا (کمتر از ۷ روز باقی‌مانده):
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($adminStats['expiring_packages'] as $exp)
                                <a href="{{ route('admin.users.edit', $exp->user_id) }}"
                                   class="badge bg-warning-subtle text-dark border border-warning text-decoration-none px-3 py-2 fs-12">
                                    {{ $exp->user->name ?? 'کاربر' }} ({{ $exp->package->name ?? '' }}) —
                                    <strong class="text-danger">{{ to_fa($exp->remainingDays()) }} روز مانده</strong>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif
        @endrole

    </div>

    @if(!empty($charts['categories']))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof ApexCharts === 'undefined') return;

                const toFaNum = (val) => Number(val || 0).toLocaleString('fa-IR');

                // ۱. نمودار اصلی «مصرف کل» (Area Chart نرم مطابق تصویر نمونه)
                const totalConsumEl = document.querySelector('#chart-dashboard-total-consumption');
                if (totalConsumEl) {
                    new ApexCharts(totalConsumEl, {
                        series: [
                            {
                                name: 'مصرف کل',
                                data: @json($charts['total_kwh'])
                            }
                        ],
                        chart: {
                            type: 'area',
                            height: 330,
                            fontFamily: 'Vazirmatn, Tahoma, sans-serif',
                            toolbar: {
                                show: true,
                                tools: {
                                    download: true,
                                    selection: true,
                                    zoom: true,
                                    zoomin: true,
                                    zoomout: true,
                                    pan: true,
                                    reset: true
                                }
                            },
                            zoom: {
                                enabled: true
                            }
                        },
                        colors: ['#0ea5e9'],
                        dataLabels: {
                            enabled: false
                        },
                        stroke: {
                            curve: 'smooth',
                            width: 3.5
                        },
                        fill: {
                            type: 'gradient',
                            gradient: {
                                shadeIntensity: 1,
                                opacityFrom: 0.45,
                                opacityTo: 0.04,
                                stops: [0, 92, 100]
                            }
                        },
                        markers: {
                            size: 0,
                            hover: {
                                size: 6,
                                sizeOffset: 3
                            }
                        },
                        grid: {
                            borderColor: '#f1f5f9',
                            strokeDashArray: 0,
                            xaxis: { lines: { show: false } },
                            yaxis: { lines: { show: true } }
                        },
                        xaxis: {
                            categories: @json($charts['categories']),
                            axisBorder: { show: false },
                            axisTicks: { show: false },
                            labels: {
                                style: {
                                    fontSize: '11px',
                                    colors: '#475569'
                                }
                            },
                            crosshairs: {
                                show: true,
                                width: 1,
                                position: 'back',
                                stroke: {
                                    color: '#94a3b8',
                                    width: 1,
                                    dashArray: 3
                                }
                            },
                            tooltip: {
                                enabled: true
                            }
                        },
                        yaxis: {
                            labels: {
                                style: {
                                    fontSize: '11px',
                                    colors: '#64748b'
                                },
                                formatter: (v) => toFaNum(Math.round(v))
                            }
                        },
                        tooltip: {
                            theme: 'light',
                            y: {
                                formatter: (v) => toFaNum(Math.round(v)) + ' kWh'
                            }
                        }
                    }).render();
                }

                // ۲. نمودار دونات بازه‌های تعرفه‌ای آخرین دوره
                const bandsEl = document.querySelector('#chart-dashboard-tariff-bands');
                if (bandsEl) {
                    new ApexCharts(bandsEl, {
                        series: [
                            {{ $charts['mid_kwh'] }},
                            {{ $charts['pik_kwh'] }},
                            {{ $charts['low_kwh'] }},
                            {{ $charts['friday_kwh'] }}
                        ],
                        labels: ['میان‌باری', 'اوج‌بار', 'کم‌باری', 'اوج جمعه'],
                        chart: {
                            type: 'donut',
                            height: 320,
                            fontFamily: 'Vazirmatn, Tahoma, sans-serif'
                        },
                        colors: ['#143d2b', '#b91c1c', '#2e7d32', '#6d4c41'],
                        plotOptions: {
                            pie: {
                                donut: {
                                    size: '64%',
                                    labels: {
                                        show: true,
                                        total: {
                                            show: true,
                                            label: 'جمع اکتیو',
                                            formatter: (w) => toFaNum(w.globals.seriesTotals.reduce((a, b) => a + b, 0))
                                        }
                                    }
                                }
                            }
                        },
                        dataLabels: {
                            formatter: (val) => Math.round(val) + '٪'
                        },
                        tooltip: {
                            y: {
                                formatter: (v) => toFaNum(Math.round(v)) + ' kWh'
                            }
                        },
                        legend: {
                            position: 'bottom'
                        }
                    }).render();
                }
            });
        </script>
    @endif
@endsection
