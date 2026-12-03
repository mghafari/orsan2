@extends('layouts.master')

@section('title', 'مشاور خرید برق و شبیه‌ساز صورتحساب')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <style>
        :root {
            --brand-green: #1a4d2e;
            --brand-green-light: #eef5f0;
            --brand-brown: #8b5a2b;
            --brand-brown-light: #fdf8f3;
            --slate-border: #e2e8f0;
            --slate-bg: #f8fafc;
        }

        /* کارت‌های رسمی و مینیمال */
        .pro-card {
            background: #ffffff;
            border: 1px solid var(--slate-border);
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
            margin-bottom: 1.25rem;
        }
        .pro-card-header {
            background: var(--slate-bg);
            border-bottom: 1px solid var(--slate-border);
            padding: 12px 18px;
            border-radius: 8px 8px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .pro-card-title {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--brand-green);
            margin: 0;
        }

        /* اعداد و سلول‌های عددی */
        .num-cell {
            direction: ltr;
            unicode-bidi: isolate;
            font-variant-numeric: tabular-nums;
        }
        span.num-cell, strong.num-cell, div.num-cell {
            display: inline-block;
        }

        /* جداول رسمی و خلوت */
        .table-pro {
            width: 100% !important;
            direction: rtl !important;
            margin-bottom: 0;
        }
        .table-pro thead th {
            background-color: #f8fafc !important;
            color: #334155 !important;
            border-bottom: 2px solid var(--brand-brown) !important;
            font-size: 12px;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
            padding: 11px 10px;
            white-space: nowrap;
        }
        .table-pro tbody td,
        .table-pro tfoot td {
            vertical-align: middle;
            padding: 11px 10px;
            font-size: 12.5px;
            border-color: #f1f5f9;
            white-space: nowrap;
        }

        /* کارت‌های شاخص کلیدی (KPI) */
        .kpi-metric {
            background: #fff;
            border: 1px solid var(--slate-border);
            border-right: 4px solid var(--brand-green);
            border-radius: 8px;
            padding: 14px 16px;
            height: 100%;
        }
        .kpi-metric.brown {
            border-right-color: var(--brand-brown);
        }
        .kpi-metric.danger {
            border-right-color: #dc2626;
        }
        .kpi-metric.consumption {
            border-right-color: #27856f;
            background: linear-gradient(145deg, #fff 35%, #f2faf7 100%);
        }
        .consumption-reading-grid {
            display: grid;
            grid-template-columns: 1.2fr .8fr;
            gap: 8px;
            margin-top: 9px;
        }
        .consumption-reading {
            min-width: 0;
            padding: 8px 9px;
            border: 1px solid #e1eee8;
            border-radius: 8px;
            background: rgba(255, 255, 255, .82);
        }
        .consumption-reading-label {
            display: block;
            margin-bottom: 4px;
            color: #64748b;
            font-size: 10px;
            font-weight: 700;
        }
        .consumption-reading-value {
            color: #1a644e;
            font-size: 17px;
            font-weight: 900;
            line-height: 1.25;
        }
        .consumption-reading-unit {
            margin-inline-start: 3px;
            color: #64748b;
            font-size: 9px;
            font-weight: 700;
        }
        .consumption-reading-note {
            color: #7b8a84;
            font-size: 9px;
        }

        /* بخش برجسته برنامه پیشنهادی خرید */
        .procurement-plan-card {
            overflow: hidden;
            border-color: #c9dfd0;
            border-radius: 14px;
            box-shadow: 0 12px 30px rgba(26, 77, 46, .10);
            background: linear-gradient(180deg, #fff 0%, #fbfdfb 100%);
        }
        .procurement-plan-card .pro-card-header {
            padding: 16px 20px;
            background: linear-gradient(105deg, #edf6f0 0%, #f8fbf9 72%);
            border-bottom-color: #d7e8dc;
        }
        .plan-heading {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }
        .plan-index-badge {
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            color: #fff;
            font-size: 18px;
            background: linear-gradient(145deg, #1a4d2e, #32815a);
            box-shadow: 0 5px 12px rgba(26, 77, 46, .20);
        }
        .plan-eyebrow {
            color: #568064;
            font-size: 10px;
            font-weight: 800;
            margin-bottom: 3px;
            letter-spacing: .1px;
        }
        .procurement-plan-card .pro-card-title {
            font-size: 15px;
        }
        .plan-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex: 0 0 auto;
            padding: 7px 11px;
            border: 1px solid #c9dfd0;
            border-radius: 999px;
            color: var(--brand-green);
            background: #fff;
            font-size: 11px;
            font-weight: 800;
        }
        .plan-reason {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin: 14px 16px 0;
            padding: 10px 12px;
            border: 1px solid #f0dfbe;
            border-radius: 9px;
            color: #765329;
            background: #fffaf1;
            font-size: 11px;
            line-height: 1.8;
        }
        .plan-reason i {
            margin-top: 2px;
            color: #bd8737;
            font-size: 15px;
        }
        .plan-overview {
            padding: 14px 16px 4px;
        }
        .plan-channel-card {
            height: 100%;
            padding: 12px 13px;
            border: 1px solid #e5eaf0;
            border-right: 4px solid var(--channel-color, var(--brand-green));
            border-radius: 11px;
            background: #fff;
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .plan-channel-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 18px rgba(15, 23, 42, .08);
        }
        .plan-channel-card.renewable { --channel-color: #21845a; --channel-soft: #e9f5ed; }
        .plan-channel-card.flat { --channel-color: #a66a2d; --channel-soft: #fbf1e7; }
        .plan-channel-card.slot { --channel-color: #3975bd; --channel-soft: #edf4fc; }
        .plan-channel-top,
        .plan-channel-cost {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .plan-channel-name {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: #334155;
            font-size: 11px;
            font-weight: 800;
        }
        .plan-channel-icon {
            width: 27px;
            height: 27px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            color: var(--channel-color);
            background: var(--channel-soft);
            font-size: 15px;
        }
        .plan-share {
            padding: 3px 7px;
            border-radius: 999px;
            color: var(--channel-color);
            background: var(--channel-soft);
            font-size: 10px;
            font-weight: 800;
            white-space: nowrap;
        }
        .plan-channel-quantity {
            margin: 10px 0 8px;
            color: var(--channel-color);
            font-size: 19px;
            font-weight: 900;
            line-height: 1.25;
        }
        .plan-channel-quantity small {
            font-size: 10px;
            font-weight: 700;
        }
        .plan-channel-power {
            display: flex;
            align-items: center;
            gap: 5px;
            margin: -2px 0 9px;
            color: #64748b;
            font-size: 10px;
        }
        .plan-channel-power i { color: var(--channel-color); font-size: 13px; }
        .plan-channel-power strong { color: var(--channel-color); font-size: 11px; }
        .plan-channel-cost {
            padding-top: 8px;
            border-top: 1px dashed #e5eaf0;
            color: #64748b;
            font-size: 10px;
        }
        .plan-channel-cost strong {
            color: #263548;
            font-size: 11px;
        }
        .plan-table-wrap {
            padding: 10px 16px 16px;
        }
        .plan-table {
            min-width: 1120px;
            border-color: #e2e9e4 !important;
            border-radius: 10px;
            overflow: hidden;
        }
        .plan-table thead th {
            color: #fff !important;
            background: #214f34 !important;
            border-color: #356849 !important;
            border-bottom: 0 !important;
            padding-top: 12px;
            padding-bottom: 12px;
        }
        .plan-table tbody tr {
            transition: background-color .15s ease;
        }
        .plan-table tbody tr:hover { background: #f5faf6; }
        .plan-table tbody tr.plan-row-renewable { background: #f4faf5; }
        .plan-table tbody tr.plan-row-flat { background: #fffbf6; }
        .plan-table tbody tr.plan-row-slot { background: #f6f9fd; }
        .plan-row-renewable .plan-channel-icon { --channel-color: #21845a; --channel-soft: #e9f5ed; }
        .plan-row-flat .plan-channel-icon { --channel-color: #a66a2d; --channel-soft: #fbf1e7; }
        .plan-row-slot .plan-channel-icon { --channel-color: #3975bd; --channel-soft: #edf4fc; }
        .plan-table tbody td { padding-top: 13px; padding-bottom: 13px; }
        .plan-table tfoot td {
            padding-top: 13px;
            padding-bottom: 13px;
            color: #173f28;
            background: #eaf4ed;
            border-top: 2px solid #9fc6aa;
        }
        .plan-channel-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .plan-channel-label .plan-channel-icon { flex: 0 0 27px; }
        .plan-rate-chip {
            display: inline-block;
            margin-top: 5px;
            padding: 2px 6px;
            border-radius: 5px;
            color: #526174;
            background: rgba(255,255,255,.8);
            font-size: 9px;
        }
        @media (max-width: 767.98px) {
            .procurement-plan-card .pro-card-header { align-items: flex-start; padding: 13px; }
            .plan-index-badge { width: 36px; height: 36px; flex-basis: 36px; border-radius: 11px; }
            .procurement-plan-card .pro-card-title { font-size: 12.5px; line-height: 1.7; }
            .plan-status-badge { display: none; }
            .plan-overview { padding: 11px 11px 2px; }
            .plan-table-wrap { padding: 9px 11px 12px; }
        }

        /* ناوبری تب‌ها */
        .nav-pro-tabs {
            border-bottom: 2px solid var(--slate-border);
            gap: 8px;
        }
        .nav-pro-tabs .nav-link {
            border: none;
            background: transparent;
            color: #64748b;
            font-weight: 700;
            font-size: 13.5px;
            padding: 10px 20px;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
            border-radius: 0;
        }
        .nav-pro-tabs .nav-link.active {
            color: var(--brand-green);
            border-bottom-color: var(--brand-green);
            background: var(--brand-green-light);
            border-radius: 6px 6px 0 0;
        }

        /* نمودار مقایسه‌ای گرافیکی بومی (بدون وابستگی به اینترنت) */
        .visual-bar-group {
            margin-bottom: 16px;
        }
        .visual-bar-track {
            height: 30px;
            background: #f1f5f9;
            border-radius: 6px;
            overflow: hidden;
            display: flex;
            box-shadow: inset 0 1px 2px rgba(0,0,0,0.05);
        }
        .visual-bar-seg {
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10.5px;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            padding: 0 4px;
            transition: width 0.5s ease;
        }
        .visual-bar-fill-bill {
            background: var(--brand-brown);
        }
        .visual-bar-fill-purchase {
            background: var(--brand-green);
        }
        .visual-bar-fill-mandatory {
            background: #64748b;
        }

        .btn-brand-green {
            background-color: var(--brand-green);
            color: #fff;
            border: none;
        }
        .btn-brand-green:hover {
            background-color: #123820;
            color: #fff;
        }

        /* دکمه سوئیچ الزام صفر شدن تامین از شبکه */
        .zero-grid-toggle-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 7px;
            border: 1.5px solid #cbd5e1;
            background-color: #ffffff;
            color: #334155;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            user-select: none;
            transition: all 0.18s ease;
        }
        .zero-grid-toggle-btn:hover {
            border-color: var(--brand-green);
            background-color: var(--brand-green-light);
            color: var(--brand-green);
        }
        .btn-check:checked + .zero-grid-toggle-btn {
            background-color: var(--brand-green);
            border-color: var(--brand-green);
            color: #ffffff;
            box-shadow: 0 3px 10px rgba(26, 77, 46, 0.22);
        }

        .select2-container .select2-selection--single { height: 36px; border: 1px solid #dee2e6; border-radius: 6px; }
        .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 36px; font-size: 13px; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 34px; }
    </style>

    {{-- هدر صفحه --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between my-3 pb-2 border-bottom">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--brand-green);">
                <i class="ri-scales-3-line align-middle me-1"></i> بهینه‌ساز سبد خرید برق و شبیه‌ساز صورتحساب
            </h4>
            <span class="text-muted fs-12">تحلیل اقتصادی خرید بار ثابت، بازه‌ای و تجدیدپذیر بر اساس موتور محاسباتی قبض</span>
        </div>

        <div class="d-flex flex-wrap gap-2 no-print">
            @if(Route::has('procurement.compare'))
                <a href="{{ route('procurement.compare') }}" class="btn btn-sm btn-outline-success fw-bold px-3">
                    <i class="ri-git-branch-line align-middle me-1"></i> مقایسه ۴ سناریو
                </a>
            @endif
            @if(isset($result))
                <a href="{{ route('procurement.index') }}" class="btn btn-sm btn-outline-secondary fw-bold px-3">پاک کردن تغییرات</a>
                <button class="btn btn-sm btn-outline-success fw-bold px-3" type="button" onclick="toggleA4Preview(true)">
                    <i class="ri-file-search-line align-middle me-1"></i> پیش‌نمایش A4
                </button>
                <button class="btn btn-sm btn-brand-green fw-bold px-3" type="button" onclick="printProcurementA4()">
                    <i class="ri-printer-line align-middle me-1"></i> چاپ گزارش A4
                </button>
                <button class="btn btn-sm btn-outline-dark fw-bold px-3" type="button" data-bs-toggle="collapse" data-bs-target="#inputFormCollapse">
                    <i class="ri-equalizer-line align-middle me-1"></i> نمایش / تغییر پارامترهای ورودی
                </button>
            @endif
        </div>
    </div>

    @include('procurement.partials.advisory-notice')

    @if ($errors->any())
        <div class="alert alert-danger py-2 fs-12">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- هشدار اعتبارسنجی کلاینت در صورت وارد نکردن نرخ --}}
    <div id="rate-validation-alert" class="alert alert-danger py-2 fs-12 d-none" role="alert">
        <i class="ri-error-warning-line align-middle me-1"></i>
        <span id="rate-validation-message"></span>
    </div>

    {{-- ======================================================================= --}}
    {{-- فرم ورودی اطلاعات --}}
    {{-- ======================================================================= --}}
    <div class="collapse {{ isset($result) ? '' : 'show' }}" id="inputFormCollapse">
        <form action="{{ route('procurement.optimize') }}" method="POST" id="advisor-form" novalidate>
            @csrf
            <input type="hidden" name="apply_abuse_penalty" id="apply_abuse_penalty"
                   value="{{ old('apply_abuse_penalty', $validated['apply_abuse_penalty'] ?? true) ? 1 : 0 }}">

            {{-- سکشن ۱: مشترک، دوره و ساعات شبانه‌روز --}}
            <div class="pro-card">
                <div class="pro-card-header">
                    <h6 class="pro-card-title">۱. اطلاعات پایه مشترک، دوره و ساعات شبانه‌روز</h6>
                    <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 fs-12" style="color: var(--brand-brown);" data-bs-toggle="collapse" data-bs-target="#rateSettingsCollapse">
                        <i class="ri-settings-4-line align-middle me-1"></i> تنظیمات پیشرفته نرخ‌های تعرفه (Rate)
                    </button>
                </div>
                <div class="card-body p-3">
                    <div class="row g-3 mb-3">
                        <div class="col-lg-4 col-md-6">
                            <label class="form-label fs-12 fw-bold mb-1">مشترک صنعتی <span class="text-danger">*</span></label>
                            <select name="customer_id" id="customer_id" class="form-select select2" required>
                                <option value="">انتخاب مشترک...</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}" data-demand="{{ $c->contracted_demand }}"
                                        {{ (old('customer_id', $validated['customer_id'] ?? '') == $c->id) ? 'selected' : '' }}>
                                        {{ $c->name }} {{ $c->bill_identifier ? '('.$c->bill_identifier.')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label fs-12 fw-bold mb-1">دوره صورتحساب <span class="text-danger">*</span></label>
                            <select name="period_id" id="period_id" class="form-select form-select-sm" style="height: 36px;" required>
                                <option value="">انتخاب دوره...</option>
                                @foreach($periods as $p)
                                    <option value="{{ $p->id }}" {{ (old('period_id', $validated['period_id'] ?? '') == $p->id) ? 'selected' : '' }}>
                                        {{ $p->month_name ?? $p->name }} {{ $p->year }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label fs-12 text-muted mb-1">قدرت قراردادی (kW)</label>
                            <input type="text" name="contract_power" id="contract_power" class="form-control form-control-sm num-format text-center bg-light" style="height: 36px;"
                                   value="{{ isset($validated['contract_power']) ? number_format($validated['contract_power']) : '' }}">
                        </div>
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label fs-12 text-muted mb-1">دیماند مصرفی (kW)</label>
                            <input type="text" name="use_power" id="use_power" class="form-control form-control-sm num-format text-center" style="height: 36px;"
                                   value="{{ isset($validated['use_power']) ? number_format($validated['use_power']) : '' }}">
                        </div>
                        <div class="col-lg-2 col-md-4">
                            <label class="form-label fs-12 text-muted mb-1">مصرف راکتیو (kVarh)</label>
                            <input type="text" name="reactive_use" id="reactive_use" class="form-control form-control-sm num-format text-center" style="height: 36px;"
                                   value="{{ isset($validated['reactive_use']) ? number_format($validated['reactive_use']) : '' }}">
                        </div>
                    </div>

                    {{-- ساعات شبانه‌روز --}}
                    <div class="p-3 rounded" style="background: var(--slate-bg); border: 1px solid var(--slate-border);">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fs-12 fw-bold text-dark">ساعات بازه‌های مصرف در شبانه‌روز (مجموع ۲۴ ساعت)</span>
                            <span id="daily-hours-badge" class="badge bg-success-subtle text-success fs-11">24 ساعت</span>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-2 col-6">
                                <label class="form-label fs-11 text-muted mb-1">میان‌باری (در روز)</label>
                                <input type="number" step="0.5" name="daily_hours[mid]" id="daily_mid" class="form-control form-control-sm text-center fw-bold daily-hour-input"
                                       value="{{ old('daily_hours.mid', $validated['daily_hours']['mid'] ?? 12) }}" required>
                            </div>
                            <div class="col-md-2 col-6">
                                <label class="form-label fs-11 text-muted mb-1">اوج‌بار (در روز)</label>
                                <input type="number" step="0.5" name="daily_hours[peak]" id="daily_peak" class="form-control form-control-sm text-center fw-bold daily-hour-input"
                                       value="{{ old('daily_hours.peak', $validated['daily_hours']['peak'] ?? 6) }}" required>
                            </div>
                            <div class="col-md-2 col-6">
                                <label class="form-label fs-11 text-muted mb-1">کم‌باری (در روز)</label>
                                <input type="number" step="0.5" name="daily_hours[low]" id="daily_low" class="form-control form-control-sm text-center fw-bold daily-hour-input"
                                       value="{{ old('daily_hours.low', $validated['daily_hours']['low'] ?? 6) }}" required>
                            </div>
                            <div class="col-md-2 col-6">
                                <label class="form-label fs-11 text-muted mb-1">اوج جمعه (در جمعه)</label>
                                <input type="number" step="0.5" name="daily_hours[friday]" id="daily_friday" class="form-control form-control-sm text-center fw-bold"
                                       value="{{ old('daily_hours.friday', $validated['daily_hours']['friday'] ?? 0) }}" required>
                            </div>
                            <div class="col-md-2 col-6">
                                <label class="form-label fs-11 text-muted mb-1">تعداد روزهای دوره</label>
                                <input type="number" name="custom_rates[day_count]" id="r_day_count" class="form-control form-control-sm text-center"
                                       value="{{ old('custom_rates.day_count', $result['applied_rates']['day_count'] ?? 30) }}" required>
                            </div>
                            <div class="col-md-2 col-6">
                                <label class="form-label fs-11 text-muted mb-1">تعداد جمعه‌های دوره</label>
                                <input type="number" name="custom_rates[friday_count]" id="r_friday_count" class="form-control form-control-sm text-center"
                                       value="{{ old('custom_rates.friday_count', $result['applied_rates']['friday_count'] ?? 4) }}" required>
                            </div>
                        </div>
                    </div>

                    {{-- تنظیمات پیشرفته Rate --}}
                    <div class="collapse mt-3" id="rateSettingsCollapse">
                        <div class="p-3 rounded border bg-white">
                            <div class="row g-2 fs-11">
                                <div class="col-md-2">
                                    <label class="form-label mb-1">درصد ماده ۱۶ (%)</label>
                                    <input type="text" name="custom_rates[made16_percent]" id="r_made16_percent" class="form-control form-control-sm text-center" value="{{ $result['applied_rates']['made16_percent'] ?? 4 }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label mb-1">نرخ جریمه ماده ۱۶</label>
                                    <input type="text" name="custom_rates[made16_rate]" id="r_made16_rate" class="form-control form-control-sm num-format text-center" value="{{ number_format($result['applied_rates']['made16_rate'] ?? 74832) }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label mb-1">نرخ سوخت (تبصره ۱۴)</label>
                                    <input type="text" name="custom_rates[tabsare14]" id="r_tabsare14" class="form-control form-control-sm num-format text-center" value="{{ number_format($result['applied_rates']['tabsare14'] ?? 4680) }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label mb-1">تابلو اول (میان‌بار)</label>
                                    <input type="text" name="custom_rates[avg_price_first_stock_board_mid]" id="r_fb_mid" class="form-control form-control-sm num-format text-center" value="{{ number_format($result['applied_rates']['avg_price_first_stock_board_mid'] ?? 3580) }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label mb-1">تابلو اول (اوج‌بار)</label>
                                    <input type="text" name="custom_rates[avg_price_first_stock_board_peak]" id="r_fb_peak" class="form-control form-control-sm num-format text-center" value="{{ number_format($result['applied_rates']['avg_price_first_stock_board_peak'] ?? 3582) }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label mb-1">تابلو اول (کم‌بار)</label>
                                    <input type="text" name="custom_rates[avg_price_first_stock_board_low]" id="r_fb_low" class="form-control form-control-sm num-format text-center" value="{{ number_format($result['applied_rates']['avg_price_first_stock_board_low'] ?? 3580) }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- سکشن ۲ و ۳ در کنار هم برای فرم جمع‌وجورتر --}}
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="pro-card h-100 mb-0">
                        <div class="pro-card-header">
                            <h6 class="pro-card-title">۲. مقادیر مصرف مشترک (kWh)</h6>
                            <span id="total-consumption-badge" class="badge bg-secondary-subtle text-dark num-cell">0 kWh</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <label class="form-label fs-12 mb-1">میان‌باری <span class="text-danger">*</span></label>
                                    <input type="text" name="consumption[mid]" id="cons_mid" class="form-control form-control-sm num-format cons-input text-center fw-bold"
                                           value="{{ isset($validated['consumption']['mid']) ? number_format($validated['consumption']['mid']) : '' }}" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fs-12 mb-1">اوج‌بار <span class="text-danger">*</span></label>
                                    <input type="text" name="consumption[peak]" id="cons_peak" class="form-control form-control-sm num-format cons-input text-center fw-bold"
                                           value="{{ isset($validated['consumption']['peak']) ? number_format($validated['consumption']['peak']) : '' }}" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fs-12 mb-1">کم‌باری <span class="text-danger">*</span></label>
                                    <input type="text" name="consumption[low]" id="cons_low" class="form-control form-control-sm num-format cons-input text-center fw-bold"
                                           value="{{ isset($validated['consumption']['low']) ? number_format($validated['consumption']['low']) : '' }}" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fs-12 mb-1">اوج جمعه</label>
                                    <input type="text" name="consumption[friday]" id="cons_friday" class="form-control form-control-sm num-format cons-input text-center fw-bold"
                                           value="{{ isset($validated['consumption']['friday']) ? number_format($validated['consumption']['friday']) : '0' }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="pro-card h-100 mb-0">
                        <div class="pro-card-header">
                            <h6 class="pro-card-title">۳. نرخ‌های پیشنهادی خرید جدید (ریال / kWh)</h6>
                            <span class="text-muted fs-11">نرخ جمعه = نرخ اوج‌بار</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-2">
                                <div class="col-sm-4">
                                    <label class="form-label fs-12 fw-bold mb-1" style="color: var(--brand-green);">
                                        نرخ بار ثابت <span class="text-danger rate-req-star" data-for="flat">*</span>
                                    </label>
                                    <input type="text" name="offer_rates[flat]" id="offer_rate_flat" data-label="نرخ بار ثابت"
                                           class="form-control form-control-sm num-format text-center fw-bold offer-rate-input"
                                           value="{{ isset($validated['offer_rates']['flat']) ? number_format($validated['offer_rates']['flat']) : '' }}">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label fs-12 fw-bold mb-1" style="color: var(--brand-brown);">
                                        نرخ تجدیدپذیر <span class="text-danger rate-req-star" data-for="renewable">*</span>
                                    </label>
                                    <input type="text" name="offer_rates[renewable]" id="offer_rate_renewable" data-label="نرخ تجدیدپذیر"
                                           class="form-control form-control-sm num-format text-center fw-bold offer-rate-input"
                                           value="{{ isset($validated['offer_rates']['renewable']) ? number_format($validated['offer_rates']['renewable']) : '' }}">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label fs-12 mb-1">
                                        بازه‌ای میان‌باری <span class="text-danger rate-req-star" data-for="slot">*</span>
                                    </label>
                                    <input type="text" name="offer_rates[mid]" id="offer_rate_mid" data-label="نرخ بازه‌ای میان‌باری"
                                           class="form-control form-control-sm num-format text-center offer-rate-input"
                                           value="{{ isset($validated['offer_rates']['mid']) ? number_format($validated['offer_rates']['mid']) : '' }}">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fs-12 mb-1">
                                        بازه‌ای اوج‌بار (و جمعه) <span class="text-danger rate-req-star" data-for="slot">*</span>
                                    </label>
                                    <input type="text" name="offer_rates[peak]" id="offer_rate_peak" data-label="نرخ بازه‌ای اوج‌بار"
                                           class="form-control form-control-sm num-format text-center offer-rate-input"
                                           value="{{ isset($validated['offer_rates']['peak']) ? number_format($validated['offer_rates']['peak']) : '' }}">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fs-12 mb-1">
                                        بازه‌ای کم‌باری <span class="text-danger rate-req-star" data-for="slot">*</span>
                                    </label>
                                    <input type="text" name="offer_rates[low]" id="offer_rate_low" data-label="نرخ بازه‌ای کم‌باری"
                                           class="form-control form-control-sm num-format text-center offer-rate-input"
                                           value="{{ isset($validated['offer_rates']['low']) ? number_format($validated['offer_rates']['low']) : '' }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- سکشن ۴: خریدهای اجباری تامین‌شده قبلی و شروط سبد --}}
            <div class="pro-card mt-3">
                <div class="pro-card-header">
                    <h6 class="pro-card-title">۴. خریدهای اجباری تامین‌شده قبلی و شروط سبد</h6>
                    <button type="button" id="btn-add-existing-purchase" class="btn btn-sm btn-outline-secondary py-1 fs-12">
                        <i class="ri-add-line align-middle"></i> افزودن خرید قبلی
                    </button>
                </div>
                <div class="card-body p-3">
                    <div id="existing-purchases-container">
                        @if(!empty($validated['existing_purchases']))
                            @foreach($validated['existing_purchases'] as $idx => $ep)
                                @php
                                    $basePurchaseRate = (float) ($ep['rate'] ?? 0);
                                    if ($basePurchaseRate <= 0) {
                                        $basePurchaseRate = (float) ($ep['mid_rate'] ?? 0);
                                    }
                                @endphp
                                <div class="row g-2 align-items-end mb-2 pb-2 border-bottom existing-purchase-row" data-index="{{ $idx }}">
                                    <input type="hidden" name="existing_purchases[{{ $idx }}][mid_rate]" class="slot-rate-hidden" value="{{ $ep['mid_rate'] ?? $basePurchaseRate }}">
                                    <input type="hidden" name="existing_purchases[{{ $idx }}][peak_rate]" class="slot-rate-hidden" value="{{ $ep['peak_rate'] ?? $basePurchaseRate }}">
                                    <input type="hidden" name="existing_purchases[{{ $idx }}][low_rate]" class="slot-rate-hidden" value="{{ $ep['low_rate'] ?? $basePurchaseRate }}">
                                    <input type="hidden" name="existing_purchases[{{ $idx }}][friday_rate]" class="slot-rate-hidden" value="{{ $ep['friday_rate'] ?? $basePurchaseRate }}">
                                    <div class="col-md-2">
                                        <label class="form-label fs-11 text-muted mb-1">نوع خرید</label>
                                        <select name="existing_purchases[{{ $idx }}][type]" class="form-select form-select-sm">
                                            @foreach(\App\Models\Purchase::TYPE_TITLE as $typeId => $typeTitle)
                                                <option value="{{ $typeId }}" {{ ($ep['type'] ?? '') == $typeId ? 'selected' : '' }}>{{ $typeTitle }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label fs-11 text-muted mb-1">میان‌باری (kWh)</label>
                                        <input type="text" name="existing_purchases[{{ $idx }}][mid_usage]" class="form-control form-control-sm num-format text-center" value="{{ number_format($ep['mid_usage'] ?? 0) }}">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label fs-11 text-muted mb-1">اوج‌بار (kWh)</label>
                                        <input type="text" name="existing_purchases[{{ $idx }}][peak_usage]" class="form-control form-control-sm num-format text-center" value="{{ number_format($ep['peak_usage'] ?? 0) }}">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label fs-11 text-muted mb-1">کم‌باری (kWh)</label>
                                        <input type="text" name="existing_purchases[{{ $idx }}][low_usage]" class="form-control form-control-sm num-format text-center" value="{{ number_format($ep['low_usage'] ?? 0) }}">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label fs-11 text-muted mb-1">جمعه (kWh)</label>
                                        <input type="text" name="existing_purchases[{{ $idx }}][friday_usage]" class="form-control form-control-sm num-format text-center" value="{{ number_format($ep['friday_usage'] ?? 0) }}">
                                    </div>
                                    <div class="col-md-1">
                                        <label class="form-label fs-11 text-muted mb-1">نرخ</label>
                                        <input type="text" name="existing_purchases[{{ $idx }}][rate]" class="form-control form-control-sm num-format text-center existing-base-rate" value="{{ number_format($basePurchaseRate) }}">
                                    </div>
                                    <div class="col-md-1">
                                        <button type="button" class="btn btn-sm btn-outline-danger w-100 btn-remove-existing"><i class="ri-delete-bin-line"></i></button>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>

                    <div class="row g-3 align-items-center pt-2">
                        <div class="col-lg-4">
                            <div class="d-flex flex-wrap gap-3 align-items-center">
                                <span class="fs-12 fw-bold text-muted">مجاز در سبد:</span>
                                <div class="form-check mb-0">
                                    <input class="form-check-input channel-allowed-chk" type="checkbox" name="allowed[flat]" id="chkFlat" value="1" {{ old('allowed.flat', $validated['allowed']['flat'] ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label fs-12" for="chkFlat">بار ثابت</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input class="form-check-input channel-allowed-chk" type="checkbox" name="allowed[slot]" id="chkSlot" value="1" {{ old('allowed.slot', $validated['allowed']['slot'] ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label fs-12" for="chkSlot">بار بازه‌ای</label>
                                </div>
                                <div class="form-check mb-0">
                                    <input class="form-check-input channel-allowed-chk" type="checkbox" name="allowed[renewable]" id="chkRen" value="1" {{ old('allowed.renewable', $validated['allowed']['renewable'] ?? true) ? 'checked' : '' }}>
                                    <label class="form-check-label fs-12" for="chkRen">تجدیدپذیر</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <div class="d-flex flex-wrap gap-3 align-items-center">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="include_friday_in_flat" id="swFriday" value="1" {{ old('include_friday_in_flat', $validated['include_friday_in_flat'] ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label fs-12" for="swFriday">جمعه در بار ثابت</label>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="enforce_basket" id="swBasket" value="1" {{ old('enforce_basket', $validated['enforce_basket'] ?? false) ? 'checked' : '' }}>
                                    <label class="form-check-label fs-12" for="swBasket">الزام سبد (ثابت ◄ بازه‌ای)</label>
                                </div>

                                {{-- دکمه الزام صفر شدن میزان تامین از شبکه --}}
                                <div>
                                    <input type="checkbox" class="btn-check" name="zero_grid_supply" id="btnZeroGrid" value="1"
                                           autocomplete="off" {{ old('zero_grid_supply', $validated['zero_grid_supply'] ?? false) ? 'checked' : '' }}>
                                    <label class="zero-grid-toggle-btn" for="btnZeroGrid"
                                           title="الزام می‌کند کل نیاز مصرفی از طریق سبد خرید تامین شود و سهم شبکه سراسری صفر باشد">
                                        <i class="ri-plug-line fs-14"></i>
                                        <span>الزام صفر شدن تامین از شبکه</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-3 text-end">
                            <button type="submit" id="btn-submit-advisor" class="btn btn-brand-green w-100 py-2 fw-bold fs-13 shadow-sm">
                                <i class="ri-calculator-line align-middle me-1"></i> محاسبه بهینه‌ترین سبد
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    {{-- ======================================================================= --}}
    {{-- نمایش نتایج بهینه‌سازی و صورتحساب شبیه‌سازی‌شده --}}
    {{-- ======================================================================= --}}
    @if(isset($result))
        @php
            $fin              = $result['financial_summary'];
            $plan             = $result['purchases'];
            $simBill          = $result['simulated_bill'];
            $baseBill         = $result['baseline_bill'];
            $isZeroGridActive = (bool) ($validated['zero_grid_supply'] ?? ($fin['zero_grid_supply'] ?? false));

            $totalGrossKwh     = collect($result['slot_balance'])->sum('gross_consumption');
            $totalPeriodHours  = (float) collect($result['applied_hours'] ?? [])->sum();
            $averageCustomerKw = $totalPeriodHours > 0 ? round($totalGrossKwh / $totalPeriodHours, 1) : 0;

            // ۱. نرخ تمام‌شده هر کیلووات‌ساعت (فقط صورتحساب برق)
            $baseBillPerKwh = $totalGrossKwh > 0 ? round($baseBill->currentPeriodTotal() / $totalGrossKwh) : 0;
            $simBillPerKwh  = $totalGrossKwh > 0 ? round($simBill->currentPeriodTotal() / $totalGrossKwh) : 0;

            // ۲. نرخ تمام‌شده نهایی هر کیلووات‌ساعت (مجموع صورتحساب + کل خرید برق)
            $baseTotalPerKwh = (new \App\Services\Report\CostPerKW($baseBill))->cost();
            $optTotalPerKwh  = (new \App\Services\Report\CostPerKW($simBill))->cost();
            $savedPerKwh     = $baseTotalPerKwh - $optTotalPerKwh;
            $absSavedPerKwh  = abs($savedPerKwh);

            // تفاوت خالص مالی با علامت واقعی (+ سود / - افزایش هزینه)
            $rawNetDiff   = (float) ($fin['raw_net_diff'] ?? ($fin['baseline_total_outflow'] - $fin['optimal_total_outflow']));
            $isProfitable = $rawNetDiff >= 0;
            $absNetDiff   = abs($rawNetDiff);
            $profitPctVal = (float) ($fin['profit_percent'] ?? 0);

            // ۳. اجزای دقیق پرداخت (با احتساب مالیات ارزش افزوده و ترانزیت برای تراز ۱۰۰٪ نمودار)
            $mandatoryWithVat = (float) ($fin['mandatory_purchase_cost'] ?? 0) + (float) ($fin['mandatory_purchase_vat'] ?? 0);
            $newPurchWithVat  = (float) ($fin['total_new_purchase_cost'] ?? 0) + (float) ($fin['new_purchase_vat'] ?? 0);
            $billWithTransit  = (float) ($fin['simulated_bill_payable'] ?? 0) + (float) ($fin['simulated_transit_total'] ?? 0);
            $baseBillTotal    = max(0.0, (float) ($fin['baseline_total_outflow'] ?? 0) - $mandatoryWithVat);

            $maxOutflow   = max(1.0, (float) $fin['baseline_total_outflow'], (float) $fin['optimal_total_outflow']);
            $mandatoryPct = round(($mandatoryWithVat / $maxOutflow) * 100, 1);
            $baseBillPct  = round(($baseBillTotal / $maxOutflow) * 100, 1);
            $optBillPct   = round(($billWithTransit / $maxOutflow) * 100, 1);
            $optPurchPct  = round(($newPurchWithVat / $maxOutflow) * 100, 1);
        @endphp

        {{-- نوار خلاصه وضعیت مشترک --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 mb-3 rounded border" style="background: var(--brand-green-light);">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="fw-bold fs-14" style="color: var(--brand-green);">{{ $customer->name }}</span>
                <span class="badge bg-white text-dark border">دوره: {{ $period->month_name ?? $period->name }} {{ $period->year }}</span>
                @if($isZeroGridActive)
                    <span class="badge bg-success text-white px-2 py-1">
                        <i class="ri-shield-check-line align-middle me-1"></i> الزام صفر شدن تامین از شبکه: فعال
                    </span>
                @endif
            </div>

            <div class="d-flex flex-wrap align-items-center gap-3">
                <div class="fs-13 fw-bold" style="color: var(--brand-brown);">
                    @if($savedPerKwh > 0)
                        بهای تمام‌شده هر کیلووات‌ساعت: از <span class="num-cell text-danger">{{ number_format($baseTotalPerKwh) }}</span> به <span class="num-cell text-success">{{ number_format($optTotalPerKwh) }} ریال</span> کاهش یافت.
                    @elseif($savedPerKwh < 0)
                        بهای تمام‌شده هر کیلووات‌ساعت: از <span class="num-cell text-success">{{ number_format($baseTotalPerKwh) }}</span> به <span class="num-cell text-danger">{{ number_format($optTotalPerKwh) }} ریال</span> افزایش یافت.
                    @else
                        بهای تمام‌شده هر کیلووات‌ساعت بدون تغییر در سطح <span class="num-cell text-dark">{{ number_format($optTotalPerKwh) }} ریال</span> باقی ماند.
                    @endif
                </div>

                <button type="button" id="btn-quick-toggle-zero-grid"
                        class="btn btn-sm {{ $isZeroGridActive ? 'btn-outline-secondary' : 'btn-outline-success' }} fw-bold no-print">
                    <i class="ri-plug-line align-middle me-1"></i>
                    {{ $isZeroGridActive ? 'لغو الزام صفر شدن شبکه' : 'اجرا با الزام صفر شدن تامین از شبکه' }}
                </button>
            </div>
        </div>

        {{-- تب‌ها --}}
        <ul class="nav nav-pro-tabs mb-3" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#view-procurement-details" type="button">
                    <i class="ri-pie-chart-2-line align-middle me-1"></i> ویوی ۱: جزئیات سبد خرید بهینه و تحلیل سود
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#view-simulated-bill" type="button">
                    <i class="ri-file-list-3-line align-middle me-1"></i> ویوی ۲: صورتحساب شبیه‌سازی‌شده با این خرید
                </button>
            </li>
        </ul>

        <div class="tab-content">
            {{-- ======================================================================= --}}
            {{-- ویوی ۱: جزئیات سبد خرید و تحلیل سود --}}
            {{-- ======================================================================= --}}
            <div class="tab-pane fade show active" id="view-procurement-details">
                {{-- شاخص‌های مالی و مصرف مشترک --}}
                <div class="row g-3 mb-4">
                    <div class="col-xl col-md-6">
                        <div class="kpi-metric consumption">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted fs-11 fw-bold">مصرف کل مشترک</span>
                                <i class="ri-flashlight-line fs-18" style="color:#27856f"></i>
                            </div>
                            <div class="consumption-reading-grid">
                                <div class="consumption-reading">
                                    <span class="consumption-reading-label">انرژی دوره</span>
                                    <strong class="consumption-reading-value num-cell">{{ number_format($totalGrossKwh) }}</strong>
                                    <span class="consumption-reading-unit">kWh</span>
                                </div>
                                <div class="consumption-reading">
                                    <span class="consumption-reading-label">توان میانگین</span>
                                    <strong class="consumption-reading-value num-cell">{{ number_format($averageCustomerKw, 1) }}</strong>
                                    <span class="consumption-reading-unit">kW</span>
                                </div>
                            </div>
                            <div class="consumption-reading-note mt-2">توان میانگین = انرژی مصرفی ÷ کل ساعات دوره</div>
                        </div>
                    </div>

                    <div class="col-xl col-md-6">
                        <div class="kpi-metric {{ $isProfitable ? '' : 'danger' }}">
                            <span class="text-muted fs-11 d-block mb-1">
                                {{ $isProfitable ? 'سود خالص حاصل از سبد پیشنهادی' : 'افزایش هزینه ناشی از قیود سبد' }}
                            </span>
                            <h4 class="fw-bold mb-1 {{ $rawNetDiff > 0 ? 'text-success' : ($rawNetDiff < 0 ? 'text-danger' : 'text-secondary') }}">
                                <span class="num-cell">{{ $rawNetDiff > 0 ? '+' : ($rawNetDiff < 0 ? '-' : '') }}{{ number_format($absNetDiff) }}</span>
                                <small class="fs-11 fw-normal text-muted">ریال</small>
                            </h4>
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top fs-11">
                                <span class="text-muted">{{ $savedPerKwh >= 0 ? 'کاهش به ازای هر kWh:' : 'افزایش به ازای هر kWh:' }}</span>
                                <strong class="{{ $savedPerKwh >= 0 ? 'text-success' : 'text-danger' }} num-cell">
                                    {{ number_format($absSavedPerKwh) }} ریال ({{ $profitPctVal > 0 ? '+' : '' }}{{ $profitPctVal }}%)
                                </strong>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl col-md-6">
                        <div class="kpi-metric {{ $isProfitable ? 'brown' : 'danger' }}">
                            <span class="text-muted fs-11 d-block mb-1">بهای تمام‌شده هر کیلووات‌ساعت (خرید + قبض)</span>
                            <div class="d-flex align-items-baseline gap-2 mb-1">
                                <h4 class="fw-bold mb-0 num-cell" style="color: {{ $isProfitable ? 'var(--brand-brown)' : '#dc2626' }};">
                                    {{ number_format($optTotalPerKwh) }}
                                </h4>
                                <small class="fs-11 text-muted">ریال / kWh</small>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top fs-11">
                                <span class="text-muted">حالت بدون خرید جدید:</span>
                                @if($isProfitable)
                                    <del class="text-muted num-cell">{{ number_format($baseTotalPerKwh) }} ریال / kWh</del>
                                @else
                                    <strong class="text-success num-cell">{{ number_format($baseTotalPerKwh) }} ریال / kWh</strong>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-xl col-md-6">
                        <div class="kpi-metric">
                            <span class="text-muted fs-11 d-block mb-1">جمع هزینه خرید برق + قبض شبیه‌سازی‌شده</span>
                            <h4 class="fw-bold text-dark mb-1">
                                <span class="num-cell">{{ number_format($fin['optimal_total_outflow']) }}</span> <small class="fs-11 fw-normal text-muted">ریال</small>
                            </h4>
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top fs-11">
                                <span class="text-muted">بدون خرید جدید:</span>
                                <span class="num-cell text-muted">{{ number_format($fin['baseline_total_outflow']) }} ریال</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl col-md-6">
                        <div class="kpi-metric brown">
                            <span class="text-muted fs-11 d-block mb-1">تفکیک پرداخت در سبد بهینه</span>
                            @if($mandatoryWithVat > 0)
                                <div class="d-flex justify-content-between fs-11 mb-1">
                                    <span class="text-muted">خرید قبلی (با مالیات):</span>
                                    <strong class="num-cell text-secondary">{{ number_format($mandatoryWithVat) }}</strong>
                                </div>
                            @endif
                            <div class="d-flex justify-content-between fs-11 mb-1">
                                <span class="text-muted">خرید جدید (با مالیات):</span>
                                <strong class="num-cell">{{ number_format($newPurchWithVat) }}</strong>
                            </div>
                            <div class="d-flex justify-content-between fs-11 pt-1 border-top">
                                <span class="text-muted">قبض برق + ترانزیت:</span>
                                <strong class="num-cell" style="color: var(--brand-green);">{{ number_format($billWithTransit) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- جدول ۱: برنامه خرید بهینه؛ خلاصه کانال‌ها + ریزجدول --}}
                @php
                    $planRenewableKwh = (float) ($plan['renewable']['total_kwh'] ?? 0);
                    $planFlatKwh      = (float) ($plan['flat']['total_kwh'] ?? 0);
                    $planSlotKwh      = (float) ($plan['slot']['total_kwh'] ?? 0);
                    $planTotalKwh     = $planRenewableKwh + $planFlatKwh + $planSlotKwh;
                    $planHours        = $result['applied_hours'] ?? [];
                    $averagePowerForChannel = static function (array $slotKwh) use ($planHours): float {
                        $totalKwh = 0.0;
                        $activeHours = 0.0;

                        foreach (['mid', 'peak', 'low', 'friday'] as $slot) {
                            $kwh = (float) ($slotKwh[$slot] ?? 0);
                            if ($kwh <= 0) {
                                continue;
                            }

                            $totalKwh += $kwh;
                            $activeHours += (float) ($planHours[$slot] ?? 0);
                        }

                        return $activeHours > 0 ? round($totalKwh / $activeHours, 1) : 0.0;
                    };
                    $planRenewableKw = $averagePowerForChannel($plan['renewable']['slots'] ?? []);
                    $planFlatKw      = $averagePowerForChannel($plan['flat']['slots'] ?? []);
                    $planSlotKw      = $averagePowerForChannel($plan['slot']['slots'] ?? []);
                    $renewableShare   = $planTotalKwh > 0 ? round(($planRenewableKwh / $planTotalKwh) * 100, 1) : 0;
                    $flatShare        = $planTotalKwh > 0 ? round(($planFlatKwh / $planTotalKwh) * 100, 1) : 0;
                    $slotShare        = $planTotalKwh > 0 ? round(($planSlotKwh / $planTotalKwh) * 100, 1) : 0;
                    $activePlanChannels = (int) ($planRenewableKwh > 0) + (int) ($planFlatKwh > 0) + (int) ($planSlotKwh > 0);
                @endphp
                <div class="pro-card procurement-plan-card">
                    <div class="pro-card-header">
                        <div class="plan-heading">
                            <span class="plan-index-badge"><i class="ri-route-line"></i></span>
                            <div>
                                <div class="plan-eyebrow">سبد پیشنهادی خرید برق</div>
                                <h6 class="pro-card-title">جدول ۱: برنامه بهینه خرید به تفکیک کانال‌ها</h6>
                            </div>
                        </div>
                        <span class="plan-status-badge">
                            <i class="ri-sparkling-2-line"></i>
                            {{ $isZeroGridActive ? 'سبد بهینه با الزام صفر شدن شبکه' : 'پیشنهاد موتور بهینه‌سازی' }}
                        </span>
                    </div>

                    <div class="plan-reason">
                        <i class="ri-lightbulb-flash-line"></i>
                        <span><strong>منطق پیشنهاد:</strong> {{ $plan['renewable']['reason'] }}</span>
                    </div>

                    <div class="plan-overview">
                        <div class="row g-3">
                            <div class="col-lg-4 col-md-6">
                                <div class="plan-channel-card renewable">
                                    <div class="plan-channel-top">
                                        <span class="plan-channel-name"><span class="plan-channel-icon"><i class="ri-leaf-line"></i></span> تجدیدپذیر · ماده ۱۶</span>
                                        <span class="plan-share">{{ number_format($renewableShare, 1) }}٪ از سبد</span>
                                    </div>
                                    <div class="plan-channel-quantity num-cell">{{ number_format($planRenewableKwh) }} <small>kWh</small></div>
                                    <div class="plan-channel-power"><i class="ri-pulse-line"></i> توان میانگین در بازه‌های خرید: <strong class="num-cell">{{ number_format($planRenewableKw, 1) }} kW</strong></div>
                                    <div class="plan-channel-cost"><span>مبلغ برآوردی</span><strong class="num-cell">{{ number_format($plan['renewable']['cost'] ?? 0) }} ریال</strong></div>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-6">
                                <div class="plan-channel-card flat">
                                    <div class="plan-channel-top">
                                        <span class="plan-channel-name"><span class="plan-channel-icon"><i class="ri-flashlight-line"></i></span> بار ثابت</span>
                                        <span class="plan-share">{{ number_format($flatShare, 1) }}٪ از سبد</span>
                                    </div>
                                    <div class="plan-channel-quantity num-cell">{{ number_format($planFlatKwh) }} <small>kWh</small></div>
                                    <div class="plan-channel-power"><i class="ri-pulse-line"></i> توان میانگین در بازه‌های خرید: <strong class="num-cell">{{ number_format($planFlatKw, 1) }} kW</strong></div>
                                    <div class="plan-channel-cost"><span>مبلغ برآوردی</span><strong class="num-cell">{{ number_format($plan['flat']['cost'] ?? 0) }} ریال</strong></div>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-6">
                                <div class="plan-channel-card slot">
                                    <div class="plan-channel-top">
                                        <span class="plan-channel-name"><span class="plan-channel-icon"><i class="ri-time-line"></i></span> بار بازه‌ای</span>
                                        <span class="plan-share">{{ number_format($slotShare, 1) }}٪ از سبد</span>
                                    </div>
                                    <div class="plan-channel-quantity num-cell">{{ number_format($planSlotKwh) }} <small>kWh</small></div>
                                    <div class="plan-channel-power"><i class="ri-pulse-line"></i> توان میانگین در بازه‌های خرید: <strong class="num-cell">{{ number_format($planSlotKw, 1) }} kW</strong></div>
                                    <div class="plan-channel-cost"><span>مبلغ برآوردی</span><strong class="num-cell">{{ number_format($plan['slot']['cost'] ?? 0) }} ریال</strong></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="plan-table-wrap">
                        <div class="table-responsive">
                            <table class="table table-bordered table-pro plan-table text-center" dir="rtl">
                                <thead>
                                <tr>
                                    <th class="text-start ps-3">کانال خرید</th>
                                    <th>توان پایه (kW)</th>
                                    <th>میان‌باری (kWh)</th>
                                    <th>اوج‌بار (kWh)</th>
                                    <th>کم‌باری (kWh)</th>
                                    <th>اوج جمعه (kWh)</th>
                                    <th>مجموع خرید (kWh)</th>
                                    <th>نرخ واحد (ریال)</th>
                                    <th>مبلغ کل خرید (ریال)</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr class="plan-row-renewable">
                                    <td class="text-start ps-3 fw-bold">
                                        <span class="plan-channel-label" style="color:#21845a"><span class="plan-channel-icon renewable"><i class="ri-leaf-line"></i></span> تجدیدپذیر</span>
                                        <small class="d-block text-muted mt-1 ps-1">تامین سهم ماده ۱۶</small>
                                    </td>
                                    <td class="num-cell fw-bold" style="color:#21845a">{{ ($plan['renewable']['power_kw'] ?? 0) > 0 ? number_format($plan['renewable']['power_kw'], 1) : '—' }}</td>
                                    <td class="num-cell">{{ number_format($plan['renewable']['slots']['mid'] ?? 0) }}</td>
                                    <td class="num-cell">{{ number_format($plan['renewable']['slots']['peak'] ?? 0) }}</td>
                                    <td class="num-cell">{{ number_format($plan['renewable']['slots']['low'] ?? 0) }}</td>
                                    <td class="num-cell">{{ number_format($plan['renewable']['slots']['friday'] ?? 0) }}</td>
                                    <td class="num-cell fw-bold">{{ number_format($planRenewableKwh) }}</td>
                                    <td class="num-cell">{{ number_format($plan['renewable']['rate'] ?? 0) }}</td>
                                    <td class="num-cell fw-bold" style="color:#21845a">{{ number_format($plan['renewable']['cost'] ?? 0) }}</td>
                                </tr>
                                <tr class="plan-row-flat">
                                    <td class="text-start ps-3 fw-bold">
                                        <span class="plan-channel-label" style="color:#a66a2d"><span class="plan-channel-icon flat"><i class="ri-flashlight-line"></i></span> بار ثابت</span>
                                        <span class="badge bg-white text-muted border ms-1 fw-normal">{{ $plan['flat']['include_friday'] ? 'شامل جمعه' : 'جمعه صفر' }}</span>
                                    </td>
                                    <td class="num-cell fw-bold" style="color:#a66a2d">{{ number_format($plan['flat']['power_kw'] ?? 0, 1) }}</td>
                                    <td class="num-cell">{{ number_format($plan['flat']['slots']['mid'] ?? 0) }}</td>
                                    <td class="num-cell">{{ number_format($plan['flat']['slots']['peak'] ?? 0) }}</td>
                                    <td class="num-cell">{{ number_format($plan['flat']['slots']['low'] ?? 0) }}</td>
                                    <td class="num-cell">{{ number_format($plan['flat']['slots']['friday'] ?? 0) }}</td>
                                    <td class="num-cell fw-bold">{{ number_format($planFlatKwh) }}</td>
                                    <td class="num-cell">{{ number_format($plan['flat']['rate'] ?? 0) }}</td>
                                    <td class="num-cell fw-bold" style="color:#a66a2d">{{ number_format($plan['flat']['cost'] ?? 0) }}</td>
                                </tr>
                                <tr class="plan-row-slot">
                                    <td class="text-start ps-3 fw-bold">
                                        <span class="plan-channel-label" style="color:#3975bd"><span class="plan-channel-icon slot"><i class="ri-time-line"></i></span> بار بازه‌ای</span>
                                        <small class="d-block text-muted mt-1 ps-1">خرید متناسب با کسری هر بازه</small>
                                    </td>
                                    <td class="text-muted fs-11">متغیر بازه‌ای</td>
                                    <td class="num-cell"><strong>{{ number_format($plan['slot']['slots']['mid'] ?? 0) }}</strong><span class="plan-rate-chip">نرخ {{ number_format($plan['slot']['rates']['mid'] ?? 0) }}</span></td>
                                    <td class="num-cell"><strong>{{ number_format($plan['slot']['slots']['peak'] ?? 0) }}</strong><span class="plan-rate-chip">نرخ {{ number_format($plan['slot']['rates']['peak'] ?? 0) }}</span></td>
                                    <td class="num-cell"><strong>{{ number_format($plan['slot']['slots']['low'] ?? 0) }}</strong><span class="plan-rate-chip">نرخ {{ number_format($plan['slot']['rates']['low'] ?? 0) }}</span></td>
                                    <td class="num-cell"><strong>{{ number_format($plan['slot']['slots']['friday'] ?? 0) }}</strong><span class="plan-rate-chip">نرخ {{ number_format($plan['slot']['rates']['friday'] ?? 0) }}</span></td>
                                    <td class="num-cell fw-bold">{{ number_format($planSlotKwh) }}</td>
                                    <td class="text-muted fs-11">طبق بازه</td>
                                    <td class="num-cell fw-bold" style="color:#3975bd">{{ number_format($plan['slot']['cost'] ?? 0) }}</td>
                                </tr>
                                </tbody>
                                <tfoot class="fw-bold">
                                <tr>
                                    <td colspan="6" class="text-start ps-3">جمع سبد پیشنهادی <span class="text-muted fs-11 fw-normal">({{ $activePlanChannels }} کانال فعال از ۳ کانال)</span></td>
                                    <td class="num-cell">{{ number_format($planTotalKwh) }} kWh</td>
                                    <td>—</td>
                                    <td class="num-cell">{{ number_format($fin['total_new_purchase_cost']) }} ریال</td>
                                </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- جدول ۲ و نمودار مقایسه بصری --}}
                <div class="row g-3">
                    <div class="col-lg-7">
                        <div class="pro-card h-100 mb-0">
                            <div class="pro-card-header">
                                <h6 class="pro-card-title">جدول ۲: موازنه مصرف، تامین شبکه و بازخرید ۷۵٪ عدم مصرف</h6>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-pro text-center" dir="rtl">
                                    <thead>
                                    <tr>
                                        <th>بازه</th>
                                        <th>ساعات</th>
                                        <th>مصرف کل</th>
                                        <th>کل خرید</th>
                                        <th>تامین شبکه</th>
                                        <th>مازاد عدم مصرف</th>
                                        <th>بستانکاری ۷۵٪ (ریال)</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($result['slot_balance'] as $sk => $sbRow)
                                        <tr>
                                            <td class="fw-bold">{{ $sbRow['label'] }}</td>
                                            <td class="num-cell text-muted">{{ $sbRow['hours'] }}</td>
                                            <td class="num-cell fw-bold">{{ number_format($sbRow['gross_consumption']) }}</td>
                                            <td class="num-cell">{{ number_format($sbRow['total_purchased']) }}</td>
                                            <td class="num-cell {{ ($sbRow['unmet_grid_kwh'] ?? 0) > 0 ? 'text-danger' : 'text-success fw-bold' }}">
                                                {{ number_format($sbRow['unmet_grid_kwh']) }}
                                            </td>
                                            <td class="num-cell">{{ number_format($sbRow['unused_kwh']) }}</td>
                                            <td class="num-cell fw-bold" style="color: var(--brand-green);">{{ number_format($sbRow['refund_credit']) }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="pro-card h-100 mb-0">
                            <div class="pro-card-header">
                                <h6 class="pro-card-title">نمودار مقایسه هزینه‌ها و نرخ هر کیلووات‌ساعت</h6>
                            </div>
                            <div class="card-body p-3 d-flex flex-column justify-content-between">
                                <div>
                                    {{-- میله ۱: حالت بدون خرید جدید --}}
                                    <div class="visual-bar-group">
                                        <div class="d-flex justify-content-between align-items-center fs-12 mb-1">
                                            <span class="fw-bold text-secondary">۱. حالت بدون خرید جدید (تعرفه شبکه)</span>
                                            <span class="fw-bold {{ $isProfitable ? 'text-danger' : 'text-success' }}">
                                                <span class="num-cell">{{ number_format($fin['baseline_total_outflow']) }}</span> ریال (<span class="num-cell">{{ number_format($baseTotalPerKwh) }}</span> ریال/kWh)
                                            </span>
                                        </div>
                                        <div class="visual-bar-track">
                                            @if($baseBillPct > 0)
                                                <div class="visual-bar-seg visual-bar-fill-bill" style="width: {{ $baseBillPct }}%;" title="صورتحساب برق + ترانزیت: {{ number_format($baseBillTotal) }} ریال">
                                                    @if($baseBillPct >= 14)
                                                        قبض ({{ $baseBillPct }}٪)
                                                    @elseif($baseBillPct >= 6)
                                                        {{ $baseBillPct }}٪
                                                    @endif
                                                </div>
                                            @endif
                                            @if($mandatoryPct > 0)
                                                <div class="visual-bar-seg visual-bar-fill-mandatory" style="width: {{ $mandatoryPct }}%;" title="خریدهای اجباری قبلی (با مالیات): {{ number_format($mandatoryWithVat) }} ریال">
                                                    @if($mandatoryPct >= 16)
                                                        خرید قبلی ({{ $mandatoryPct }}٪)
                                                    @elseif($mandatoryPct >= 6)
                                                        {{ $mandatoryPct }}٪
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- میله ۲: حالت سبد خرید پیشنهادی --}}
                                    <div class="visual-bar-group mb-2">
                                        <div class="d-flex justify-content-between align-items-center fs-12 mb-1">
                                            <span class="fw-bold" style="color: {{ $isProfitable ? 'var(--brand-green)' : '#dc2626' }};">
                                                ۲. حالت سبد خرید پیشنهادی
                                            </span>
                                            <span class="fw-bold {{ $isProfitable ? 'text-success' : 'text-danger' }}">
                                                <span class="num-cell">{{ number_format($fin['optimal_total_outflow']) }}</span> ریال (<span class="num-cell">{{ number_format($optTotalPerKwh) }}</span> ریال/kWh)
                                            </span>
                                        </div>
                                        <div class="visual-bar-track">
                                            @if($optBillPct > 0)
                                                <div class="visual-bar-seg visual-bar-fill-bill" style="width: {{ $optBillPct }}%;" title="مبلغ صورتحساب برق + ترانزیت: {{ number_format($billWithTransit) }} ریال">
                                                    @if($optBillPct >= 14)
                                                        قبض ({{ $optBillPct }}٪)
                                                    @elseif($optBillPct >= 5)
                                                        {{ $optBillPct }}٪
                                                    @endif
                                                </div>
                                            @endif
                                            @if($optPurchPct > 0)
                                                <div class="visual-bar-seg visual-bar-fill-purchase" style="width: {{ $optPurchPct }}%;" title="هزینه خرید سبد جدید (با مالیات): {{ number_format($newPurchWithVat) }} ریال">
                                                    @if($optPurchPct >= 16)
                                                        خرید جدید ({{ $optPurchPct }}٪)
                                                    @elseif($optPurchPct >= 6)
                                                        {{ $optPurchPct }}٪
                                                    @endif
                                                </div>
                                            @endif
                                            @if($mandatoryPct > 0)
                                                <div class="visual-bar-seg visual-bar-fill-mandatory" style="width: {{ $mandatoryPct }}%;" title="خریدهای اجباری قبلی (با مالیات): {{ number_format($mandatoryWithVat) }} ریال">
                                                    @if($mandatoryPct >= 16)
                                                        خرید قبلی ({{ $mandatoryPct }}٪)
                                                    @elseif($mandatoryPct >= 6)
                                                        {{ $mandatoryPct }}٪
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- راهنمای نمودار و خلاصه مقایسه نرخ واحد --}}
                                <div class="p-2 rounded bg-light border mt-2">
                                    <div class="d-flex flex-wrap justify-content-around gap-2 fs-11 mb-2 pb-2 border-bottom">
                                        <span>
                                            <i class="ri-checkbox-blank-circle-fill align-middle me-1" style="color: var(--brand-brown);"></i>
                                            صورتحساب برق ({{ $optBillPct }}٪)
                                        </span>
                                        <span>
                                            <i class="ri-checkbox-blank-circle-fill align-middle me-1" style="color: var(--brand-green);"></i>
                                            خرید سبد جدید ({{ $optPurchPct }}٪)
                                        </span>
                                        @if($mandatoryWithVat > 0)
                                            <span>
                                                <i class="ri-checkbox-blank-circle-fill align-middle me-1" style="color: #64748b;"></i>
                                                خرید قبلی ({{ $mandatoryPct }}٪)
                                            </span>
                                        @endif
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center fs-12 px-2">
                                        <span class="text-muted">
                                            {{ $savedPerKwh >= 0 ? 'صرفه‌جویی به ازای هر کیلووات‌ساعت:' : 'افزایش هزینه به ازای هر کیلووات‌ساعت:' }}
                                        </span>
                                        <strong class="{{ $savedPerKwh >= 0 ? 'text-success' : 'text-danger' }} fs-13">
                                            <span class="num-cell">{{ $savedPerKwh < 0 ? '+' : '' }}{{ number_format($absSavedPerKwh) }}</span> ریال / kWh
                                        </strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ======================================================================= --}}
            {{-- ویوی ۲: صورتحساب شبیه‌سازی‌شده با این خرید (همراه با هزینه هر کیلووات‌ساعت) --}}
            {{-- ======================================================================= --}}
            <div class="tab-pane fade" id="view-simulated-bill">
                {{-- نوار شاخص‌های هزینه هر کیلووات‌ساعت بالای صورتحساب شبیه‌سازی‌شده --}}
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="kpi-metric brown">
                            <span class="text-muted fs-11 d-block mb-1">هزینه تمام‌شده هر kWh در حالت بدون خرید</span>
                            <div class="d-flex justify-content-between align-items-baseline">
                                <h4 class="fw-bold {{ $isProfitable ? 'text-danger' : 'text-success' }} num-cell mb-0">
                                    {{ number_format($baseTotalPerKwh) }} <small class="fs-11 fw-normal">ریال/kWh</small>
                                </h4>
                                <span class="fs-11 text-muted num-cell">فقط قبض: {{ number_format($baseBillPerKwh) }} ریال</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="kpi-metric {{ $isProfitable ? '' : 'danger' }}">
                            <span class="text-muted fs-11 d-block mb-1">هزینه تمام‌شده هر kWh با سبد خرید پیشنهادی</span>
                            <div class="d-flex justify-content-between align-items-baseline">
                                <h4 class="fw-bold num-cell mb-0" style="color: {{ $isProfitable ? 'var(--brand-green)' : '#dc2626' }};">
                                    {{ number_format($optTotalPerKwh) }} <small class="fs-11 fw-normal">ریال/kWh</small>
                                </h4>
                                <span class="fs-11 text-muted num-cell">فقط قبض: {{ number_format($simBillPerKwh) }} ریال</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="kpi-metric {{ $savedPerKwh >= 0 ? '' : 'danger' }}">
                            <span class="text-muted fs-11 d-block mb-1">
                                {{ $savedPerKwh >= 0 ? 'کاهش بهای تمام‌شده هر کیلووات‌ساعت' : 'افزایش بهای تمام‌شده هر کیلووات‌ساعت' }}
                            </span>
                            <div class="d-flex justify-content-between align-items-baseline">
                                <h4 class="fw-bold {{ $savedPerKwh >= 0 ? 'text-success' : 'text-danger' }} num-cell mb-0">
                                    {{ $savedPerKwh > 0 ? '-' : ($savedPerKwh < 0 ? '+' : '') }}{{ number_format($absSavedPerKwh) }}
                                    <small class="fs-11 fw-normal">ریال/kWh</small>
                                </h4>
                                <span class="badge {{ $savedPerKwh >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} num-cell">
                                    {{ $absSavedPerKwh > 0 ? abs($profitPctVal) . '% ' . ($savedPerKwh >= 0 ? 'کاهش' : 'افزایش') : 'بدون تغییر' }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pro-card">
                    <div class="pro-card-header">
                        <h6 class="pro-card-title">جدول مقایسه صورتحساب شبیه‌سازی‌شده (خروجی مستقیم BillEngine) در دو حالت بدون خرید و با خرید</h6>
                        <span class="badge bg-light text-dark border num-cell">مصرف مبنا: {{ number_format($totalGrossKwh) }} kWh</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-pro text-center" dir="rtl">
                            <thead>
                            <tr>
                                <th class="text-start ps-3">ردیف‌های صورتحساب و هزینه‌های تامین</th>
                                <th>حالت ۱: بدون خرید جدید (ریال)</th>
                                <th>حالت ۲: با سبد خرید پیشنهادی (ریال)</th>
                                <th>تفاوت / تغییر هزینه (ریال)</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td class="text-start ps-3">۱. بهای انرژی تامین شده (نیابت شبکه)</td>
                                <td class="num-cell">{{ number_format($baseBill->niabatPrice) }}</td>
                                <td class="num-cell fw-bold">{{ number_format($simBill->niabatPrice) }}</td>
                                <td class="num-cell text-success">{{ number_format($baseBill->niabatPrice - $simBill->niabatPrice) }}</td>
                            </tr>
                            <tr>
                                <td class="text-start ps-3">۲. مابه‌التفاوت اجرای مقررات</td>
                                <td class="num-cell">{{ number_format($baseBill->differencePrice) }}</td>
                                <td class="num-cell fw-bold">{{ number_format($simBill->differencePrice) }}</td>
                                <td class="num-cell text-success">{{ number_format($baseBill->differencePrice - $simBill->differencePrice) }}</td>
                            </tr>
                            <tr>
                                <td class="text-start ps-3">۳. ماده ۱۶ قانون جهش تولید (تجدیدپذیر)</td>
                                <td class="num-cell">{{ number_format($baseBill->renewablePrice) }}</td>
                                <td class="num-cell fw-bold">{{ number_format($simBill->renewablePrice) }}</td>
                                <td class="num-cell text-success">{{ number_format($baseBill->renewablePrice - $simBill->renewablePrice) }}</td>
                            </tr>
                            <tr>
                                <td class="text-start ps-3">۴. هزینه سوخت نیروگاهی (تبصره ۱۴)</td>
                                <td class="num-cell">{{ number_format($baseBill->powerPlantFuelPrice) }}</td>
                                <td class="num-cell fw-bold">{{ number_format($simBill->powerPlantFuelPrice) }}</td>
                                <td class="num-cell text-success">{{ number_format($baseBill->powerPlantFuelPrice - $simBill->powerPlantFuelPrice) }}</td>
                            </tr>
                            <tr>
                                <td class="text-start ps-3">۵. بهای تجاوز از قدرت (دیماند)</td>
                                <td class="num-cell">{{ number_format($baseBill->abuseOfPowerPrice) }}</td>
                                <td class="num-cell fw-bold">{{ number_format($simBill->abuseOfPowerPrice) }}</td>
                                <td class="num-cell">0</td>
                            </tr>
                            <tr>
                                <td class="text-start ps-3">۶. بهای انرژی راکتیو</td>
                                <td class="num-cell">{{ number_format($baseBill->reactivePrice) }}</td>
                                <td class="num-cell fw-bold">{{ number_format($simBill->reactivePrice) }}</td>
                                <td class="num-cell text-success">{{ number_format($baseBill->reactivePrice - $simBill->reactivePrice) }}</td>
                            </tr>
                            <tr>
                                <td class="text-start ps-3">۷. آبونمان</td>
                                <td class="num-cell">{{ number_format($baseBill->abonmanPrice) }}</td>
                                <td class="num-cell fw-bold">{{ number_format($simBill->abonmanPrice) }}</td>
                                <td class="num-cell">0</td>
                            </tr>
                            <tr style="background-color: var(--brand-green-light);">
                                <td class="text-start ps-3 fw-bold" style="color: var(--brand-green);">۸. بستانکاری خرید مصرف‌نشده (۷۵٪ تابلو اول بورس)</td>
                                <td class="num-cell">-{{ number_format($baseBill->unUsedPurchaseDeduction) }}</td>
                                <td class="num-cell fw-bold" style="color: var(--brand-green);">-{{ number_format($simBill->unUsedPurchaseDeduction) }}</td>
                                <td class="num-cell fw-bold text-success">+{{ number_format($simBill->unUsedPurchaseDeduction - $baseBill->unUsedPurchaseDeduction) }}</td>
                            </tr>
                            <tr>
                                <td class="text-start ps-3">۹. عوارض برق (۱۰٪)</td>
                                <td class="num-cell">{{ number_format($baseBill->chargePrice) }}</td>
                                <td class="num-cell fw-bold">{{ number_format($simBill->chargePrice) }}</td>
                                <td class="num-cell text-success">{{ number_format($baseBill->chargePrice - $simBill->chargePrice) }}</td>
                            </tr>
                            <tr>
                                <td class="text-start ps-3">۱۰. مالیات بر ارزش افزوده (۱۰٪)</td>
                                <td class="num-cell">{{ number_format($baseBill->taxPrice) }}</td>
                                <td class="num-cell fw-bold">{{ number_format($simBill->taxPrice) }}</td>
                                <td class="num-cell text-success">{{ number_format($baseBill->taxPrice - $simBill->taxPrice) }}</td>
                            </tr>
                            </tbody>
                            <tfoot class="table-light fw-bold">
                            <tr>
                                <td class="text-start ps-3">الف) مبلغ قابل پرداخت صورتحساب برق (قبض)</td>
                                <td class="num-cell text-danger">{{ number_format($baseBill->currentPeriodTotal()) }}</td>
                                <td class="num-cell" style="color: var(--brand-green);">{{ number_format($simBill->currentPeriodTotal()) }}</td>
                                <td class="num-cell text-success">{{ number_format($baseBill->currentPeriodTotal() - $simBill->currentPeriodTotal()) }}</td>
                            </tr>
                            <tr>
                                <td class="text-start ps-3 text-muted">هزینه هر کیلووات‌ساعت در صورتحساب برق (ریال / kWh)</td>
                                <td class="num-cell text-muted">{{ number_format($baseBillPerKwh) }} ریال</td>
                                <td class="num-cell text-muted">{{ number_format($simBillPerKwh) }} ریال</td>
                                <td class="num-cell text-success">{{ number_format($baseBillPerKwh - $simBillPerKwh) }} ریال</td>
                            </tr>
                            <tr style="background-color: var(--brand-brown-light);">
                                <td class="text-start ps-3" style="color: var(--brand-brown);">ب) مجموع کل پرداختی مشترک (قبض برق + هزینه خرید قراردادها)</td>
                                <td class="num-cell {{ $isProfitable ? 'text-danger' : 'text-success' }}">{{ number_format($fin['baseline_total_outflow']) }}</td>
                                <td class="num-cell" style="color: var(--brand-brown);">{{ number_format($fin['optimal_total_outflow']) }}</td>
                                <td class="num-cell {{ $rawNetDiff >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $rawNetDiff > 0 ? '+' : ($rawNetDiff < 0 ? '-' : '') }}{{ number_format($absNetDiff) }}
                                </td>
                            </tr>
                            <tr style="background-color: var(--brand-green-light); font-size: 13.5px;">
                                <td class="text-start ps-3" style="color: var(--brand-green);">
                                    <i class="ri-award-line align-middle me-1"></i> هزینه تمام‌شده نهایی هر کیلووات‌ساعت (قبض + خرید برق)
                                </td>
                                <td class="num-cell {{ $isProfitable ? 'text-danger' : 'text-success' }}">{{ number_format($baseTotalPerKwh) }} ریال / kWh</td>
                                <td class="num-cell" style="color: {{ $isProfitable ? 'var(--brand-green)' : '#dc2626' }};">{{ number_format($optTotalPerKwh) }} ریال / kWh</td>
                                <td class="num-cell {{ $savedPerKwh >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ number_format($absSavedPerKwh) }} ریال {{ $savedPerKwh >= 0 ? 'کاهش' : 'افزایش' }} در هر kWh
                                </td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        const purchaseTypes = @json(\App\Models\Purchase::TYPE_TITLE);

        function faToEn(str) {
            if (str === null || str === undefined) return '';
            const fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
            const en = ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'];
            let s = String(str);
            for (let i = 0; i < fa.length; i++) {
                s = s.replaceAll(fa[i], en[i]);
            }
            return s;
        }

        function removeCommas(str) {
            return faToEn(str).replace(/,/g, '').trim();
        }

        function addCommas(nStr) {
            if (nStr === null || nStr === undefined || nStr === '') return '';
            let str = removeCommas(nStr);
            let clean = str.replace(/[^0-9.]/g, '');
            if (!clean) return '';

            let parts = clean.split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            return parts.length > 1 ? parts[0] + '.' + parts.slice(1).join('') : parts[0];
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (typeof jQuery === 'undefined') return;
            const $ = jQuery;

            if ($.fn.select2) {
                $('.select2').select2({
                    placeholder: 'جستجو و انتخاب مشترک...',
                    width: '100%',
                    dir: 'rtl'
                });
            }

            $(document).on('input', '.num-format', function () {
                $(this).val(addCommas($(this).val()));
                $(this).removeClass('is-invalid');
            });

            function checkDailyHoursSum() {
                let m = parseFloat(faToEn($('#daily_mid').val())) || 0;
                let p = parseFloat(faToEn($('#daily_peak').val())) || 0;
                let l = parseFloat(faToEn($('#daily_low').val())) || 0;
                let sum = Number((m + p + l).toFixed(2));

                let $badge = $('#daily-hours-badge');
                $badge.text(`مجموع: ${sum} ساعت`);
                $badge
                    .toggleClass('bg-success-subtle text-success', Math.abs(sum - 24) < 0.01)
                    .toggleClass('bg-danger-subtle text-danger', Math.abs(sum - 24) >= 0.01);
            }

            $(document).on('input', '.daily-hour-input', checkDailyHoursSum);
            checkDailyHoursSum();

            function updateConsumptionSum() {
                let m = parseFloat(removeCommas($('#cons_mid').val())) || 0;
                let p = parseFloat(removeCommas($('#cons_peak').val())) || 0;
                let l = parseFloat(removeCommas($('#cons_low').val())) || 0;
                let f = parseFloat(removeCommas($('#cons_friday').val())) || 0;
                $('#total-consumption-badge').text(addCommas(Math.round((m + p + l + f) * 100) / 100) + ' kWh');
            }

            $(document).on('input', '.cons-input', updateConsumptionSum);
            updateConsumptionSum();

            // همگام‌سازی وضعیت الزامی بودن نرخ‌ها با چک‌باکس‌های کانال‌های مجاز
            function syncRequiredRatesUI() {
                const flatAllowed = $('#chkFlat').is(':checked');
                const slotAllowed = $('#chkSlot').is(':checked');
                const renAllowed  = $('#chkRen').is(':checked');

                $('#offer_rate_flat').prop('required', flatAllowed);
                $('#offer_rate_renewable').prop('required', renAllowed);
                $('#offer_rate_mid, #offer_rate_peak, #offer_rate_low').prop('required', slotAllowed);

                $('.rate-req-star[data-for="flat"]').toggle(flatAllowed);
                $('.rate-req-star[data-for="renewable"]').toggle(renAllowed);
                $('.rate-req-star[data-for="slot"]').toggle(slotAllowed);

                if (!flatAllowed) $('#offer_rate_flat').removeClass('is-invalid');
                if (!renAllowed)  $('#offer_rate_renewable').removeClass('is-invalid');
                if (!slotAllowed) $('#offer_rate_mid, #offer_rate_peak, #offer_rate_low').removeClass('is-invalid');
            }

            $(document).on('change', '.channel-allowed-chk', syncRequiredRatesUI);
            syncRequiredRatesUI();

            let existingPurchaseIndex = $('#existing-purchases-container .existing-purchase-row').length;

            function buildExistingPurchaseRow(index, data = {}) {
                let optionsHtml = '';
                Object.keys(purchaseTypes).forEach(typeId => {
                    let selected = String(data.type ?? 1) === String(typeId) ? 'selected' : '';
                    optionsHtml += `<option value="${typeId}" ${selected}>${purchaseTypes[typeId]}</option>`;
                });

                const baseRate   = data.rate ?? 0;
                const midRate    = data.mid_rate ?? '';
                const peakRate   = data.peak_rate ?? '';
                const lowRate    = data.low_rate ?? '';
                const fridayRate = data.friday_rate ?? '';

                return `
<div class="row g-2 align-items-end mb-2 pb-2 border-bottom existing-purchase-row" data-index="${index}">
    <input type="hidden" name="existing_purchases[${index}][mid_rate]" class="slot-rate-hidden" value="${midRate}">
    <input type="hidden" name="existing_purchases[${index}][peak_rate]" class="slot-rate-hidden" value="${peakRate}">
    <input type="hidden" name="existing_purchases[${index}][low_rate]" class="slot-rate-hidden" value="${lowRate}">
    <input type="hidden" name="existing_purchases[${index}][friday_rate]" class="slot-rate-hidden" value="${fridayRate}">

    <div class="col-md-2">
        <label class="form-label fs-11 text-muted mb-1">نوع خرید</label>
        <select name="existing_purchases[${index}][type]" class="form-select form-select-sm">${optionsHtml}</select>
    </div>
    <div class="col-md-2">
        <label class="form-label fs-11 text-muted mb-1">میان‌باری (kWh)</label>
        <input type="text" name="existing_purchases[${index}][mid_usage]" class="form-control form-control-sm num-format text-center" value="${addCommas(data.mid_usage ?? 0)}">
    </div>
    <div class="col-md-2">
        <label class="form-label fs-11 text-muted mb-1">اوج‌بار (kWh)</label>
        <input type="text" name="existing_purchases[${index}][peak_usage]" class="form-control form-control-sm num-format text-center" value="${addCommas(data.peak_usage ?? 0)}">
    </div>
    <div class="col-md-2">
        <label class="form-label fs-11 text-muted mb-1">کم‌باری (kWh)</label>
        <input type="text" name="existing_purchases[${index}][low_usage]" class="form-control form-control-sm num-format text-center" value="${addCommas(data.low_usage ?? 0)}">
    </div>
    <div class="col-md-2">
        <label class="form-label fs-11 text-muted mb-1">جمعه (kWh)</label>
        <input type="text" name="existing_purchases[${index}][friday_usage]" class="form-control form-control-sm num-format text-center" value="${addCommas(data.friday_usage ?? 0)}">
    </div>
    <div class="col-md-1">
        <label class="form-label fs-11 text-muted mb-1">نرخ</label>
        <input type="text" name="existing_purchases[${index}][rate]" class="form-control form-control-sm num-format text-center existing-base-rate" value="${addCommas(baseRate)}">
    </div>
    <div class="col-md-1">
        <button type="button" class="btn btn-sm btn-outline-danger w-100 btn-remove-existing" title="حذف ردیف">
            <i class="ri-delete-bin-line"></i>
        </button>
    </div>
</div>`;
            }

            $(document).on('input', '.existing-base-rate', function () {
                const cleanVal = removeCommas($(this).val());
                $(this).closest('.existing-purchase-row').find('.slot-rate-hidden').val(cleanVal);
            });

            $('#btn-add-existing-purchase').on('click', function () {
                $('#existing-purchases-container').append(buildExistingPurchaseRow(existingPurchaseIndex++));
            });

            $(document).on('click', '.btn-remove-existing', function () {
                $(this).closest('.existing-purchase-row').remove();
            });

            $('#customer_id').on('change', function () {
                let demand = $(this).find('option:selected').data('demand');
                if (demand !== undefined && demand !== '') {
                    $('#contract_power').val(addCommas(demand));
                } else {
                    $('#contract_power').val('');
                }
            });

            let setupRequest = null;

            $('#customer_id, #period_id').on('change', function () {
                let customerId = $('#customer_id').val();
                let periodId   = $('#period_id').val();
                if (!customerId || !periodId) return;

                if (setupRequest && setupRequest.readyState !== 4) {
                    setupRequest.abort();
                }

                setupRequest = $.get("{{ route('procurement.setup') }}", {
                    customer_id: customerId,
                    period_id: periodId
                }, function (res) {
                    if (!res.success) return;

                    if (res.daily_hours) {
                        $('#daily_mid').val(res.daily_hours.mid);
                        $('#daily_peak').val(res.daily_hours.peak);
                        $('#daily_low').val(res.daily_hours.low);
                        $('#daily_friday').val(res.daily_hours.friday);
                        $('#r_day_count').val(res.daily_hours.day_count);
                        $('#r_friday_count').val(res.daily_hours.friday_count);
                    } else if (res.rates) {
                        let r = res.rates;
                        let days = Math.max(1, parseInt(r.day_count, 10) || 30);
                        let fridays = Math.max(1, parseInt(r.friday_count, 10) || 4);
                        let fMonthly = parseFloat(r.friday_hour_count) || 0;

                        if (r.mid_hour_count !== undefined)  $('#daily_mid').val(Number((r.mid_hour_count / days).toFixed(2)));
                        if (r.low_hour_count !== undefined)  $('#daily_low').val(Number((r.low_hour_count / days).toFixed(2)));
                        if (r.peak_hour_count !== undefined) $('#daily_peak').val(Number(((parseFloat(r.peak_hour_count) + fMonthly) / days).toFixed(2)));
                        $('#daily_friday').val(fMonthly > 0 ? Number((fMonthly / fridays).toFixed(2)) : 0);
                        $('#r_day_count').val(days);
                        $('#r_friday_count').val(fridays);
                    }
                    checkDailyHoursSum();

                    if (res.rates) {
                        let r = res.rates;
                        if (r.made16_percent !== undefined) $('#r_made16_percent').val(r.made16_percent);
                        if (r.made16_rate !== undefined)    $('#r_made16_rate').val(addCommas(r.made16_rate));
                        if (r.tabsare14 !== undefined)      $('#r_tabsare14').val(addCommas(r.tabsare14));
                        if (r.avg_price_first_stock_board_mid !== undefined)  $('#r_fb_mid').val(addCommas(r.avg_price_first_stock_board_mid));
                        if (r.avg_price_first_stock_board_peak !== undefined) $('#r_fb_peak').val(addCommas(r.avg_price_first_stock_board_peak));
                        if (r.avg_price_first_stock_board_low !== undefined)  $('#r_fb_low').val(addCommas(r.avg_price_first_stock_board_low));
                    }

                    if (res.consumption) {
                        $('#apply_abuse_penalty').val(res.consumption.apply_abuse_penalty ? '1' : '0');
                        $('#cons_mid').val(addCommas(res.consumption.mid));
                        $('#cons_peak').val(addCommas(res.consumption.peak));
                        $('#cons_low').val(addCommas(res.consumption.low));
                        $('#cons_friday').val(addCommas(res.consumption.friday));
                        $('#reactive_use').val(addCommas(res.consumption.reactive_use));
                        if (res.consumption.contract_power > 0) {
                            $('#contract_power').val(addCommas(res.consumption.contract_power));
                        }
                        $('#use_power').val(addCommas(res.consumption.use_power));
                    } else {
                        $('#apply_abuse_penalty').val('1');
                        $('#cons_mid, #cons_peak, #cons_low, #reactive_use, #use_power').val('');
                        $('#cons_friday').val('0');
                    }
                    updateConsumptionSum();

                    const $container = $('#existing-purchases-container');
                    $container.empty();
                    existingPurchaseIndex = 0;

                    if (Array.isArray(res.existing_purchases) && res.existing_purchases.length > 0) {
                        res.existing_purchases.forEach(item => {
                            $container.append(buildExistingPurchaseRow(existingPurchaseIndex++, item));
                        });
                    }
                });
            });

            // هماهنگ‌سازی کانال‌های سبد هنگام فعال‌سازی «الزام صفر شدن تامین از شبکه»
            $('#btnZeroGrid').on('change', function () {
                if ($(this).is(':checked')) {
                    if (!$('#chkFlat').is(':checked') && !$('#chkSlot').is(':checked') && !$('#chkRen').is(':checked')) {
                        $('#chkFlat, #chkSlot').prop('checked', true);
                    }
                    const fridayUse = parseFloat(removeCommas($('#cons_friday').val())) || 0;
                    if (fridayUse > 0 && !$('#swFriday').is(':checked') && !$('#chkSlot').is(':checked')) {
                        $('#chkSlot').prop('checked', true);
                    }
                    syncRequiredRatesUI();
                }
            });

            // اجرای سریع یک‌کلیکی از نوار نتایج
            $('#btn-quick-toggle-zero-grid').on('click', function () {
                const $chk = $('#btnZeroGrid');
                $chk.prop('checked', !$chk.is(':checked')).trigger('change');
                $('#advisor-form').trigger('submit');
            });

            // اعتبارسنجی اجباری ورود نرخ‌ها پیش از ارسال فرم
            function validateOfferRatesBeforeSubmit() {
                const $alertBox = $('#rate-validation-alert');
                const $alertMsg = $('#rate-validation-message');
                $alertBox.addClass('d-none');
                $('.offer-rate-input').removeClass('is-invalid');

                const flatAllowed = $('#chkFlat').is(':checked');
                const slotAllowed = $('#chkSlot').is(':checked');
                const renAllowed  = $('#chkRen').is(':checked');

                if (!flatAllowed && !slotAllowed && !renAllowed) {
                    $alertMsg.text('لطفاً حداقل یکی از گزینه‌های مجاز در سبد (بار ثابت، بار بازه‌ای یا تجدیدپذیر) را انتخاب کنید.');
                    $alertBox.removeClass('d-none');
                    $('#inputFormCollapse').collapse('show');
                    $alertBox[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return false;
                }

                const inputsToCheck = [];
                if (flatAllowed) inputsToCheck.push($('#offer_rate_flat'));
                if (renAllowed)  inputsToCheck.push($('#offer_rate_renewable'));
                if (slotAllowed) {
                    inputsToCheck.push($('#offer_rate_mid'), $('#offer_rate_peak'), $('#offer_rate_low'));
                }

                const missingLabels = [];
                let $firstInvalid = null;

                inputsToCheck.forEach(($input) => {
                    const rawVal = removeCommas($input.val());
                    const numVal = parseFloat(rawVal);

                    if (rawVal === '' || isNaN(numVal) || numVal <= 0) {
                        $input.addClass('is-invalid');
                        missingLabels.push($input.data('label'));
                        if (!$firstInvalid) {
                            $firstInvalid = $input;
                        }
                    }
                });

                if (missingLabels.length > 0) {
                    $alertMsg.text('برای محاسبه بهینه‌ترین سبد، وارد کردن مقدار معتبر (بزرگ‌تر از صفر) برای نرخ‌های زیر الزامی است: ' + missingLabels.join('، '));
                    $alertBox.removeClass('d-none');
                    $('#inputFormCollapse').collapse('show');
                    if ($firstInvalid) {
                        $firstInvalid.trigger('focus');
                    }
                    return false;
                }

                return true;
            }

            // پاک‌سازی و استانداردسازی تمام اعداد پیش از ارسال فرم
            $('#advisor-form').on('submit', function (e) {
                if (!validateOfferRatesBeforeSubmit()) {
                    e.preventDefault();
                    return false;
                }

                $(this).find('input[type="text"], input[type="number"]').each(function () {
                    let val = $(this).val();
                    if (val !== '') {
                        $(this).val($(this).hasClass('num-format') ? removeCommas(val) : faToEn(val).trim());
                    }
                });

                const $submitBtn = $('#btn-submit-advisor');
                $submitBtn.prop('disabled', true).html('<i class="ri-loader-4-line ri-spin align-middle me-1"></i> در حال محاسبه سبد بهینه...');
            });
        });
    </script>

    @if(isset($result))
        @include('procurement.partials.print-a4')
    @endif
@endsection
