@extends('layouts.master')

@section('title', 'مقایسه جامع ۴ سناریوی خرید برق')

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <style>
        :root {
            --brand-green: #1a4d2e;
            --brand-green-light: #eef5f0;
            --brand-brown: #8b5a2b;
            --brand-brown-light: #fdf8f3;
            --brand-gold: #c58a44;
            --slate-border: #e2e8f0;
            --slate-bg: #f8fafc;
        }

        .pro-card {
            background: #ffffff;
            border: 1px solid var(--slate-border);
            border-radius: 10px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
            margin-bottom: 1.25rem;
        }
        .pro-card-header {
            background: var(--slate-bg);
            border-bottom: 1px solid var(--slate-border);
            padding: 12px 18px;
            border-radius: 10px 10px 0 0;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .pro-card-title {
            font-size: 13.5px;
            font-weight: 800;
            color: var(--brand-green);
            margin: 0;
        }

        /* اعداد LTR بدون شکستن ساختار سلول‌های جدول */
        .num-cell {
            direction: ltr;
            unicode-bidi: isolate;
            font-variant-numeric: tabular-nums;
        }
        span.num-cell, strong.num-cell, div.num-cell {
            display: inline-block;
        }
        td.num-cell, th.num-cell {
            display: table-cell !important;
        }

        /* سوئیچ برجسته لحاظ کردن برق تجدیدپذیر */
        .renewable-toggle-box {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 8px 14px;
            border-radius: 9px;
            border: 1.5px solid #bbf7d0;
            background: #f0fdf4;
            cursor: pointer;
            user-select: none;
            transition: all 0.18s ease;
        }
        .renewable-toggle-box.is-off {
            border-color: #cbd5e1;
            background: #f8fafc;
        }

        /* کارت‌های ۴ سناریو */
        .scenario-card {
            background: #ffffff;
            border: 1.5px solid var(--slate-border);
            border-radius: 12px;
            padding: 15px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
            cursor: pointer;
        }
        .scenario-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
        }
        .scenario-card.is-winner {
            border-color: var(--brand-green);
            background: linear-gradient(180deg, #f3faf5 0%, #ffffff 38%);
            box-shadow: 0 8px 22px rgba(26, 77, 46, 0.11);
        }
        .scenario-card.is-infeasible {
            background: #fafafa;
            border-style: dashed;
            border-color: #cbd5e1;
            cursor: default;
        }
        .scenario-rank-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
        }
        .rank-1 {
            background: var(--brand-green);
            color: #ffffff;
        }
        .rank-other {
            background: #f1f5f9;
            color: #334155;
        }
        .scenario-metric-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            padding: 5.5px 0;
            border-bottom: 1px dashed #e2e8f0;
            font-size: 12px;
        }
        .scenario-metric-row:last-child {
            border-bottom: none;
        }

        /* بنر پیشنهاد بهینه */
        .winner-banner {
            background: linear-gradient(100deg, #1a4d2e 0%, #266940 100%);
            color: #ffffff;
            border-radius: 10px;
            padding: 14px 18px;
        }

        /* جدول مقایسه ماتریسی */
        .table-compare {
            width: 100%;
            border-collapse: collapse;
        }
        .table-compare thead th {
            background-color: var(--brand-green) !important;
            color: #ffffff !important;
            font-size: 12px;
            font-weight: 700;
            text-align: center;
            vertical-align: middle;
            padding: 11px 8px;
            border-color: #2b6642 !important;
        }
        .table-compare thead th.th-winner {
            background-color: #10351f !important;
            border-bottom: 3px solid var(--brand-gold) !important;
        }
        .table-compare tbody td {
            vertical-align: middle;
            padding: 9px 8px;
            font-size: 12px;
        }
        .col-winner-cell {
            background-color: #f4faf6 !important;
        }

        /* جدول موازنه بازه‌ها در وب */
        .table-slot-balance {
            width: 100%;
            min-width: 920px;
            border-collapse: collapse;
        }
        .table-slot-balance thead th {
            background-color: #f1f5f9 !important;
            color: #1e293b !important;
            font-weight: 700;
            font-size: 11.5px;
            padding: 10px 8px;
            white-space: nowrap;
            border-bottom: 2px solid var(--brand-green) !important;
        }
        .table-slot-balance tbody td {
            padding: 9px 8px;
            font-size: 12px;
            white-space: nowrap;
        }
        .table-slot-balance tfoot td {
            background-color: var(--brand-green-light) !important;
            color: var(--brand-green);
            font-weight: 800;
            padding: 10px 8px;
            font-size: 12px;
            border-top: 2px solid var(--brand-green) !important;
            white-space: nowrap;
        }

        /* تب‌های انتخاب سناریو در بخش ۴ */
        .scenario-pills .nav-link {
            color: #334155;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            font-weight: 700;
            font-size: 12px;
            padding: 7px 14px;
            border-radius: 7px;
        }
        .scenario-pills .nav-link.active {
            background-color: var(--brand-green) !important;
            border-color: var(--brand-green) !important;
            color: #ffffff !important;
        }

        /* نمودار میله‌ای مقایسه هزینه کل */
        .bar-track-compare {
            height: 26px;
            background: #f1f5f9;
            border-radius: 6px;
            overflow: hidden;
            display: flex;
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
        .select2-container .select2-selection--single { height: 36px; border: 1px solid #dee2e6; border-radius: 6px; }
        .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 36px; font-size: 13px; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 34px; }

        /* =====================================================================
           پیش‌نمایش و چاپ اختصاصی A4 (کاملاً ایزوله و مستقل از قالب ادمین)
        ===================================================================== */
        #compare-a4-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: #64748b;
            overflow-y: auto;
            padding: 0 0 30px 0;
            direction: rtl;
        }
        #compare-a4-overlay.is-open {
            display: block;
        }
        .a4-top-bar {
            position: sticky;
            top: 0;
            z-index: 10;
            background: #102a1b;
            color: #ffffff;
            padding: 9px 20px;
            margin-bottom: 16px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            border-bottom: 2px solid var(--brand-gold);
            box-shadow: 0 3px 12px rgba(0,0,0,0.25);
        }
        .a4-sheet {
            width: 210mm;
            min-height: 296mm;
            margin: 0 auto 18px auto;
            background: #ffffff;
            color: #0f172a;
            padding: 9mm 10mm;
            box-shadow: 0 10px 30px rgba(0,0,0,0.25);
            border-radius: 4px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            font-size: 9.2px;
            line-height: 1.42;
        }
        .a4-sheet.is-excluded {
            display: none !important;
        }
        .a4-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--brand-green);
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .a4-brand {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .a4-brand img {
            height: 46px;
            width: auto;
            object-fit: contain;
        }
        .a4-meta-box {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 6px;
            background: #eef5f0;
            border: 1px solid #c3decb;
            border-right: 4px solid var(--brand-green);
            border-radius: 6px;
            padding: 6px 10px;
            margin-bottom: 8px;
            font-size: 9px;
        }
        .a4-winner-box {
            background: #fdf8f3;
            border: 1px solid #e6ccb2;
            border-right: 4px solid var(--brand-brown);
            border-radius: 6px;
            padding: 6px 10px;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .a4-cards-2x2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 7px;
            margin-bottom: 9px;
        }
        .a4-sc-card {
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            padding: 7px 9px;
            background: #ffffff;
        }
        .a4-sc-card.winner {
            border: 1.5px solid var(--brand-green);
            background: #f4faf6;
        }
        .a4-sc-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px dashed #cbd5e1;
            padding-bottom: 4px;
            margin-bottom: 5px;
        }
        .a4-sc-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 3px 10px;
            font-size: 8.6px;
        }
        .a4-section-bar {
            background: #eef5f0;
            border-right: 3.5px solid var(--brand-green);
            color: var(--brand-green);
            font-weight: 800;
            font-size: 9.5px;
            padding: 4px 8px;
            margin: 6px 0 5px 0;
            border-radius: 4px 0 0 4px;
            display: flex;
            justify-content: space-between;
        }
        .a4-section-bar.brown {
            background: #fdf8f3;
            border-right-color: var(--brand-brown);
            color: var(--brand-brown);
        }
        table.a4-table {
            width: 100%;
            border-collapse: collapse;
            text-align: center;
            font-size: 8.4px;
            margin-bottom: 6px;
        }
        table.a4-table th {
            background-color: var(--brand-green);
            color: #ffffff;
            font-weight: 700;
            padding: 4.5px 4px;
            border: 1px solid #1e293b;
        }
        table.a4-table.brown th {
            background-color: var(--brand-brown);
        }
        table.a4-table td {
            padding: 3.8px 4px;
            border: 1px solid #cbd5e1;
        }
        table.a4-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        table.a4-table tr.winner-row td,
        table.a4-table td.winner-col {
            background-color: #eef5f0;
            font-weight: 700;
        }
        .a4-signs {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-top: 8px;
        }
        .a4-sign-box {
            border: 1px dashed #94a3b8;
            border-radius: 5px;
            padding: 5px 8px 20px 8px;
            text-align: center;
            font-size: 8.2px;
            color: #64748b;
        }
        .a4-sign-box strong {
            display: block;
            color: #0f172a;
            font-size: 8.8px;
            margin-bottom: 2px;
        }
        .a4-footer {
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
            margin-top: 6px;
            display: flex;
            justify-content: space-between;
            font-size: 8px;
            color: #64748b;
        }

        @page {
            size: A4 portrait;
            margin: 0;
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            html, body {
                width: 210mm !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
            }
            /* مخفی‌سازی کامل قالب ادمین و نمایش صرف برگه چاپی A4 */
            body > *:not(#compare-a4-overlay) {
                display: none !important;
            }
            #compare-a4-overlay {
                display: block !important;
                position: static !important;
                inset: auto !important;
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                overflow: visible !important;
            }
            .a4-top-bar {
                display: none !important;
            }
            .a4-sheet {
                width: 210mm !important;
                min-height: 296mm !important;
                height: 296mm !important;
                margin: 0 !important;
                padding: 8mm 10mm !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                overflow: hidden;
            }
            .a4-sheet:not(.is-last-visible) {
                page-break-after: always;
                break-after: page;
            }
            .a4-sheet.is-last-visible {
                page-break-after: auto;
                break-after: auto;
            }
        }
    </style>

    @php
        $advisorUrl = \Illuminate\Support\Facades\Route::has('procurement.index')
            ? route('procurement.index')
            : (\Illuminate\Support\Facades\Route::has('procurement.advisor')
                ? route('procurement.advisor')
                : url('/procurement-advisor'));
    @endphp

    {{-- هدر صفحه در مرورگر --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between my-3 pb-2 border-bottom">
        <div>
            <h4 class="fw-bold mb-1" style="color: var(--brand-green);">
                <i class="ri-git-branch-line align-middle me-1"></i> مقایسه جامع ۴ سناریوی تأمین و خرید برق
            </h4>
            <span class="text-muted fs-12">ارزیابی اقتصادی خرید بار پایه، سبد ترکیبی، خرید بازه‌ای و بار ثابت با صفر شدن تأمین شبکه</span>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ $advisorUrl }}" class="btn btn-sm btn-outline-secondary fw-bold px-3">
                <i class="ri-arrow-right-line align-middle me-1"></i> بازگشت به شبیه‌ساز تک‌سناریو
            </a>
            @if(isset($comparison))
                <a href="{{ route('procurement.compare') }}" class="btn btn-sm btn-outline-secondary fw-bold px-3">پاک کردن تغییرات</a>
                <button class="btn btn-sm btn-outline-success fw-bold px-3" type="button" onclick="openCompareA4Preview()">
                    <i class="ri-file-search-line align-middle me-1"></i> پیش‌نمایش A4
                </button>
                <button class="btn btn-sm btn-brand-green fw-bold px-3" type="button" onclick="printCompareA4()">
                    <i class="ri-printer-line align-middle me-1"></i> چاپ گزارش A4
                </button>
                <button class="btn btn-sm btn-outline-dark fw-bold px-3" type="button" data-bs-toggle="collapse" data-bs-target="#compareFormCollapse">
                    <i class="ri-equalizer-line align-middle me-1"></i> تغییر پارامترهای ورودی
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

    {{-- ======================================================================= --}}
    {{-- فرم ورودی اطلاعات و انتخاب سناریوی تجدیدپذیر --}}
    {{-- ======================================================================= --}}
    <div class="collapse {{ isset($comparison) ? '' : 'show' }}" id="compareFormCollapse">
        <form action="{{ route('procurement.compare.run') }}" method="POST" id="compare-form">
            @csrf
            <input type="hidden" name="apply_abuse_penalty" id="apply_abuse_penalty"
                   value="{{ old('apply_abuse_penalty', $validated['apply_abuse_penalty'] ?? true) ? 1 : 0 }}">

            {{-- سکشن ۱: مشترک، دوره و ساعات --}}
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
                                       value="{{ old('custom_rates.day_count', $validated['custom_rates']['day_count'] ?? 30) }}" required>
                            </div>
                            <div class="col-md-2 col-6">
                                <label class="form-label fs-11 text-muted mb-1">تعداد جمعه‌های دوره</label>
                                <input type="number" name="custom_rates[friday_count]" id="r_friday_count" class="form-control form-control-sm text-center"
                                       value="{{ old('custom_rates.friday_count', $validated['custom_rates']['friday_count'] ?? 4) }}" required>
                            </div>
                        </div>
                    </div>

                    {{-- تنظیمات پیشرفته Rate --}}
                    <div class="collapse mt-3" id="rateSettingsCollapse">
                        <div class="p-3 rounded border bg-white">
                            <div class="row g-2 fs-11">
                                <div class="col-md-2">
                                    <label class="form-label mb-1">درصد ماده ۱۶ (%)</label>
                                    <input type="text" name="custom_rates[made16_percent]" id="r_made16_percent" class="form-control form-control-sm text-center" value="{{ $validated['custom_rates']['made16_percent'] ?? 4 }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label mb-1">نرخ جریمه ماده ۱۶</label>
                                    <input type="text" name="custom_rates[made16_rate]" id="r_made16_rate" class="form-control form-control-sm num-format text-center" value="{{ number_format($validated['custom_rates']['made16_rate'] ?? 74832) }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label mb-1">نرخ سوخت (تبصره ۱۴)</label>
                                    <input type="text" name="custom_rates[tabsare14]" id="r_tabsare14" class="form-control form-control-sm num-format text-center" value="{{ number_format($validated['custom_rates']['tabsare14'] ?? 4680) }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label mb-1">تابلو اول (میان‌بار)</label>
                                    <input type="text" name="custom_rates[avg_price_first_stock_board_mid]" id="r_fb_mid" class="form-control form-control-sm num-format text-center" value="{{ number_format($validated['custom_rates']['avg_price_first_stock_board_mid'] ?? 3580) }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label mb-1">تابلو اول (اوج‌بار)</label>
                                    <input type="text" name="custom_rates[avg_price_first_stock_board_peak]" id="r_fb_peak" class="form-control form-control-sm num-format text-center" value="{{ number_format($validated['custom_rates']['avg_price_first_stock_board_peak'] ?? 3582) }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label mb-1">تابلو اول (کم‌بار)</label>
                                    <input type="text" name="custom_rates[avg_price_first_stock_board_low]" id="r_fb_low" class="form-control form-control-sm num-format text-center" value="{{ number_format($validated['custom_rates']['avg_price_first_stock_board_low'] ?? 3580) }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- سکشن ۲ و ۳: مصرف مشترک و نرخ‌های پیشنهادی --}}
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
                                    <label class="form-label fs-12 fw-bold mb-1" style="color: var(--brand-green);">نرخ بار ثابت</label>
                                    <input type="text" name="offer_rates[flat]" class="form-control form-control-sm num-format text-center fw-bold"
                                           value="{{ isset($validated['offer_rates']['flat']) ? number_format($validated['offer_rates']['flat']) : '' }}">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label fs-12 fw-bold mb-1" style="color: var(--brand-brown);">نرخ تجدیدپذیر</label>
                                    <input type="text" name="offer_rates[renewable]" id="offer_rate_renewable" class="form-control form-control-sm num-format text-center fw-bold"
                                           value="{{ isset($validated['offer_rates']['renewable']) ? number_format($validated['offer_rates']['renewable']) : '' }}">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label fs-12 mb-1">بازه‌ای میان‌باری</label>
                                    <input type="text" name="offer_rates[mid]" class="form-control form-control-sm num-format text-center"
                                           value="{{ isset($validated['offer_rates']['mid']) ? number_format($validated['offer_rates']['mid']) : '' }}">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fs-12 mb-1">بازه‌ای اوج‌بار (و جمعه)</label>
                                    <input type="text" name="offer_rates[peak]" class="form-control form-control-sm num-format text-center"
                                           value="{{ isset($validated['offer_rates']['peak']) ? number_format($validated['offer_rates']['peak']) : '' }}">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fs-12 mb-1">بازه‌ای کم‌باری</label>
                                    <input type="text" name="offer_rates[low]" class="form-control form-control-sm num-format text-center"
                                           value="{{ isset($validated['offer_rates']['low']) ? number_format($validated['offer_rates']['low']) : '' }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- سکشن ۴: خریدهای اجباری قبلی و انتخاب برق تجدیدپذیر --}}
            <div class="pro-card mt-3">
                <div class="pro-card-header">
                    <h6 class="pro-card-title">۴. خریدهای اجباری قبلی و تنظیمات سناریوها</h6>
                    <button type="button" id="btn-add-existing-purchase" class="btn btn-sm btn-outline-secondary py-1 fs-12">
                        <i class="ri-add-line align-middle"></i> افزودن خرید قبلی
                    </button>
                </div>
                <div class="card-body p-3">
                    <div id="existing-purchases-container">
                        @if(!empty($validated['existing_purchases']))
                            @foreach($validated['existing_purchases'] as $idx => $ep)
                                @php
                                    $basePurchaseRate = (float) ($ep['rate'] ?? ($ep['mid_rate'] ?? 0));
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
                        {{-- انتخاب لحاظ کردن برق تجدیدپذیر در هر ۴ سناریو --}}
                        <div class="col-lg-5">
                            @php $renChecked = (bool) old('include_renewable', $validated['include_renewable'] ?? true); @endphp
                            <label class="renewable-toggle-box {{ $renChecked ? '' : 'is-off' }}" id="renewable-toggle-wrapper" for="chkIncludeRenewable">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="include_renewable" id="chkIncludeRenewable" value="1"
                                        {{ $renChecked ? 'checked' : '' }}>
                                </div>
                                <div>
                                    <span class="d-block fs-12.5 fw-bold text-dark">
                                        <i class="ri-leaf-line text-success align-middle me-1"></i> لحاظ کردن برق تجدیدپذیر (ماده ۱۶) در سناریوها
                                    </span>
                                    <small class="text-muted fs-11">در صورت فعال بودن، پوشش ماده ۱۶ در هر ۴ سناریو بررسی می‌شود</small>
                                </div>
                            </label>
                        </div>

                        <div class="col-lg-4">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="include_friday_in_flat" id="swFriday" value="1"
                                    {{ old('include_friday_in_flat', $validated['include_friday_in_flat'] ?? false) ? 'checked' : '' }}>
                                <label class="form-check-label fs-12 fw-semibold" for="swFriday">
                                    لحاظ کردن ساعات اوج جمعه در خرید بار ثابت (سناریو ۱، ۲ و ۴)
                                </label>
                            </div>
                        </div>

                        <div class="col-lg-3 text-end">
                            <button type="submit" class="btn btn-brand-green w-100 py-2 fw-bold fs-13 shadow-sm">
                                <i class="ri-git-branch-line align-middle me-1"></i> مقایسه ۴ سناریو
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    {{-- ======================================================================= --}}
    {{-- بخش نتایج مقایسه ۴ سناریو (نمای وب) --}}
    {{-- ======================================================================= --}}
    @if(isset($comparison))
        @php
            $baseline     = $comparison['baseline'];
            $scenarios    = $comparison['scenarios'];
            $bestKey      = $comparison['best_scenario_key'];
            $bestScenario = $bestKey ? ($scenarios[$bestKey] ?? null) : null;
            $hasRenewable = (bool) $comparison['include_renewable'];
            $periodTitle  = $period->month_name ?? $period->name;
            $maxOutflow   = max(1, (float) ($baseline['baseline_outflow'] ?? 1));
            foreach ($scenarios as $sc) {
                if ($sc['feasible']) {
                    $maxOutflow = max($maxOutflow, $sc['metrics']['optimal_total_outflow']);
                }
            }
        @endphp

        {{-- نوار خلاصه وضعیت در مرورگر --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 mb-3 rounded-3 border"
             style="background: var(--brand-green-light); border-color: #c3decb !important;">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="fw-bold fs-14" style="color: var(--brand-green);">{{ $customer->name }}</span>
                <span class="badge bg-white text-dark border">دوره: {{ $periodTitle }} {{ $period->year }}</span>
                <span class="badge bg-white text-dark border">مصرف کل: <span class="num-cell">{{ number_format($baseline['total_gross_kwh'] ?? 0) }}</span> kWh</span>
                <span class="badge {{ $hasRenewable ? 'bg-success' : 'bg-secondary' }} text-white px-2 py-1">
                    <i class="ri-leaf-line align-middle me-1"></i>
                    {{ $hasRenewable ? 'برق تجدیدپذیر: لحاظ شده' : 'برق تجدیدپذیر: بدون لحاظ' }}
                </span>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" id="btn-quick-toggle-renewable"
                        class="btn btn-sm {{ $hasRenewable ? 'btn-outline-secondary' : 'btn-outline-success' }} fw-bold bg-white">
                    <i class="ri-refresh-line align-middle me-1"></i>
                    {{ $hasRenewable ? 'مقایسه بدون برق تجدیدپذیر' : 'مقایسه با لحاظ برق تجدیدپذیر' }}
                </button>
            </div>
        </div>

        {{-- بنر معرفی اقتصادی‌ترین سناریو --}}
        @if($bestScenario)
            <div class="winner-banner shadow-sm mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="badge bg-warning text-dark fw-bold mb-1">پیشنهاد بهینه اقتصادی</span>
                    <h6 class="fw-bold mb-1 text-white">
                        <i class="ri-award-line align-middle me-1 text-warning"></i>
                        {{ $bestScenario['title'] }} کم‌هزینه‌ترین گزینه در این دوره است
                    </h6>
                    <span class="fs-12 text-white-50">
                        کاهش بهای تمام‌شده هر کیلووات‌ساعت از <strong class="text-white num-cell">{{ number_format($baseline['baseline_unit_cost']) }}</strong>
                        به <strong class="text-warning"><span class="num-cell">{{ number_format($bestScenario['metrics']['unit_cost_per_kwh']) }}</span> ریال/kWh</strong>
                    </span>
                </div>
                <div class="text-end">
                    <div class="fs-11 text-white-50">سود خالص نسبت به عدم خرید:</div>
                    <div class="fs-18 fw-bolder text-warning">
                        <span class="num-cell">+{{ number_format($bestScenario['metrics']['net_profit']) }}</span> ریال (<span class="num-cell">{{ $bestScenario['metrics']['profit_percent'] }}</span>٪)
                    </div>
                </div>
            </div>
        @endif

        {{-- ۱. کارت‌های مقایسه کنار هم ۴ سناریو --}}
        <div class="row g-3 mb-4">
            @foreach($scenarios as $key => $sc)
                <div class="col-xl-3 col-md-6 col-12">
                    <div class="scenario-card {{ $sc['is_best'] ? 'is-winner' : '' }} {{ !$sc['feasible'] ? 'is-infeasible' : '' }}"
                         @if($sc['feasible']) onclick="focusScenarioTab('{{ $key }}')" @endif>
                        <div>
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <span class="badge text-white" style="background-color: {{ $sc['badge_color'] }};">
                                    <i class="{{ $sc['icon'] }} align-middle me-1"></i> سناریو {{ $sc['number'] }}
                                </span>

                                @if($sc['feasible'])
                                    <span class="scenario-rank-badge {{ $sc['is_best'] ? 'rank-1' : 'rank-other' }}">
                                        @if($sc['is_best'])
                                            <i class="ri-trophy-line"></i> رتبه ۱ (بهینه‌ترین)
                                        @else
                                            رتبه {{ $sc['rank'] }}
                                        @endif
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger">غیرقابل اجرا</span>
                                @endif
                            </div>

                            <h6 class="fw-bold text-dark fs-13.5 mb-1">{{ $sc['short_title'] }}</h6>
                            <p class="text-muted fs-11 mb-3" style="line-height: 1.55;">{{ $sc['subtitle'] }}</p>

                            @if($sc['feasible'])
                                @php $m = $sc['metrics']; @endphp

                                <div class="p-2 rounded-3 mb-3 text-center" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                    <span class="text-muted fs-10 d-block">مجموع پرداختی (قبض + خرید + مالیات)</span>
                                    <strong class="fs-15 fw-bolder text-dark d-block my-1">
                                        <span class="num-cell">{{ number_format($m['optimal_total_outflow']) }}</span> <small class="fs-10 fw-normal">ریال</small>
                                    </strong>
                                    <span class="badge {{ $m['net_profit'] > 0 ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-dark' }} fs-11">
                                        نرخ موثر: <span class="num-cell">{{ number_format($m['unit_cost_per_kwh']) }}</span> ریال/kWh
                                    </span>
                                </div>

                                <div class="scenario-metric-row">
                                    <span class="text-muted">سود خالص دوره:</span>
                                    <strong class="{{ $m['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                        <span class="num-cell">{{ $m['net_profit'] > 0 ? '+' : '' }}{{ number_format($m['net_profit']) }}</span> ریال
                                    </strong>
                                </div>

                                <div class="scenario-metric-row">
                                    <span class="text-muted">توان بار ثابت:</span>
                                    <strong>
                                        @if($m['flat_power_kw'] > 0)
                                            <span class="num-cell">{{ number_format($m['flat_power_kw'], 1) }}</span> kW
                                        @else
                                            —
                                        @endif
                                    </strong>
                                </div>

                                <div class="scenario-metric-row">
                                    <span class="text-muted">حجم کل خرید جدید:</span>
                                    <strong><span class="num-cell">{{ number_format($m['total_new_kwh']) }}</span> kWh</strong>
                                </div>

                                <div class="scenario-metric-row">
                                    <span class="text-muted">تأمین از شبکه سراسری:</span>
                                    <strong class="{{ $m['unmet_grid_kwh'] == 0 ? 'text-success' : 'text-danger' }}">
                                        <span class="num-cell">{{ number_format($m['unmet_grid_kwh']) }}</span> kWh
                                    </strong>
                                </div>

                                <div class="scenario-metric-row">
                                    <span class="text-muted">مازاد عدم مصرف:</span>
                                    <strong class="text-secondary"><span class="num-cell">{{ number_format($m['unused_kwh']) }}</span> kWh</strong>
                                </div>
                            @else
                                <div class="alert alert-warning p-2 fs-11 mb-0" style="line-height: 1.65;">
                                    <i class="ri-error-warning-line align-middle me-1"></i>
                                    {{ $sc['error'] }}
                                </div>
                            @endif
                        </div>

                        @if($sc['feasible'])
                            <div class="pt-2 mt-2 border-top d-flex justify-content-between align-items-center fs-11">
                                <span class="text-muted">اختلاف با گزینه اول:</span>
                                @if($sc['is_best'])
                                    <strong class="text-success">کمترین هزینه (مبنا)</strong>
                                @else
                                    <strong class="text-danger"><span class="num-cell">+{{ number_format($sc['diff_from_best']) }}</span> ریال</strong>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- ۲. نمودار گرافیکی مقایسه ترکیب هزینه در ۴ سناریو --}}
        <div class="pro-card">
            <div class="pro-card-header">
                <h6 class="pro-card-title">مقایسه بصری مجموع هزینه‌ها (قبض برق + خرید جدید + خرید قبلی) در برابر حالت بدون خرید</h6>
                <div class="d-flex flex-wrap gap-3 fs-11">
                    <span><i class="ri-checkbox-blank-circle-fill align-middle me-1" style="color: var(--brand-brown);"></i> صورتحساب برق + ترانزیت</span>
                    <span><i class="ri-checkbox-blank-circle-fill align-middle me-1" style="color: var(--brand-green);"></i> خرید جدید (با مالیات)</span>
                    @if(($baseline['mandatory_cost'] ?? 0) > 0)
                        <span><i class="ri-checkbox-blank-circle-fill align-middle me-1" style="color: #64748b;"></i> خرید اجباری قبلی</span>
                    @endif
                </div>
            </div>
            <div class="card-body p-3">
                @php
                    $mandatoryCost = (float) ($baseline['mandatory_cost'] ?? 0);
                    $baseBillOnly  = max(0, (float) ($baseline['baseline_outflow'] ?? 0) - $mandatoryCost);
                    $baseBillPct   = round(($baseBillOnly / $maxOutflow) * 100, 1);
                    $mandPct       = round(($mandatoryCost / $maxOutflow) * 100, 1);
                @endphp

                <div class="mb-3">
                    <div class="d-flex justify-content-between fs-12 mb-1">
                        <strong class="text-secondary">مبنا: حالت بدون خرید جدید (تعرفه شبکه سراسری)</strong>
                        <span class="fw-bold text-danger">
                            <span class="num-cell">{{ number_format($baseline['baseline_outflow']) }}</span> ریال (<span class="num-cell">{{ number_format($baseline['baseline_unit_cost']) }}</span> ریال/kWh)
                        </span>
                    </div>
                    <div class="bar-track-compare">
                        @if($baseBillPct > 0)
                            <div class="d-flex align-items-center justify-content-center text-white fw-bold fs-11"
                                 style="width: {{ $baseBillPct }}%; background-color: var(--brand-brown);">
                                قبض ({{ $baseBillPct }}٪)
                            </div>
                        @endif
                        @if($mandPct > 0)
                            <div class="d-flex align-items-center justify-content-center text-white fw-bold fs-11"
                                 style="width: {{ $mandPct }}%; background-color: #64748b;">
                                خرید قبلی ({{ $mandPct }}٪)
                            </div>
                        @endif
                    </div>
                </div>

                @foreach($scenarios as $sc)
                    @if($sc['feasible'])
                        @php
                            $m        = $sc['metrics'];
                            $billPct  = round(($m['bill_plus_transit'] / $maxOutflow) * 100, 1);
                            $purchPct = round(($m['new_purchase_with_vat'] / $maxOutflow) * 100, 1);
                        @endphp
                        <div class="mb-3">
                            <div class="d-flex justify-content-between fs-12 mb-1">
                                <strong style="color: {{ $sc['is_best'] ? 'var(--brand-green)' : '#1e293b' }};">
                                    {{ $sc['title'] }}
                                    @if($sc['is_best'])
                                        <span class="badge bg-success ms-1 fs-10">اقتصادی‌ترین</span>
                                    @endif
                                </strong>
                                <span class="fw-bold {{ $sc['is_best'] ? 'text-success' : 'text-dark' }}">
                                    <span class="num-cell">{{ number_format($m['optimal_total_outflow']) }}</span> ریال (<span class="num-cell">{{ number_format($m['unit_cost_per_kwh']) }}</span> ریال/kWh)
                                </span>
                            </div>
                            <div class="bar-track-compare">
                                @if($billPct > 0)
                                    <div class="d-flex align-items-center justify-content-center text-white fw-bold fs-11"
                                         style="width: {{ $billPct }}%; background-color: var(--brand-brown);">
                                        قبض ({{ $billPct }}٪)
                                    </div>
                                @endif
                                @if($purchPct > 0)
                                    <div class="d-flex align-items-center justify-content-center text-white fw-bold fs-11"
                                         style="width: {{ $purchPct }}%; background-color: var(--brand-green);">
                                        خرید جدید ({{ $purchPct }}٪)
                                    </div>
                                @endif
                                @if($mandPct > 0)
                                    <div class="d-flex align-items-center justify-content-center text-white fw-bold fs-11"
                                         style="width: {{ $mandPct }}%; background-color: #64748b;">
                                        قبلی ({{ $mandPct }}٪)
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- ۳. جدول ماتریسی مقایسه دقیق ۴ سناریو --}}
        <div class="pro-card">
            <div class="pro-card-header">
                <h6 class="pro-card-title">جدول ماتریسی مقایسه فنی و مالی ۴ سناریو</h6>
                <span class="text-muted fs-11">تمام مبالغ به ریال و انرژی به کیلووات‌ساعت (kWh) است</span>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-compare align-middle text-center mb-0">
                    <thead>
                    <tr>
                        <th class="text-start ps-3" style="min-width: 220px;">شاخص مقایسه</th>
                        @foreach($scenarios as $sc)
                            <th class="{{ $sc['is_best'] ? 'th-winner' : '' }}" style="min-width: 175px;">
                                {{ $sc['short_title'] }}
                                @if($sc['is_best'])
                                    <span class="d-block text-warning fs-10 mt-1">★ اقتصادی‌ترین گزینه</span>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                    </thead>
                    <tbody>
                    @php
                        $matrixRows = [
                            ['label' => 'توان پایه بار ثابت (kW)',               'key' => 'flat_power_kw',          'decimals' => 1, 'unit' => ' kW'],
                            ['label' => 'خرید برق تجدیدپذیر — ماده ۱۶ (kWh)',     'key' => 'renewable_kwh',          'decimals' => 0, 'unit' => ''],
                            ['label' => 'خرید بار ثابت (kWh)',                    'key' => 'flat_kwh',               'decimals' => 0, 'unit' => ''],
                            ['label' => 'خرید بار بازه‌ای (kWh)',                  'key' => 'slot_kwh',               'decimals' => 0, 'unit' => ''],
                            ['label' => 'مجموع حجم خرید جدید (kWh)',              'key' => 'total_new_kwh',          'decimals' => 0, 'unit' => '', 'bold' => true],
                            ['label' => 'میزان تأمین از شبکه سراسری (kWh)',       'key' => 'unmet_grid_kwh',         'decimals' => 0, 'unit' => '', 'highlight_zero' => true],
                            ['label' => 'مازاد خرید / عدم مصرف (kWh)',            'key' => 'unused_kwh',             'decimals' => 0, 'unit' => ''],
                            ['label' => 'بستانکاری ۷۵٪ بازخرید عدم مصرف (ریال)',  'key' => 'refund_credit',          'decimals' => 0, 'unit' => ''],
                            ['label' => 'هزینه خریدهای جدید با مالیات (ریال)',     'key' => 'new_purchase_with_vat',  'decimals' => 0, 'unit' => ''],
                            ['label' => 'مبلغ قبض برق + ترانزیت شبیه‌سازی (ریال)', 'key' => 'bill_plus_transit',      'decimals' => 0, 'unit' => ''],
                            ['label' => 'مجموع کل پرداختی مشترک (ریال)',          'key' => 'optimal_total_outflow',  'decimals' => 0, 'unit' => '', 'bold' => true, 'bg' => '#f8fafc'],
                            ['label' => 'سود خالص نسبت به عدم خرید (ریال)',       'key' => 'net_profit',             'decimals' => 0, 'unit' => '', 'profit' => true],
                            ['label' => 'درصد کاهش هزینه کل (٪)',                  'key' => 'profit_percent',         'decimals' => 1, 'unit' => '٪', 'profit' => true],
                            ['label' => 'بهای تمام‌شده هر کیلووات‌ساعت (ریال/kWh)', 'key' => 'unit_cost_per_kwh',      'decimals' => 0, 'unit' => ' ریال', 'bold' => true, 'bg' => '#eef5f0'],
                        ];
                    @endphp

                    @foreach($matrixRows as $mRow)
                        <tr style="{{ !empty($mRow['bg']) ? 'background-color: ' . $mRow['bg'] . ';' : '' }}">
                            <td class="text-start ps-3 {{ !empty($mRow['bold']) ? 'fw-bold text-dark' : '' }}">
                                {{ $mRow['label'] }}
                            </td>

                            @foreach($scenarios as $sc)
                                <td class="{{ $sc['is_best'] ? 'col-winner-cell' : '' }}">
                                    @if($sc['feasible'])
                                        @php
                                            $val = $sc['metrics'][$mRow['key']] ?? 0;
                                            $textClass = '';
                                            if (!empty($mRow['profit'])) {
                                                $textClass = $val > 0 ? 'text-success fw-bold' : ($val < 0 ? 'text-danger fw-bold' : '');
                                            } elseif (!empty($mRow['highlight_zero'])) {
                                                $textClass = $val == 0 ? 'text-success fw-bold' : 'text-danger';
                                            } elseif (!empty($mRow['bold'])) {
                                                $textClass = 'fw-bold text-dark';
                                            }
                                        @endphp
                                        <span class="{{ $textClass }}">
                                            <span class="num-cell">{{ (!empty($mRow['profit']) && $val > 0) ? '+' : '' }}{{ number_format($val, $mRow['decimals']) }}</span>{{ $mRow['unit'] }}
                                        </span>
                                    @else
                                        <span class="text-muted fs-11">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ۴. جزئیات بازه به بازه هر سناریو در تب‌های مجزا --}}
        <div class="pro-card" id="section-slot-details">
            <div class="pro-card-header">
                <h6 class="pro-card-title">جزئیات موازنه مصرف و خرید به تفکیک بازه‌های زمانی در هر سناریو</h6>
                <span class="text-muted fs-11">برای تغییر سناریو، روی عنوان سناریو یا کارت بالای صفحه کلیک کنید</span>
            </div>
            <div class="card-body p-3">
                <ul class="nav nav-pills scenario-pills gap-2 mb-3" role="tablist">
                    @foreach($scenarios as $key => $sc)
                        <li class="nav-item" role="presentation">
                            <button class="nav-link {{ ($bestKey ?? 'base_flat') === $key ? 'active' : '' }}"
                                    id="btn-tab-sc-{{ $key }}"
                                    data-bs-toggle="tab" data-bs-target="#pane-sc-{{ $key }}" type="button" role="tab">
                                {{ $sc['short_title'] }}
                                @if($sc['is_best'])
                                    <span class="badge bg-warning text-dark ms-1">بهترین</span>
                                @endif
                            </button>
                        </li>
                    @endforeach
                </ul>

                <div class="tab-content">
                    @foreach($scenarios as $key => $sc)
                        <div class="tab-pane fade {{ ($bestKey ?? 'base_flat') === $key ? 'show active' : '' }}" id="pane-sc-{{ $key }}" role="tabpanel">
                            @if($sc['feasible'])
                                @php $sbCollection = collect($sc['result']['slot_balance']); @endphp
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover table-slot-balance text-center align-middle mb-0">
                                        <thead>
                                        <tr>
                                            <th>بازه زمانی</th>
                                            <th>ساعات دوره</th>
                                            <th>مصرف کل (kWh)</th>
                                            <th>خرید قبلی (kWh)</th>
                                            <th>خرید تجدیدپذیر (kWh)</th>
                                            <th>خرید بار ثابت (kWh)</th>
                                            <th>خرید بازه‌ای (kWh)</th>
                                            <th>تأمین از شبکه (kWh)</th>
                                            <th>مازاد عدم مصرف (kWh)</th>
                                            <th>بستانکاری ۷۵٪ (ریال)</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($sbCollection as $sbRow)
                                            <tr>
                                                <td class="fw-bold text-dark">{{ $sbRow['label'] }}</td>
                                                <td class="num-cell text-muted">{{ $sbRow['hours'] }}</td>
                                                <td class="num-cell fw-bold">{{ number_format($sbRow['gross_consumption']) }}</td>
                                                <td class="num-cell">{{ number_format($sbRow['existing_kwh']) }}</td>
                                                <td class="num-cell text-success">{{ number_format($sbRow['renewable_kwh']) }}</td>
                                                <td class="num-cell" style="color: var(--brand-brown);">{{ number_format($sbRow['flat_kwh']) }}</td>
                                                <td class="num-cell text-primary">{{ number_format($sbRow['slot_kwh']) }}</td>
                                                <td class="num-cell {{ $sbRow['unmet_grid_kwh'] == 0 ? 'text-success fw-bold' : 'text-danger fw-bold' }}">
                                                    {{ number_format($sbRow['unmet_grid_kwh']) }}
                                                </td>
                                                <td class="num-cell">{{ number_format($sbRow['unused_kwh']) }}</td>
                                                <td class="num-cell text-success fw-bold">{{ number_format($sbRow['refund_credit']) }}</td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                        <tfoot>
                                        <tr>
                                            <td>جمع کل دوره</td>
                                            <td class="num-cell">{{ number_format($sbCollection->sum('hours')) }}</td>
                                            <td class="num-cell">{{ number_format($sbCollection->sum('gross_consumption')) }}</td>
                                            <td class="num-cell">{{ number_format($sbCollection->sum('existing_kwh')) }}</td>
                                            <td class="num-cell">{{ number_format($sbCollection->sum('renewable_kwh')) }}</td>
                                            <td class="num-cell">{{ number_format($sbCollection->sum('flat_kwh')) }}</td>
                                            <td class="num-cell">{{ number_format($sbCollection->sum('slot_kwh')) }}</td>
                                            <td class="num-cell {{ $sbCollection->sum('unmet_grid_kwh') == 0 ? 'text-success' : 'text-danger' }}">
                                                {{ number_format($sbCollection->sum('unmet_grid_kwh')) }}
                                            </td>
                                            <td class="num-cell">{{ number_format($sbCollection->sum('unused_kwh')) }}</td>
                                            <td class="num-cell">{{ number_format($sbCollection->sum('refund_credit')) }}</td>
                                        </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            @else
                                <div class="alert alert-warning mb-0 fs-12">{{ $sc['error'] }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ======================================================================= --}}
        {{-- برگه اختصاصی پیش‌نمایش و چاپ A4 (مستقل از قالب ادمین) --}}
        {{-- ======================================================================= --}}
        <div id="compare-a4-overlay">
            <div class="a4-top-bar">
                <div class="d-flex flex-wrap align-items-center gap-3 fs-12">
                    <strong style="color: #86efac;">پیش‌نمایش رسمی گزارش مقایسه ۴ سناریو (A4)</strong>
                    <label class="d-inline-flex align-items-center gap-1 m-0" style="cursor: pointer;">
                        <input type="checkbox" id="chk-print-page-2" checked onchange="syncCompareA4Pages()" style="accent-color: #10b981;">
                        <span>شامل صفحه ۲ (جزئیات بازه به بازه سناریوها)</span>
                    </label>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" onclick="window.print()" class="btn btn-sm btn-success fw-bold px-3">
                        <i class="ri-printer-line align-middle me-1"></i> چاپ / ذخیره PDF
                    </button>
                    <button type="button" onclick="closeCompareA4Preview()" class="btn btn-sm btn-light fw-bold px-3">
                        بستن پیش‌نمایش
                    </button>
                </div>
            </div>

            {{-- صفحه ۱ چاپی: کارت‌های ۴ سناریو + جدول ماتریسی مقایسه --}}
            <section class="a4-sheet" id="a4-compare-page-1">
                <div>
                    <div class="a4-header">
                        <div class="a4-brand">
                            <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="اُرسان">
                            <div>
                                <strong style="font-size: 13px; color: var(--brand-green); display: block;">کاوشگران انرژی اُرسان</strong>
                                <span style="font-size: 8.5px; color: var(--brand-brown); font-weight: 700;">سامانه تخصصی پایش، ممیزی و بهینه‌سازی خرید برق صنعتی</span>
                            </div>
                        </div>
                        <div style="text-align: center;">
                            <strong style="font-size: 13.5px; color: var(--brand-green); display: block;">گزارش مقایسه جامع ۴ سناریوی تأمین و خرید برق</strong>
                            <span style="font-size: 9px; color: #475569;">دوره {{ $periodTitle }} {{ $period->year }}</span>
                        </div>
                        <div style="text-align: left; font-size: 8.5px; color: #475569;">
                            <div><strong>تاریخ گزارش:</strong> {{ now()->format('Y/m/d') }}</div>
                            <div><strong>تجدیدپذیر (ماده ۱۶):</strong> {{ $hasRenewable ? 'لحاظ شده' : 'بدون لحاظ' }}</div>
                            <div class="a4-page-counter"></div>
                        </div>
                    </div>

                    @include('procurement.partials.advisory-notice', ['forPrint' => true])

                    <div class="a4-meta-box">
                        <div><strong>نام مشترک:</strong> {{ $customer->name }}</div>
                        <div><strong>مصرف کل دوره:</strong> <span class="num-cell">{{ number_format($baseline['total_gross_kwh'] ?? 0) }}</span> kWh</div>
                        <div><strong>هزینه مبنای بدون خرید:</strong> <span class="num-cell">{{ number_format($baseline['baseline_outflow'] ?? 0) }}</span> ریال</div>
                        <div><strong>نرخ مبنای بدون خرید:</strong> <span class="num-cell">{{ number_format($baseline['baseline_unit_cost'] ?? 0) }}</span> ریال/kWh</div>
                    </div>

                    @if($bestScenario)
                        <div class="a4-winner-box">
                            <div>
                                <strong style="color: var(--brand-green); font-size: 10px;">
                                    ★ گزینه پیشنهادی بهینه: {{ $bestScenario['title'] }}
                                </strong>
                                <div style="font-size: 8.8px; color: #334155;">
                                    کاهش نرخ تمام‌شده هر kWh از <strong class="num-cell">{{ number_format($baseline['baseline_unit_cost']) }}</strong>
                                    به <strong class="num-cell">{{ number_format($bestScenario['metrics']['unit_cost_per_kwh']) }}</strong> ریال
                                </div>
                            </div>
                            <div style="text-align: left;">
                                <span style="font-size: 8.5px; color: #64748b; display: block;">سود خالص نسبت به عدم خرید:</span>
                                <strong style="color: #15803d; font-size: 11px;">
                                    <span class="num-cell">+{{ number_format($bestScenario['metrics']['net_profit']) }}</span> ریال (<span class="num-cell">{{ $bestScenario['metrics']['profit_percent'] }}</span>٪)
                                </strong>
                            </div>
                        </div>
                    @endif

                    {{-- کارت‌های ۲×۲ سناریوها --}}
                    <div class="a4-cards-2x2">
                        @foreach($scenarios as $sc)
                            <div class="a4-sc-card {{ $sc['is_best'] ? 'winner' : '' }}">
                                <div class="a4-sc-head">
                                    <strong style="font-size: 9.8px; color: {{ $sc['is_best'] ? 'var(--brand-green)' : '#0f172a' }};">
                                        {{ $sc['title'] }}
                                    </strong>
                                    <span style="font-size: 8.2px; font-weight: 800; color: {{ $sc['is_best'] ? 'var(--brand-green)' : '#64748b' }};">
                                        {{ $sc['feasible'] ? ($sc['is_best'] ? 'رتبه ۱ (اقتصادی‌ترین)' : 'رتبه ' . $sc['rank']) : 'غیرقابل اجرا' }}
                                    </span>
                                </div>
                                @if($sc['feasible'])
                                    @php $m = $sc['metrics']; @endphp
                                    <div class="a4-sc-grid">
                                        <div>کل پرداختی: <strong class="num-cell">{{ number_format($m['optimal_total_outflow']) }}</strong> ریال</div>
                                        <div>نرخ موثر: <strong class="num-cell">{{ number_format($m['unit_cost_per_kwh']) }}</strong> ریال/kWh</div>
                                        <div>سود خالص: <strong style="color: #15803d;" class="num-cell">+{{ number_format($m['net_profit']) }}</strong> ریال</div>
                                        <div>توان بار ثابت: <strong>{{ $m['flat_power_kw'] > 0 ? number_format($m['flat_power_kw'], 1) . ' kW' : '—' }}</strong></div>
                                        <div>خرید جدید: <strong class="num-cell">{{ number_format($m['total_new_kwh']) }}</strong> kWh</div>
                                        <div>تأمین از شبکه: <strong class="num-cell">{{ number_format($m['unmet_grid_kwh']) }}</strong> kWh</div>
                                    </div>
                                @else
                                    <div style="font-size: 8.3px; color: #b45309;">{{ $sc['error'] }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="a4-section-bar">
                        <span>جدول ماتریسی مقایسه فنی و مالی ۴ سناریو</span>
                        <span style="font-size: 8px; font-weight: 500;">مبالغ به ریال | انرژی به kWh</span>
                    </div>

                    <table class="a4-table">
                        <thead>
                        <tr>
                            <th style="text-align: right; width: 32%;">شاخص مقایسه</th>
                            @foreach($scenarios as $sc)
                                <th style="width: 17%;">{{ $sc['short_title'] }}</th>
                            @endforeach
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($matrixRows as $mRow)
                            <tr>
                                <td style="text-align: right; {{ !empty($mRow['bold']) ? 'font-weight: 700;' : '' }}">{{ $mRow['label'] }}</td>
                                @foreach($scenarios as $sc)
                                    <td class="{{ $sc['is_best'] ? 'winner-col' : '' }}">
                                        @if($sc['feasible'])
                                            @php $val = $sc['metrics'][$mRow['key']] ?? 0; @endphp
                                            <span class="num-cell">{{ (!empty($mRow['profit']) && $val > 0) ? '+' : '' }}{{ number_format($val, $mRow['decimals']) }}</span>{{ $mRow['unit'] }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div>
                    <div class="a4-signs">
                        <div class="a4-sign-box">
                            <strong>تهیه و تحلیل سبد انرژی</strong>
                            <span>کارشناس بازار برق و بهینه‌سازی خرید</span>
                        </div>
                        <div class="a4-sign-box">
                            <strong>تأیید مدیریت انرژی / فنی</strong>
                            <span>واحد مهندسی و بهره‌برداری</span>
                        </div>
                        <div class="a4-sign-box">
                            <strong>تصویب و دستور خرید</strong>
                            <span>مدیرعامل / معاونت مالی و بازرگانی</span>
                        </div>
                    </div>
                    <div class="a4-footer">
                        <span>سامانه پایش، ممیزی و بهینه‌سازی خرید انرژی — کاوشگران انرژی اُرسان</span>
                        <span class="a4-page-counter-footer"></span>
                    </div>
                </div>
            </section>

            {{-- صفحه ۲ چاپی: جزئیات موازنه مصرف و خرید در ۴ سناریو --}}
            <section class="a4-sheet" id="a4-compare-page-2">
                <div>
                    <div class="a4-header">
                        <div class="a4-brand">
                            <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="اُرسان">
                            <div>
                                <strong style="font-size: 13px; color: var(--brand-green); display: block;">کاوشگران انرژی اُرسان</strong>
                                <span style="font-size: 8.5px; color: var(--brand-brown); font-weight: 700;">پیوست محاسباتی: تراز انرژی و بازخرید عدم مصرف در هر سناریو</span>
                            </div>
                        </div>
                        <div style="text-align: center;">
                            <strong style="font-size: 13px; color: var(--brand-green); display: block;">جزئیات موازنه بازه‌های زمانی در ۴ سناریو</strong>
                            <span style="font-size: 9px; color: #475569;">{{ $customer->name }} | دوره {{ $periodTitle }} {{ $period->year }}</span>
                        </div>
                        <div style="text-align: left; font-size: 8.5px; color: #475569;">
                            <div><strong>تاریخ گزارش:</strong> {{ now()->format('Y/m/d') }}</div>
                            <div class="a4-page-counter"></div>
                        </div>
                    </div>

                    @foreach($scenarios as $sc)
                        <div class="a4-section-bar {{ $loop->even ? 'brown' : '' }}">
                            <span>{{ $sc['title'] }}</span>
                            <span style="font-size: 8px;">
                                {{ $sc['feasible'] ? ('بهای تمام‌شده: ' . number_format($sc['metrics']['unit_cost_per_kwh']) . ' ریال/kWh') : 'غیرقابل اجرا' }}
                            </span>
                        </div>

                        @if($sc['feasible'])
                            @php $sbCol = collect($sc['result']['slot_balance']); @endphp
                            <table class="a4-table {{ $loop->even ? 'brown' : '' }}">
                                <thead>
                                <tr>
                                    <th>بازه</th>
                                    <th>ساعات</th>
                                    <th>مصرف کل</th>
                                    <th>خرید قبلی</th>
                                    <th>تجدیدپذیر</th>
                                    <th>بار ثابت</th>
                                    <th>بار بازه‌ای</th>
                                    <th>تأمین شبکه</th>
                                    <th>عدم مصرف</th>
                                    <th>بستانکاری ۷۵٪ (ریال)</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($sbCol as $sbRow)
                                    <tr>
                                        <td><strong>{{ $sbRow['label'] }}</strong></td>
                                        <td class="num-cell">{{ $sbRow['hours'] }}</td>
                                        <td class="num-cell">{{ number_format($sbRow['gross_consumption']) }}</td>
                                        <td class="num-cell">{{ number_format($sbRow['existing_kwh']) }}</td>
                                        <td class="num-cell">{{ number_format($sbRow['renewable_kwh']) }}</td>
                                        <td class="num-cell">{{ number_format($sbRow['flat_kwh']) }}</td>
                                        <td class="num-cell">{{ number_format($sbRow['slot_kwh']) }}</td>
                                        <td class="num-cell">{{ number_format($sbRow['unmet_grid_kwh']) }}</td>
                                        <td class="num-cell">{{ number_format($sbRow['unused_kwh']) }}</td>
                                        <td class="num-cell">{{ number_format($sbRow['refund_credit']) }}</td>
                                    </tr>
                                @endforeach
                                <tr style="background-color: #eef5f0; font-weight: 800;">
                                    <td>جمع</td>
                                    <td class="num-cell">{{ number_format($sbCol->sum('hours')) }}</td>
                                    <td class="num-cell">{{ number_format($sbCol->sum('gross_consumption')) }}</td>
                                    <td class="num-cell">{{ number_format($sbCol->sum('existing_kwh')) }}</td>
                                    <td class="num-cell">{{ number_format($sbCol->sum('renewable_kwh')) }}</td>
                                    <td class="num-cell">{{ number_format($sbCol->sum('flat_kwh')) }}</td>
                                    <td class="num-cell">{{ number_format($sbCol->sum('slot_kwh')) }}</td>
                                    <td class="num-cell">{{ number_format($sbCol->sum('unmet_grid_kwh')) }}</td>
                                    <td class="num-cell">{{ number_format($sbCol->sum('unused_kwh')) }}</td>
                                    <td class="num-cell">{{ number_format($sbCol->sum('refund_credit')) }}</td>
                                </tr>
                                </tbody>
                            </table>
                        @else
                            <div style="border: 1px dashed #cbd5e1; padding: 5px 8px; border-radius: 5px; font-size: 8.5px; color: #b45309; margin-bottom: 6px;">
                                {{ $sc['error'] }}
                            </div>
                        @endif
                    @endforeach
                </div>

                <div class="a4-footer">
                    <span>سامانه پایش، ممیزی و بهینه‌سازی خرید انرژی — کاوشگران انرژی اُرسان</span>
                    <span class="a4-page-counter-footer"></span>
                </div>
            </section>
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
            for (let i = 0; i < fa.length; i++) s = s.replaceAll(fa[i], en[i]);
            return s;
        }

        function removeCommas(str) {
            return faToEn(str).replace(/,/g, '').trim();
        }

        function addCommas(nStr) {
            if (nStr === null || nStr === undefined || nStr === '') return '';
            let clean = removeCommas(nStr).replace(/[^0-9.]/g, '');
            if (!clean) return '';
            let parts = clean.split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            return parts.length > 1 ? parts[0] + '.' + parts.slice(1).join('') : parts[0];
        }

        function focusScenarioTab(scenarioKey) {
            const tabBtn = document.getElementById('btn-tab-sc-' + scenarioKey);
            const sectionEl = document.getElementById('section-slot-details');
            if (tabBtn && typeof bootstrap !== 'undefined') {
                bootstrap.Tab.getOrCreateInstance(tabBtn).show();
            }
            if (sectionEl) {
                sectionEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        function syncCompareA4Pages() {
            const chk2 = document.getElementById('chk-print-page-2');
            const p1 = document.getElementById('a4-compare-page-1');
            const p2 = document.getElementById('a4-compare-page-2');
            if (!p1 || !p2) return;

            if (chk2 && !chk2.checked) {
                p2.classList.add('is-excluded');
            } else {
                p2.classList.remove('is-excluded');
            }

            const visible = [p1, p2].filter(el => !el.classList.contains('is-excluded'));
            visible.forEach((el, idx) => {
                el.classList.toggle('is-last-visible', idx === visible.length - 1);
                const text = `صفحه ${(idx + 1).toLocaleString('fa-IR')} از ${visible.length.toLocaleString('fa-IR')}`;
                const h = el.querySelector('.a4-page-counter');
                const f = el.querySelector('.a4-page-counter-footer');
                if (h) h.textContent = text;
                if (f) f.textContent = text;
            });
        }

        function openCompareA4Preview() {
            const overlay = document.getElementById('compare-a4-overlay');
            if (overlay) {
                syncCompareA4Pages();
                overlay.classList.add('is-open');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeCompareA4Preview() {
            const overlay = document.getElementById('compare-a4-overlay');
            if (overlay) {
                overlay.classList.remove('is-open');
                document.body.style.overflow = '';
            }
        }

        function printCompareA4() {
            syncCompareA4Pages();
            window.print();
        }

        document.addEventListener('DOMContentLoaded', function () {
            // انتقال برگه چاپی A4 به انتهای body برای جلوگیری از تداخل با استایل سایدبار قالب
            const a4Overlay = document.getElementById('compare-a4-overlay');
            if (a4Overlay) {
                document.body.appendChild(a4Overlay);
                syncCompareA4Pages();
            }

            if (typeof jQuery === 'undefined') return;
            const $ = jQuery;

            if ($.fn.select2) {
                $('.select2').select2({ placeholder: 'جستجو و انتخاب مشترک...', width: '100%', dir: 'rtl' });
            }

            $(document).on('input', '.num-format', function () {
                $(this).val(addCommas($(this).val()));
            });

            function checkDailyHoursSum() {
                let m = parseFloat(faToEn($('#daily_mid').val())) || 0;
                let p = parseFloat(faToEn($('#daily_peak').val())) || 0;
                let l = parseFloat(faToEn($('#daily_low').val())) || 0;
                let sum = Number((m + p + l).toFixed(2));
                $('#daily-hours-badge')
                    .text(`مجموع: ${sum} ساعت`)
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

            function syncRenewableToggleUI() {
                const isChecked = $('#chkIncludeRenewable').is(':checked');
                $('#renewable-toggle-wrapper').toggleClass('is-off', !isChecked);
                $('#offer_rate_renewable').prop('required', isChecked);
            }
            $('#chkIncludeRenewable').on('change', syncRenewableToggleUI);
            syncRenewableToggleUI();

            $('#btn-quick-toggle-renewable').on('click', function () {
                const $chk = $('#chkIncludeRenewable');
                $chk.prop('checked', !$chk.is(':checked'));
                syncRenewableToggleUI();
                $('#compare-form').trigger('submit');
            });

            let existingPurchaseIndex = $('#existing-purchases-container .existing-purchase-row').length;
            function buildExistingPurchaseRow(index, data = {}) {
                let optionsHtml = '';
                Object.keys(purchaseTypes).forEach(typeId => {
                    let selected = String(data.type ?? 1) === String(typeId) ? 'selected' : '';
                    optionsHtml += `<option value="${typeId}" ${selected}>${purchaseTypes[typeId]}</option>`;
                });
                const baseRate = data.rate ?? 0;
                return `
<div class="row g-2 align-items-end mb-2 pb-2 border-bottom existing-purchase-row" data-index="${index}">
    <input type="hidden" name="existing_purchases[${index}][mid_rate]" class="slot-rate-hidden" value="${data.mid_rate ?? baseRate}">
    <input type="hidden" name="existing_purchases[${index}][peak_rate]" class="slot-rate-hidden" value="${data.peak_rate ?? baseRate}">
    <input type="hidden" name="existing_purchases[${index}][low_rate]" class="slot-rate-hidden" value="${data.low_rate ?? baseRate}">
    <input type="hidden" name="existing_purchases[${index}][friday_rate]" class="slot-rate-hidden" value="${data.friday_rate ?? baseRate}">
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
        <button type="button" class="btn btn-sm btn-outline-danger w-100 btn-remove-existing"><i class="ri-delete-bin-line"></i></button>
    </div>
</div>`;
            }

            $(document).on('input', '.existing-base-rate', function () {
                $(this).closest('.existing-purchase-row').find('.slot-rate-hidden').val(removeCommas($(this).val()));
            });

            $('#btn-add-existing-purchase').on('click', function () {
                $('#existing-purchases-container').append(buildExistingPurchaseRow(existingPurchaseIndex++));
            });

            $(document).on('click', '.btn-remove-existing', function () {
                $(this).closest('.existing-purchase-row').remove();
            });

            $('#customer_id').on('change', function () {
                let demand = $(this).find('option:selected').data('demand');
                $('#contract_power').val(demand !== undefined && demand !== '' ? addCommas(demand) : '');
            });

            let setupRequest = null;
            $('#customer_id, #period_id').on('change', function () {
                let customerId = $('#customer_id').val();
                let periodId   = $('#period_id').val();
                if (!customerId || !periodId) return;

                if (setupRequest && setupRequest.readyState !== 4) setupRequest.abort();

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

            $('#compare-form').on('submit', function () {
                $(this).find('input[type="text"], input[type="number"]').each(function () {
                    let val = $(this).val();
                    if (val !== '') {
                        $(this).val($(this).hasClass('num-format') ? removeCommas(val) : faToEn(val).trim());
                    }
                });

                const $submitBtn = $(this).find('button[type="submit"]');
                $submitBtn.prop('disabled', true).html('<i class="ri-loader-4-line ri-spin align-middle me-1"></i> در حال مقایسه سناریوها...');
            });
        });
    </script>
@endsection
