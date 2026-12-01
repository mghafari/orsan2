<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>چاپ گزارش تحلیلی روند دوره‌ای انرژی - {{ $customer->name ?? '' }}</title>

    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet" type="text/css" />
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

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

        $hasData   = isset($report) && $report->hasData();
        $summary   = $hasData ? $report->summary : [];
        $extremes  = $hasData ? $report->extremes : [];
        $charts    = $hasData ? $report->charts : [];

        $fromLabel = $hasData ? ($report->fromPeriod?->name ?? ($report->fromPeriod?->month_name . ' ' . $report->fromPeriod?->year)) : '-';
        $toLabel   = $hasData ? ($report->toPeriod?->name ?? ($report->toPeriod?->month_name . ' ' . $report->toPeriod?->year)) : '-';
        $printDate = to_fa(now()->format('Y/m/d - H:i'));
    @endphp

    <style>
        :root {
            --orsan-green: #143d2b;
            --orsan-green-soft: #e8f5e9;
            --orsan-brown: #4e342e;
            --orsan-brown-soft: #efebe9;
            --orsan-gold: #c5a059;
            --border-color: #cbd5e1;
            --text-main: #0f172a;
            --text-muted: #475569;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Vazirmatn', Tahoma, sans-serif;
            background-color: #cbd5e1;
            color: var(--text-main);
            font-size: 10.5px;
            line-height: 1.45;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .num-ltr {
            direction: ltr;
            unicode-bidi: isolate;
            display: inline-block;
            font-variant-numeric: tabular-nums;
        }

        /* نوار باریک انتخاب تب‌ها در بالای صفحه (مخفی در چاپ) */
        .slim-toolbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: #0f241b;
            color: #f8fafc;
            padding: 7px 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            border-bottom: 2px solid var(--orsan-gold);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.25);
        }

        .toolbar-tabs {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            font-size: 11.5px;
        }

        .toolbar-title {
            color: #6ee7b7;
            font-weight: 800;
            margin-left: 4px;
        }

        .tab-check {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: rgba(255, 255, 255, 0.08);
            padding: 3px 9px;
            border-radius: 5px;
            cursor: pointer;
            user-select: none;
            border: 1px solid rgba(255, 255, 255, 0.12);
            transition: background 0.15s ease;
        }

        .tab-check:hover {
            background: rgba(255, 255, 255, 0.16);
        }

        .tab-check input[type="checkbox"] {
            accent-color: #10b981;
            width: 14px;
            height: 14px;
            cursor: pointer;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .btn {
            border: none;
            padding: 5px 13px;
            border-radius: 5px;
            font-family: inherit;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-select-all {
            background: rgba(255, 255, 255, 0.14);
            color: #e2e8f0;
        }

        .btn-print {
            background: #10b981;
            color: #ffffff;
        }

        .btn-close {
            background: #4e342e;
            color: #ffffff;
        }

        /* کانتینر هر صفحه A4 افقی (هر تب در یک صفحه) */
        .print-page {
            width: 297mm;
            min-height: 204mm;
            margin: 14px auto;
            background: #ffffff;
            padding: 8mm 10mm;
            box-shadow: 0 6px 22px rgba(0, 0, 0, 0.14);
            border-radius: 3px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .print-page.is-excluded {
            display: none !important;
        }

        /* سربرگ استاندارد هر صفحه */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--orsan-green);
            padding-bottom: 6px;
            margin-bottom: 9px;
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-brand img {
            height: 38px;
            width: auto;
            object-fit: contain;
        }

        .header-titles h1 {
            font-size: 13.5px;
            font-weight: 800;
            color: var(--orsan-green);
            margin-bottom: 2px;
        }

        .header-titles .sub-info {
            font-size: 10.5px;
            color: var(--orsan-brown);
            font-weight: 600;
        }

        .header-badge-box {
            text-align: left;
            background: var(--orsan-brown-soft);
            border: 1px solid #d7ccc8;
            border-right: 3.5px solid var(--orsan-brown);
            border-radius: 5px;
            padding: 4px 10px;
            font-size: 9.5px;
        }

        .header-badge-box .tab-tag {
            display: inline-block;
            background: var(--orsan-green);
            color: #fff;
            font-weight: 700;
            padding: 1px 8px;
            border-radius: 4px;
            margin-bottom: 2px;
            font-size: 10px;
        }

        .section-heading {
            font-size: 11px;
            font-weight: 800;
            color: var(--orsan-green);
            background: var(--orsan-green-soft);
            border-right: 3.5px solid var(--orsan-green);
            padding: 4px 10px;
            margin: 6px 0;
            border-radius: 4px 0 0 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-heading.brown {
            color: var(--orsan-brown);
            background: var(--orsan-brown-soft);
            border-right-color: var(--orsan-brown);
        }

        /* شبکه ۸ کارت KPI */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 7px;
            margin-bottom: 9px;
        }

        .kpi-box {
            border: 1px solid var(--border-color);
            border-top: 3px solid var(--orsan-green);
            border-radius: 5px;
            padding: 6px 8px;
            background: #ffffff;
        }

        .kpi-box.brown  { border-top-color: var(--orsan-brown); }
        .kpi-box.gold   { border-top-color: var(--orsan-gold); }
        .kpi-box.teal   { border-top-color: #0f766e; }
        .kpi-box.danger { border-top-color: #dc2626; }

        .kpi-label {
            font-size: 9.5px;
            color: var(--text-muted);
            font-weight: 600;
            margin-bottom: 2px;
        }

        .kpi-val {
            font-size: 12.5px;
            font-weight: 800;
            color: var(--text-main);
        }

        .kpi-sub {
            margin-top: 3px;
            padding-top: 3px;
            border-top: 1px dashed #e2e8f0;
            font-size: 9px;
            color: var(--text-muted);
            display: flex;
            justify-content: space-between;
        }

        /* جداول چاپی و جلوگیری از بیرون‌زدگی */
        .table-wrap {
            width: 100%;
            overflow-x: auto;
            margin-bottom: 8px;
        }

        table.print-table {
            width: 100%;
            border-collapse: collapse;
            text-align: center;
            font-size: 9.5px;
        }

        table.print-table th {
            background-color: var(--orsan-green);
            color: #ffffff;
            font-weight: 700;
            padding: 5px 3px;
            border: 1px solid #1e293b;
            white-space: normal;
            line-height: 1.25;
            vertical-align: middle;
        }

        table.print-table.brown-head th {
            background-color: var(--orsan-brown);
        }

        table.print-table td {
            padding: 4.5px 3px;
            border: 1px solid var(--border-color);
            color: var(--text-main);
            vertical-align: middle;
        }

        table.print-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        table.print-table tfoot td {
            background-color: var(--orsan-green-soft);
            font-weight: 800;
            color: var(--orsan-green);
            border: 1px solid #64748b;
            border-top: 2px solid var(--orsan-green);
            padding: 5px 3px;
        }

        table.print-table.brown-head tfoot td {
            background-color: var(--orsan-brown-soft);
            color: var(--orsan-brown);
            border-top-color: var(--orsan-brown);
        }

        /* فشرده‌سازی هوشمند جدول چندستونی بهای تمام‌شده */
        table.print-table.compact-table {
            font-size: 8.5px;
        }

        table.print-table.compact-table th,
        table.print-table.compact-table td {
            padding: 4px 2px;
        }

        .chart-box {
            border: 1px solid var(--border-color);
            border-radius: 6px;
            padding: 6px 8px;
            background: #ffffff;
            margin-bottom: 8px;
        }

        .charts-2col {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            margin-bottom: 8px;
        }

        /* استایل صفحه تحلیل مدیریتی هوشمند */
        .exec-summary-box {
            background: #f8fafc;
            border: 1px solid var(--border-color);
            border-right: 4px solid var(--orsan-green);
            border-radius: 5px;
            padding: 8px 12px;
            margin-bottom: 10px;
        }

        .exec-summary-title {
            font-size: 10.5px;
            font-weight: 800;
            color: var(--orsan-green);
            margin-bottom: 3px;
        }

        .exec-summary-text {
            font-size: 10px;
            color: var(--text-main);
            line-height: 1.75;
            text-align: justify;
        }

        .insights-print-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            margin-bottom: 10px;
        }

        .insight-print-card {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px 10px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            break-inside: avoid;
        }

        .insight-print-card.is-full-span {
            grid-column: span 2;
        }

        .insight-print-card.type-positive {
            background: #f0fdf4;
            border-color: #bbf7d0;
        }

        .insight-print-card.type-warning {
            background: #fef2f2;
            border-color: #fecaca;
        }

        .insight-print-card.type-action {
            background: #fffbeb;
            border-color: #fde68a;
        }

        .insight-badge-icon {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 11px;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .type-positive .insight-badge-icon {
            background: #dcfce7;
            color: #15803d;
        }

        .type-warning .insight-badge-icon {
            background: #fee2e2;
            color: #b91c1c;
        }

        .type-action .insight-badge-icon {
            background: #fef3c7;
            color: #b45309;
        }

        .insight-content strong {
            display: block;
            font-size: 10.5px;
            color: var(--text-main);
            margin-bottom: 2px;
        }

        .insight-content p {
            font-size: 9.5px;
            color: var(--text-muted);
            line-height: 1.65;
            text-align: justify;
        }

        .print-signatures {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-top: auto;
            padding-top: 8px;
        }

        .sign-box {
            border: 1px dashed #94a3b8;
            border-radius: 5px;
            padding: 5px 8px 24px 8px;
            text-align: center;
            font-size: 9px;
            color: var(--text-muted);
        }

        .sign-box strong {
            display: block;
            color: var(--text-main);
            font-size: 9.5px;
            margin-bottom: 2px;
        }

        .page-footer {
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
            margin-top: 6px;
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            color: var(--text-muted);
        }

        .text-success { color: #15803d !important; }
        .text-danger  { color: #b91c1c !important; }
        .text-info    { color: #0369a1 !important; }
        .fw-bold      { font-weight: 700; }
        .d-block      { display: block; }

        @page {
            size: A4 landscape;
            margin: 6mm;
        }

        @media print {
            body {
                background: #ffffff;
            }
            .no-print {
                display: none !important;
            }
            .print-page {
                width: 100%;
                min-height: 196mm;
                margin: 0;
                padding: 2mm 3mm;
                box-shadow: none;
                border-radius: 0;
            }
            .print-page:not(.is-last-visible) {
                break-after: page;
                page-break-after: always;
            }
            .print-page.is-last-visible {
                break-after: auto;
                page-break-after: auto;
            }
        }
    </style>
</head>
<body>

<!-- نوار باریک انتخاب تب‌ها در بالای گزارش -->
<div class="slim-toolbar no-print">
    <div class="toolbar-tabs">
        <span class="toolbar-title">انتخاب بخش‌های چاپ:</span>
        <label class="tab-check"><input type="checkbox" data-target="page-summary" checked onchange="syncPrintPages()"> خلاصه مدیریتی</label>
        <label class="tab-check"><input type="checkbox" data-target="page-consumption" checked onchange="syncPrintPages()"> روند مصرف</label>
        <label class="tab-check"><input type="checkbox" data-target="page-purchases" checked onchange="syncPrintPages()"> خرید و سود</label>
        <label class="tab-check"><input type="checkbox" data-target="page-unitcost" checked onchange="syncPrintPages()"> بهای تمام‌شده</label>
        <label class="tab-check"><input type="checkbox" data-target="page-loadfactor" checked onchange="syncPrintPages()"> ضریب بار</label>
        <label class="tab-check"><input type="checkbox" data-target="page-penalties" checked onchange="syncPrintPages()"> جرایم</label>
        <label class="tab-check"><input type="checkbox" data-target="page-analysis" checked onchange="syncPrintPages()"> تحلیل هوشمند</label>
    </div>

    <div class="toolbar-actions">
        <button type="button" onclick="toggleAllTabs()" class="btn btn-select-all">انتخاب همه</button>
        <button type="button" onclick="window.print()" class="btn btn-print">چاپ گزارش / PDF</button>
        <button type="button" onclick="window.close()" class="btn btn-close">بستن</button>
    </div>
</div>

@if(!$hasData)
    <div class="print-page is-last-visible" style="justify-content: center; align-items: center; text-align: center;">
        <div>
            <h2 style="color: var(--orsan-green); margin-bottom: 6px;">داده‌ای برای چاپ یافت نشد</h2>
            <p style="color: var(--text-muted);">لطفاً بازه دوره‌های دارای اطلاعات را انتخاب کنید.</p>
        </div>
    </div>
@else

    {{-- =====================================================================
         صفحه ۱: خلاصه مدیریتی
    ===================================================================== --}}
    <section class="print-page" id="page-summary">
        <div>
            <header class="page-header">
                <div class="header-brand">
                    <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="لوگو">
                    <div class="header-titles">
                        <h1>گزارش تحلیلی روند دوره‌ای انرژی — خلاصه مدیریتی</h1>
                        <div class="sub-info">
                            مشترک: <strong>{{ $customer->name }}</strong>
                            &nbsp;|&nbsp; بازه گزارش: <strong>{{ $fromLabel }}</strong> تا <strong>{{ $toLabel }}</strong>
                        </div>
                    </div>
                </div>
                <div class="header-badge-box">
                    <span class="tab-tag">بخش ۱: خلاصه مدیریتی</span>
                    <div>تاریخ تهیه: <strong>{{ $printDate }}</strong> | <span class="page-counter"></span></div>
                </div>
            </header>

            <div class="kpi-grid">
                <div class="kpi-box">
                    <div class="kpi-label">مصرف کل انرژی اکتیو</div>
                    <div class="kpi-val"><span class="num-ltr">{{ to_fa($summary['total_active_kwh'] ?? 0) }}</span> <small>kWh</small></div>
                    <div class="kpi-sub"><span>میانگین دوره:</span><strong>{{ to_fa($summary['avg_monthly_kwh'] ?? 0) }} kWh</strong></div>
                </div>

                <div class="kpi-box brown">
                    <div class="kpi-label">هزینه کل سبد تأمین برق</div>
                    <div class="kpi-val" style="color: var(--orsan-brown);"><span class="num-ltr">{{ to_fa($summary['total_basket_cost'] ?? 0) }}</span> <small>ریال</small></div>
                    <div class="kpi-sub"><span>بدون خرید:</span><strong>{{ to_fa($summary['total_without_buy_cost'] ?? 0) }}</strong></div>
                </div>

                <div class="kpi-box gold">
                    <div class="kpi-label">بهای متوسط (میانگین وزنی)</div>
                    <div class="kpi-val"><span class="num-ltr">{{ to_fa($summary['weighted_unit_cost'] ?? 0, 1) }}</span> <small>ریال/kWh</small></div>
                    <div class="kpi-sub"><span>بازه نرخ:</span><strong>{{ to_fa($extremes['lowest_unit_cost']['unit_cost_per_kwh'] ?? 0, 1) }} تا {{ to_fa($extremes['highest_unit_cost']['unit_cost_per_kwh'] ?? 0, 1) }}</strong></div>
                </div>

                <div class="kpi-box">
                    <div class="kpi-label">سود خالص خرید انرژی</div>
                    <div class="kpi-val {{ ($summary['total_purchase_profit'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                        <span class="num-ltr">{{ ($summary['total_purchase_profit'] ?? 0) > 0 ? '+' : '' }}{{ to_fa($summary['total_purchase_profit'] ?? 0) }}</span> <small>ریال</small>
                    </div>
                    <div class="kpi-sub"><span>سهم خرید:</span><strong>٪{{ to_fa($summary['avg_purchase_share'] ?? 0, 1) }}</strong></div>
                </div>

                @php $gridSavePct = (float) ($summary['weighted_grid_saving_pct'] ?? 0); @endphp
                <div class="kpi-box teal">
                    <div class="kpi-label">صرفه‌جویی در انرژی پایه شبکه</div>
                    <div class="kpi-val {{ $gridSavePct >= 0 ? 'text-success' : 'text-danger' }}">
                        <span class="num-ltr">{{ $gridSavePct > 0 ? '+' : '' }}{{ to_fa($gridSavePct, 1) }}٪</span>
                    </div>
                    <div class="kpi-sub"><span>نسبت سود به سبد:</span><strong>٪{{ to_fa($summary['overall_basket_profit_pct'] ?? 0, 1) }}</strong></div>
                </div>

                <div class="kpi-box brown">
                    <div class="kpi-label">ضریب بار متوسط و پیک دیماند</div>
                    <div class="kpi-val">٪{{ to_fa($summary['avg_load_factor'] ?? 0, 1) }} <small>(پیک: {{ to_fa($summary['max_demand_peak'] ?? 0) }} kW)</small></div>
                    <div class="kpi-sub"><span>توان متوسط:</span><strong>{{ to_fa($summary['avg_power_kw'] ?? 0, 1) }} kW</strong></div>
                </div>

                <div class="kpi-box {{ ($summary['total_penalties'] ?? 0) > 0 ? 'danger' : '' }}">
                    <div class="kpi-label">مجموع جرایم فنی بازه</div>
                    <div class="kpi-val {{ ($summary['total_penalties'] ?? 0) > 0 ? 'text-danger' : 'text-success' }}">
                        <span class="num-ltr">{{ to_fa($summary['total_penalties'] ?? 0) }}</span> <small>ریال</small>
                    </div>
                    <div class="kpi-sub"><span>Cos &Phi; متوسط:</span><strong>{{ to_fa($summary['avg_cos_phi'] ?? 0, 2) }}</strong></div>
                </div>

                <div class="kpi-box">
                    <div class="kpi-label">تعداد دوره‌های محاسبه‌شده</div>
                    <div class="kpi-val" style="color: var(--orsan-green);">{{ to_fa($summary['periods_count'] ?? 0) }} <small>دوره ({{ to_fa($summary['total_hours'] ?? 0) }} ساعت)</small></div>
                    <div class="kpi-sub"><span>تأیید ممیزی رسمی:</span><strong>{{ to_fa($summary['audited_count'] ?? 0) }} از {{ to_fa($summary['periods_count'] ?? 0) }}</strong></div>
                </div>
            </div>

            <div class="section-heading">
                <span>خلاصه عملکرد دوره به دوره در یک نگاه</span>
                <span style="font-size: 9.5px; font-weight: 500;">مبالغ به ریال | انرژی به kWh</span>
            </div>

            <div class="table-wrap">
                <table class="print-table">
                    <thead>
                    <tr>
                        <th>دوره</th>
                        <th>مصرف کل (kWh)</th>
                        <th>هزینه کل سبد (ریال)</th>
                        <th>بهای واحد (ریال/kWh)</th>
                        <th>سود خالص خرید (ریال)</th>
                        <th>ضریب بار (٪)</th>
                        <th>مجموع جرایم (ریال)</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($report->rows as $row)
                        <tr>
                            <td class="fw-bold" style="color: var(--orsan-green); white-space: nowrap;">{{ $row['period_label'] }}</td>
                            <td><span class="num-ltr">{{ to_fa($row['total_active_kwh']) }}</span></td>
                            <td class="fw-bold"><span class="num-ltr">{{ to_fa($row['total_basket_cost']) }}</span></td>
                            <td class="fw-bold" style="color: var(--orsan-brown);"><span class="num-ltr">{{ to_fa($row['unit_cost_per_kwh'], 1) }}</span></td>
                            <td class="fw-bold {{ $row['purchase_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                <span class="num-ltr">{{ $row['purchase_profit'] > 0 ? '+' : '' }}{{ to_fa($row['purchase_profit']) }}</span>
                            </td>
                            <td>٪{{ to_fa($row['load_factor'], 1) }}</td>
                            <td class="{{ $row['total_penalties'] > 0 ? 'text-danger fw-bold' : '' }}">
                                <span class="num-ltr">{{ to_fa($row['total_penalties']) }}</span>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td>جمع / میانگین بازه</td>
                        <td><span class="num-ltr">{{ to_fa($summary['total_active_kwh'] ?? 0) }}</span></td>
                        <td><span class="num-ltr">{{ to_fa($summary['total_basket_cost'] ?? 0) }}</span></td>
                        <td><span class="num-ltr">{{ to_fa($summary['weighted_unit_cost'] ?? 0, 1) }}</span></td>
                        <td><span class="num-ltr">{{ ($summary['total_purchase_profit'] ?? 0) > 0 ? '+' : '' }}{{ to_fa($summary['total_purchase_profit'] ?? 0) }}</span></td>
                        <td>٪{{ to_fa($summary['avg_load_factor'] ?? 0, 1) }}</td>
                        <td class="text-danger"><span class="num-ltr">{{ to_fa($summary['total_penalties'] ?? 0) }}</span></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <footer class="page-footer">
            <span>سامانه پایش و ممیزی هوشمند انرژی — کاوشگران انرژی اُرسان</span>
            <span>{{ $customer->name }} ({{ $fromLabel }} تا {{ $toLabel }})</span>
        </footer>
    </section>

    {{-- =====================================================================
         صفحه ۲: روند مصرف
    ===================================================================== --}}
    <section class="print-page" id="page-consumption">
        <div>
            <header class="page-header">
                <div class="header-brand">
                    <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="لوگو">
                    <div class="header-titles">
                        <h1>گزارش تحلیلی روند دوره‌ای انرژی — روند مصرف بازه‌های زمانی</h1>
                        <div class="sub-info">
                            مشترک: <strong>{{ $customer->name }}</strong>
                            &nbsp;|&nbsp; بازه گزارش: <strong>{{ $fromLabel }}</strong> تا <strong>{{ $toLabel }}</strong>
                        </div>
                    </div>
                </div>
                <div class="header-badge-box">
                    <span class="tab-tag">بخش ۲: روند مصرف</span>
                    <div>تاریخ تهیه: <strong>{{ $printDate }}</strong> | <span class="page-counter"></span></div>
                </div>
            </header>

            <div class="chart-box">
                <div id="print-chart-consumption"></div>
            </div>

            <div class="section-heading">
                <span>جدول تفکیک مصرف دوره‌ها بر حسب میان‌باری، اوج‌بار، کم‌باری و اوج جمعه</span>
                <span style="font-size: 9.5px; font-weight: 500;">واحد انرژی: کیلووات‌ساعت (kWh)</span>
            </div>

            <div class="table-wrap">
                <table class="print-table">
                    <thead>
                    <tr>
                        <th>دوره</th>
                        <th>میان‌باری (kWh)</th>
                        <th>سهم میان‌باری</th>
                        <th>اوج‌بار (kWh)</th>
                        <th>سهم اوج‌بار</th>
                        <th>کم‌باری (kWh)</th>
                        <th>سهم کم‌باری</th>
                        <th>اوج جمعه (kWh)</th>
                        <th>سهم جمعه</th>
                        <th>جمع مصرف اکتیو (kWh)</th>
                        <th>تغییر نسبت به قبل</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($report->rows as $row)
                        <tr>
                            <td class="fw-bold" style="color: var(--orsan-green); white-space: nowrap;">{{ $row['period_label'] }}</td>
                            <td><span class="num-ltr">{{ to_fa($row['mid_kwh']) }}</span></td>
                            <td>٪{{ to_fa($row['mid_share'], 1) }}</td>
                            <td><span class="num-ltr">{{ to_fa($row['peak_kwh']) }}</span></td>
                            <td class="text-danger">٪{{ to_fa($row['peak_share'], 1) }}</td>
                            <td><span class="num-ltr">{{ to_fa($row['low_kwh']) }}</span></td>
                            <td class="text-success">٪{{ to_fa($row['low_share'], 1) }}</td>
                            <td><span class="num-ltr">{{ to_fa($row['friday_kwh']) }}</span></td>
                            <td>٪{{ to_fa($row['friday_share'], 1) }}</td>
                            <td class="fw-bold"><span class="num-ltr">{{ to_fa($row['total_active_kwh']) }}</span></td>
                            <td><span class="num-ltr">{{ $row['change_percent'] > 0 ? '+' : '' }}{{ to_fa($row['change_percent'], 1) }}٪</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    @php
                        $totAll  = max(1, $summary['total_active_kwh'] ?? 1);
                        $sumMid  = $report->rows->sum('mid_kwh');
                        $sumPeak = $report->rows->sum('peak_kwh');
                        $sumLow  = $report->rows->sum('low_kwh');
                        $sumFri  = $report->rows->sum('friday_kwh');
                    @endphp
                    <tr>
                        <td>مجموع / سهم کل</td>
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

        <footer class="page-footer">
            <span>سامانه پایش و ممیزی هوشمند انرژی — کاوشگران انرژی اُرسان</span>
            <span>{{ $customer->name }} ({{ $fromLabel }} تا {{ $toLabel }})</span>
        </footer>
    </section>

    {{-- =====================================================================
         صفحه ۳: خرید و سود
    ===================================================================== --}}
    <section class="print-page" id="page-purchases">
        <div>
            <header class="page-header">
                <div class="header-brand">
                    <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="لوگو">
                    <div class="header-titles">
                        <h1>گزارش تحلیلی روند دوره‌ای انرژی — تحلیل خرید و سود سبد انرژی</h1>
                        <div class="sub-info">
                            مشترک: <strong>{{ $customer->name }}</strong>
                            &nbsp;|&nbsp; بازه گزارش: <strong>{{ $fromLabel }}</strong> تا <strong>{{ $toLabel }}</strong>
                        </div>
                    </div>
                </div>
                <div class="header-badge-box">
                    <span class="tab-tag">بخش ۳: خرید و سود</span>
                    <div>تاریخ تهیه: <strong>{{ $printDate }}</strong> | <span class="page-counter"></span></div>
                </div>
            </header>

            <div class="charts-2col">
                <div class="chart-box" style="margin-bottom: 0;">
                    <div id="print-chart-purchases-cost"></div>
                </div>
                <div class="chart-box" style="margin-bottom: 0;">
                    <div id="print-chart-purchases-ratios"></div>
                </div>
            </div>

            <div class="section-heading">
                <span>عملکرد دوره به دوره خریدهای بورس و دوجانبه، هزینه بدون خرید و سود خالص</span>
            </div>

            <div class="table-wrap">
                <table class="print-table">
                    <thead>
                    <tr>
                        <th>دوره</th>
                        <th>حجم خرید (kWh)</th>
                        <th>پوشش مصرف</th>
                        <th>بهای خرید (ریال)</th>
                        <th>بستانکاری بازخرید</th>
                        <th>برآورد بدون خرید (ریال)</th>
                        <th>هزینه واقعی سبد (ریال)</th>
                        <th>سود / زیان خالص (ریال)</th>
                        <th>صرفه‌جویی شبکه</th>
                        <th>نسبت سود به سبد</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($report->rows as $row)
                        <tr>
                            <td class="fw-bold" style="color: var(--orsan-green); white-space: nowrap;">{{ $row['period_label'] }}</td>
                            <td><span class="num-ltr">{{ to_fa($row['purchased_kwh']) }}</span></td>
                            <td>٪{{ to_fa($row['purchase_share'], 1) }}</td>
                            <td><span class="num-ltr">{{ to_fa($row['purchase_cost']) }}</span></td>
                            <td class="text-info"><span class="num-ltr">{{ to_fa($row['unused_deduction']) }}</span></td>
                            <td><span class="num-ltr">{{ to_fa($row['without_purchase_cost']) }}</span></td>
                            <td class="fw-bold"><span class="num-ltr">{{ to_fa($row['total_basket_cost']) }}</span></td>
                            <td class="fw-bold {{ $row['purchase_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                <span class="num-ltr">{{ $row['purchase_profit'] > 0 ? '+' : '' }}{{ to_fa($row['purchase_profit']) }}</span>
                            </td>
                            <td class="fw-bold text-info"><span class="num-ltr">{{ $row['grid_base_saving_percent'] > 0 ? '+' : '' }}{{ to_fa($row['grid_base_saving_percent'], 1) }}٪</span></td>
                            <td class="fw-bold text-success"><span class="num-ltr">{{ $row['basket_profit_percent'] > 0 ? '+' : '' }}{{ to_fa($row['basket_profit_percent'], 1) }}٪</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td>جمع / میانگین</td>
                        <td><span class="num-ltr">{{ to_fa($summary['total_purchased_kwh'] ?? 0) }}</span></td>
                        <td>٪{{ to_fa($summary['avg_purchase_share'] ?? 0, 1) }}</td>
                        <td><span class="num-ltr">{{ to_fa($summary['total_purchase_cost'] ?? 0) }}</span></td>
                        <td><span class="num-ltr">{{ to_fa($report->rows->sum('unused_deduction')) }}</span></td>
                        <td><span class="num-ltr">{{ to_fa($summary['total_without_buy_cost'] ?? 0) }}</span></td>
                        <td><span class="num-ltr">{{ to_fa($summary['total_basket_cost'] ?? 0) }}</span></td>
                        <td><span class="num-ltr">{{ ($summary['total_purchase_profit'] ?? 0) > 0 ? '+' : '' }}{{ to_fa($summary['total_purchase_profit'] ?? 0) }}</span></td>
                        <td>٪{{ to_fa($summary['weighted_grid_saving_pct'] ?? 0, 1) }}</td>
                        <td>٪{{ to_fa($summary['overall_basket_profit_pct'] ?? 0, 1) }}</td>
                    </tr>
                    </tfoot>
                </table>
            </div>

            @if(!empty($summary['contract_totals']))
                <div class="section-heading brown">
                    <span>تجمیع مقدار، هزینه و سودآوری خریدها به تفکیک نوع قرارداد در کل بازه</span>
                </div>
                <div class="table-wrap">
                    <table class="print-table brown-head">
                        <thead>
                        <tr>
                            <th>نوع قرارداد خرید</th>
                            <th>مجموع انرژی خریداری‌شده (kWh)</th>
                            <th>سهم از کل خریدها</th>
                            <th>بهای پرداختی خرید (ریال)</th>
                            <th>بهای معادل شبکه (ریال)</th>
                            <th>سود / زیان خالص قرارداد (ریال)</th>
                            <th>کاهش هزینه نسبت به شبکه</th>
                        </tr>
                        </thead>
                        <tbody>
                        @php $allBought = max(1, $summary['total_purchased_kwh'] ?? 1); @endphp
                        @foreach($summary['contract_totals'] as $ct)
                            <tr>
                                <td class="fw-bold" style="color: var(--orsan-brown);">{{ $ct['title'] }}</td>
                                <td><span class="num-ltr">{{ to_fa($ct['kwh']) }}</span></td>
                                <td>٪{{ to_fa(($ct['kwh'] / $allBought) * 100, 1) }}</td>
                                <td><span class="num-ltr">{{ to_fa($ct['purchase_cost']) }}</span></td>
                                <td><span class="num-ltr">{{ to_fa($ct['grid_equiv_cost']) }}</span></td>
                                <td class="fw-bold {{ $ct['profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    <span class="num-ltr">{{ $ct['profit'] > 0 ? '+' : '' }}{{ to_fa($ct['profit']) }}</span>
                                </td>
                                <td class="fw-bold">{{ $ct['saving_percent'] > 0 ? '+' : '' }}{{ to_fa($ct['saving_percent'], 1) }}٪</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <footer class="page-footer">
            <span>سامانه پایش و ممیزی هوشمند انرژی — کاوشگران انرژی اُرسان</span>
            <span>{{ $customer->name }} ({{ $fromLabel }} تا {{ $toLabel }})</span>
        </footer>
    </section>

    {{-- =====================================================================
         صفحه ۴: بهای تمام‌شده
    ===================================================================== --}}
    <section class="print-page" id="page-unitcost">
        <div>
            <header class="page-header">
                <div class="header-brand">
                    <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="لوگو">
                    <div class="header-titles">
                        <h1>گزارش تحلیلی روند دوره‌ای انرژی — بهای تمام‌شده و اجزای سبد</h1>
                        <div class="sub-info">
                            مشترک: <strong>{{ $customer->name }}</strong>
                            &nbsp;|&nbsp; بازه گزارش: <strong>{{ $fromLabel }}</strong> تا <strong>{{ $toLabel }}</strong>
                        </div>
                    </div>
                </div>
                <div class="header-badge-box">
                    <span class="tab-tag">بخش ۴: بهای تمام‌شده</span>
                    <div>تاریخ تهیه: <strong>{{ $printDate }}</strong> | <span class="page-counter"></span></div>
                </div>
            </header>

            <div class="chart-box">
                <div id="print-chart-unitcost"></div>
            </div>

            @php $costHeaders = array_keys($summary['cost_header_totals'] ?? []); @endphp
            <div class="section-heading">
                <span>جزئیات هزینه‌های تشکیل‌دهنده سبد انرژی و نرخ واحد هر دوره (ریال)</span>
            </div>

            <div class="table-wrap">
                <table class="print-table compact-table">
                    <thead>
                    <tr>
                        <th>دوره</th>
                        @foreach($costHeaders as $hLabel)
                            <th>{{ $hLabel }}</th>
                        @endforeach
                        <th>ارزش کل سبد<br>(ریال)</th>
                        <th>مصرف کل<br>(kWh)</th>
                        <th>بهای واحد<br>(ریال/kWh)</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($report->rows as $row)
                        <tr>
                            <td class="fw-bold" style="color: var(--orsan-green); white-space: nowrap;">{{ $row['period_label'] }}</td>
                            @foreach($costHeaders as $hLabel)
                                @php $comp = $row['cost_components'][$hLabel] ?? ['price' => 0, 'percent' => 0]; @endphp
                                <td>
                                    <span class="num-ltr d-block">{{ to_fa($comp['price']) }}</span>
                                    <span style="color: var(--text-muted); font-size: 8px;">(٪{{ to_fa($comp['percent'], 1) }})</span>
                                </td>
                            @endforeach
                            <td class="fw-bold"><span class="num-ltr">{{ to_fa($row['total_basket_cost']) }}</span></td>
                            <td><span class="num-ltr">{{ to_fa($row['total_active_kwh']) }}</span></td>
                            <td class="fw-bold" style="color: var(--orsan-brown);"><span class="num-ltr">{{ to_fa($row['unit_cost_per_kwh'], 1) }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td>جمع / میانگین</td>
                        @foreach($costHeaders as $hLabel)
                            <td><span class="num-ltr">{{ to_fa($summary['cost_header_totals'][$hLabel] ?? 0) }}</span></td>
                        @endforeach
                        <td><span class="num-ltr">{{ to_fa($summary['total_basket_cost'] ?? 0) }}</span></td>
                        <td><span class="num-ltr">{{ to_fa($summary['total_active_kwh'] ?? 0) }}</span></td>
                        <td><span class="num-ltr">{{ to_fa($summary['weighted_unit_cost'] ?? 0, 1) }}</span></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <footer class="page-footer">
            <span>سامانه پایش و ممیزی هوشمند انرژی — کاوشگران انرژی اُرسان</span>
            <span>{{ $customer->name }} ({{ $fromLabel }} تا {{ $toLabel }})</span>
        </footer>
    </section>

    {{-- =====================================================================
         صفحه ۵: ضریب بار
    ===================================================================== --}}
    <section class="print-page" id="page-loadfactor">
        <div>
            <header class="page-header">
                <div class="header-brand">
                    <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="لوگو">
                    <div class="header-titles">
                        <h1>گزارش تحلیلی روند دوره‌ای انرژی — ضریب بار و دیماند</h1>
                        <div class="sub-info">
                            مشترک: <strong>{{ $customer->name }}</strong>
                            &nbsp;|&nbsp; بازه گزارش: <strong>{{ $fromLabel }}</strong> تا <strong>{{ $toLabel }}</strong>
                        </div>
                    </div>
                </div>
                <div class="header-badge-box">
                    <span class="tab-tag">بخش ۵: ضریب بار</span>
                    <div>تاریخ تهیه: <strong>{{ $printDate }}</strong> | <span class="page-counter"></span></div>
                </div>
            </header>

            <div class="chart-box">
                <div id="print-chart-loadfactor"></div>
            </div>

            <div class="section-heading brown">
                <span>جدول شاخص‌های ضریب بار، توان متوسط، حداکثر دیماند، قدرت قراردادی و ساعات دوره</span>
            </div>

            <div class="table-wrap">
                <table class="print-table brown-head">
                    <thead>
                    <tr>
                        <th>دوره</th>
                        <th>روزهای دوره</th>
                        <th>ساعات دوره (h)</th>
                        <th>قدرت قراردادی (kW)</th>
                        <th>حداکثر دیماند (kW)</th>
                        <th>ظرفیت رزرو / مازاد (kW)</th>
                        <th>توان متوسط (kW)</th>
                        <th>ضریب بار (Load Factor)</th>
                        <th>وضعیت بهره‌وری بار</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($report->rows as $row)
                        <tr>
                            <td class="fw-bold" style="color: var(--orsan-brown); white-space: nowrap;">{{ $row['period_label'] }}</td>
                            <td>{{ to_fa($row['days_count']) }} روز</td>
                            <td><span class="num-ltr">{{ to_fa($row['period_hours']) }}</span></td>
                            <td><span class="num-ltr">{{ to_fa($row['contract_power']) }}</span></td>
                            <td class="fw-bold {{ $row['excess_demand'] > 0 ? 'text-danger' : '' }}"><span class="num-ltr">{{ to_fa($row['max_demand']) }}</span></td>
                            <td>
                                @if($row['excess_demand'] > 0)
                                    <span class="text-danger fw-bold">+{{ to_fa($row['excess_demand']) }} مازاد</span>
                                @else
                                    <span class="text-success">{{ to_fa($row['reserve_power']) }} رزرو</span>
                                @endif
                            </td>
                            <td><span class="num-ltr">{{ to_fa($row['avg_power_kw'], 1) }}</span></td>
                            <td class="fw-bold" style="color: var(--orsan-green);">٪{{ to_fa($row['load_factor'], 1) }}</td>
                            <td>{{ $row['lf_status_label'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td>جمع / میانگین</td>
                        <td>{{ to_fa($report->rows->sum('days_count')) }} روز</td>
                        <td><span class="num-ltr">{{ to_fa($summary['total_hours'] ?? 0) }}</span></td>
                        <td>—</td>
                        <td>پیک: <span class="num-ltr">{{ to_fa($summary['max_demand_peak'] ?? 0) }}</span></td>
                        <td>—</td>
                        <td><span class="num-ltr">{{ to_fa($summary['avg_power_kw'] ?? 0, 1) }}</span></td>
                        <td>٪{{ to_fa($summary['avg_load_factor'] ?? 0, 1) }}</td>
                        <td>—</td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <footer class="page-footer">
            <span>سامانه پایش و ممیزی هوشمند انرژی — کاوشگران انرژی اُرسان</span>
            <span>{{ $customer->name }} ({{ $fromLabel }} تا {{ $toLabel }})</span>
        </footer>
    </section>

    {{-- =====================================================================
         صفحه ۶: جرایم
    ===================================================================== --}}
    <section class="print-page" id="page-penalties">
        <div>
            <header class="page-header">
                <div class="header-brand">
                    <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="لوگو">
                    <div class="header-titles">
                        <h1>گزارش تحلیلی روند دوره‌ای انرژی — تحلیل جرایم فنی (راکتیو و تجاوز از قدرت)</h1>
                        <div class="sub-info">
                            مشترک: <strong>{{ $customer->name }}</strong>
                            &nbsp;|&nbsp; بازه گزارش: <strong>{{ $fromLabel }}</strong> تا <strong>{{ $toLabel }}</strong>
                        </div>
                    </div>
                </div>
                <div class="header-badge-box">
                    <span class="tab-tag">بخش ۶: جرایم</span>
                    <div>تاریخ تهیه: <strong>{{ $printDate }}</strong> | <span class="page-counter"></span></div>
                </div>
            </header>

            <div class="chart-box">
                <div id="print-chart-penalties"></div>
            </div>

            <div class="section-heading brown">
                <span>جدول مبلغ جرایم راکتیو و تجاوز از قدرت همراه با شاخص‌های فنی علت‌یاب</span>
            </div>

            <div class="table-wrap">
                <table class="print-table brown-head">
                    <thead>
                    <tr>
                        <th>دوره</th>
                        <th>مصرف راکتیو (kVARh)</th>
                        <th>ضریب توان (Cos &Phi;)</th>
                        <th>ضریب زیان</th>
                        <th>جریمه راکتیو (ریال)</th>
                        <th>قدرت قراردادی (kW)</th>
                        <th>دیماند ماکزیمم (kW)</th>
                        <th>مازاد دیماند (kW)</th>
                        <th>جریمه تجاوز از قدرت (ریال)</th>
                        <th>مجموع جرایم (ریال)</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($report->rows as $row)
                        <tr>
                            <td class="fw-bold" style="color: var(--orsan-brown); white-space: nowrap;">{{ $row['period_label'] }}</td>
                            <td><span class="num-ltr">{{ to_fa($row['reactive_kvarh']) }}</span></td>
                            <td class="fw-bold {{ $row['cos_phi'] >= 0.9 ? 'text-success' : 'text-danger' }}">{{ to_fa($row['cos_phi'], 3) }}</td>
                            <td><span class="num-ltr">{{ to_fa($row['loss_factor'], 4) }}</span></td>
                            <td class="{{ $row['reactive_price'] > 0 ? 'text-danger fw-bold' : '' }}"><span class="num-ltr">{{ to_fa($row['reactive_price']) }}</span></td>
                            <td><span class="num-ltr">{{ to_fa($row['contract_power']) }}</span></td>
                            <td><span class="num-ltr">{{ to_fa($row['max_demand']) }}</span></td>
                            <td class="{{ $row['excess_demand'] > 0 ? 'text-danger fw-bold' : 'text-success' }}"><span class="num-ltr">{{ to_fa($row['excess_demand']) }}</span></td>
                            <td class="{{ $row['abuse_price'] > 0 ? 'text-danger fw-bold' : '' }}"><span class="num-ltr">{{ to_fa($row['abuse_price']) }}</span></td>
                            <td class="fw-bold {{ $row['total_penalties'] > 0 ? 'text-danger' : 'text-success' }}"><span class="num-ltr">{{ to_fa($row['total_penalties']) }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td>جمع / میانگین</td>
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

        <footer class="page-footer">
            <span>سامانه پایش و ممیزی هوشمند انرژی — کاوشگران انرژی اُرسان</span>
            <span>{{ $customer->name }} ({{ $fromLabel }} تا {{ $toLabel }})</span>
        </footer>
    </section>

    {{-- =====================================================================
         صفحه ۷: تحلیل مدیریتی و توصیه‌های بهینه‌سازی هوشمند
    ===================================================================== --}}
    <section class="print-page" id="page-analysis">
        <div>
            <header class="page-header">
                <div class="header-brand">
                    <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="لوگو">
                    <div class="header-titles">
                        <h1>گزارش تحلیلی روند دوره‌ای انرژی — تحلیل مدیریتی و توصیه‌های بهینه‌سازی</h1>
                        <div class="sub-info">
                            مشترک: <strong>{{ $customer->name }}</strong>
                            &nbsp;|&nbsp; بازه گزارش: <strong>{{ $fromLabel }}</strong> تا <strong>{{ $toLabel }}</strong>
                        </div>
                    </div>
                </div>
                <div class="header-badge-box">
                    <span class="tab-tag">بخش ۷: تحلیل هوشمند</span>
                    <div>تاریخ تهیه: <strong>{{ $printDate }}</strong> | <span class="page-counter"></span></div>
                </div>
            </header>

            @if(!empty($report->analysis['executive_summary']))
                <div class="exec-summary-box">
                    <div class="exec-summary-title">جمع‌بندی اجرایی گزارش (مخصوص مدیریت ارشد):</div>
                    <div class="exec-summary-text">{{ $report->analysis['executive_summary'] }}</div>
                </div>
            @endif

            <div class="section-heading brown">
                <span>یافته‌های کلیدی، نقاط قوت و اقدامات اصلاحی پیشنهادی</span>
                <span style="font-size: 9px; font-weight: 500;">تولید خودکار بر پایه داده‌های محاسبه‌شده بازه</span>
            </div>

            @if(!empty($report->analysis['insights']))
                <div class="insights-print-grid">
                    @foreach($report->analysis['insights'] as $item)
                        @php
                            $type = $item['type'] ?? 'action';
                            $cardClass = match($type) {
                                'positive' => 'type-positive',
                                'warning'  => 'type-warning',
                                default    => 'type-action',
                            };
                            $symbol = match($type) {
                                'positive' => '✓',
                                'warning'  => '!',
                                default    => '★',
                            };
                            $spanClass = ($loop->last && $loop->odd) ? 'is-full-span' : '';
                        @endphp
                        <div class="insight-print-card {{ $cardClass }} {{ $spanClass }}">
                            <span class="insight-badge-icon">{{ $symbol }}</span>
                            <div class="insight-content">
                                <strong>{{ $item['title'] }}</strong>
                                <p>{{ $item['text'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div style="text-align: center; padding: 24px; border: 1px dashed #cbd5e1; border-radius: 6px; color: #64748b;">
                    داده‌ای برای تحلیل مدیریتی در بازه انتخاب‌شده ثبت نشده است.
                </div>
            @endif
        </div>

    </section>

@endif

<script>
    function syncPrintPages() {
        const checkboxes = document.querySelectorAll('.slim-toolbar input[type="checkbox"][data-target]');
        const visiblePages = [];

        checkboxes.forEach((cb) => {
            const pageEl = document.getElementById(cb.getAttribute('data-target'));
            if (!pageEl) return;

            pageEl.classList.remove('is-last-visible');
            if (cb.checked) {
                pageEl.classList.remove('is-excluded');
                visiblePages.push(pageEl);
            } else {
                pageEl.classList.add('is-excluded');
            }
        });

        const totalVisible = visiblePages.length;
        visiblePages.forEach((pageEl, index) => {
            if (index === totalVisible - 1) {
                pageEl.classList.add('is-last-visible');
            }
            const counterEl = pageEl.querySelector('.page-counter');
            if (counterEl) {
                const pNum = (index + 1).toLocaleString('fa-IR');
                const pTot = totalVisible.toLocaleString('fa-IR');
                counterEl.textContent = `صفحه ${pNum} از ${pTot}`;
            }
        });

        window.dispatchEvent(new Event('resize'));
    }

    function toggleAllTabs() {
        const checkboxes = Array.from(document.querySelectorAll('.slim-toolbar input[type="checkbox"][data-target]'));
        const allChecked = checkboxes.every(cb => cb.checked);
        checkboxes.forEach(cb => cb.checked = !allChecked);
        syncPrintPages();
    }

    document.addEventListener("DOMContentLoaded", function () {
        syncPrintPages();

        if (typeof ApexCharts === 'undefined') return;

        const categories = @json($charts['categories'] ?? []);
        const toFaNum = (val) => Number(val || 0).toLocaleString('fa-IR');
        const baseChartOpts = {
            height: 225,
            fontFamily: 'Vazirmatn, Tahoma, sans-serif',
            toolbar: { show: false },
            animations: { enabled: false }
        };

        // نمودار صفحه ۲: روند مصرف
        const elConsum = document.querySelector("#print-chart-consumption");
        if (elConsum) {
            new ApexCharts(elConsum, {
                series: @json($charts['consumption_by_band'] ?? []),
                chart: { ...baseChartOpts, type: 'bar', stacked: true },
                colors: ['#143d2b', '#b91c1c', '#2e7d32', '#6d4c41'],
                plotOptions: { bar: { borderRadius: 3, columnWidth: '40%' } },
                dataLabels: { enabled: false },
                xaxis: { categories: categories, labels: { style: { fontSize: '9.5px' } } },
                yaxis: { labels: { style: { fontSize: '9.5px' }, formatter: (v) => toFaNum(Math.round(v)) } },
                legend: { position: 'top', fontSize: '10px' }
            }).render();
        }

        // نمودارهای صفحه ۳: خرید و سود
        const elPurCost = document.querySelector("#print-chart-purchases-cost");
        if (elPurCost) {
            new ApexCharts(elPurCost, {
                series: [
                    { name: 'برآورد بدون خرید (ریال)', type: 'line', data: @json($charts['without_purchase_series'] ?? []) },
                    { name: 'هزینه واقعی سبد (ریال)', type: 'line', data: @json($charts['basket_cost_series'] ?? []) },
                    { name: 'سود خالص خرید (ریال)', type: 'column', data: @json($charts['purchase_profit_series'] ?? []) }
                ],
                chart: { ...baseChartOpts, height: 205, type: 'line' },
                colors: ['#94a3b8', '#4e342e', '#15803d'],
                stroke: { width: [2, 2.5, 0], dashArray: [4, 0, 0], curve: 'smooth' },
                plotOptions: { bar: { columnWidth: '36%', borderRadius: 3 } },
                markers: { size: [3, 4, 0] },
                xaxis: { categories: categories, labels: { style: { fontSize: '9px' } } },
                yaxis: { labels: { style: { fontSize: '9px' }, formatter: (v) => toFaNum(Math.round(v)) } },
                legend: { position: 'top', fontSize: '9.5px' }
            }).render();
        }

        const elPurRatios = document.querySelector("#print-chart-purchases-ratios");
        if (elPurRatios) {
            new ApexCharts(elPurRatios, {
                series: [
                    { name: 'صرفه‌جویی پایه شبکه (٪)', type: 'column', data: @json($charts['grid_base_saving_series'] ?? []) },
                    { name: 'نسبت سود به کل سبد (٪)', type: 'line', data: @json($charts['basket_profit_pct_series'] ?? []) }
                ],
                chart: { ...baseChartOpts, height: 205, type: 'line' },
                colors: ['#0f766e', '#143d2b'],
                stroke: { width: [0, 2.5], curve: 'smooth' },
                plotOptions: { bar: { columnWidth: '35%', borderRadius: 3 } },
                markers: { size: [0, 4] },
                dataLabels: { enabled: true, formatter: (v) => toFaNum(v) + '٪', style: { fontSize: '8.5px' } },
                xaxis: { categories: categories, labels: { style: { fontSize: '9px' } } },
                yaxis: { labels: { style: { fontSize: '9px' }, formatter: (v) => toFaNum(v) + '٪' } },
                legend: { position: 'top', fontSize: '9.5px' }
            }).render();
        }

        // نمودار صفحه ۴: بهای تمام‌شده
        const elUnitCost = document.querySelector("#print-chart-unitcost");
        if (elUnitCost) {
            const stackedComponents = @json($charts['cost_stacked_series'] ?? []);
            const unitCostLine = {
                name: 'بهای تمام‌شده (ریال/kWh)',
                type: 'line',
                data: @json($charts['unit_cost_series'] ?? [])
            };
            const yAxes = stackedComponents.map((_, idx) => ({
                seriesName: stackedComponents[0]?.name || 'هزینه سبد',
                show: idx === 0,
                labels: { style: { fontSize: '9.5px' }, formatter: (v) => toFaNum(Math.round(v)) }
            }));
            yAxes.push({
                seriesName: 'بهای تمام‌شده (ریال/kWh)',
                opposite: true,
                labels: { style: { fontSize: '9.5px' }, formatter: (v) => toFaNum(v) }
            });

            new ApexCharts(elUnitCost, {
                series: [...stackedComponents, unitCostLine],
                chart: { ...baseChartOpts, type: 'line', stacked: true },
                colors: ['#143d2b', '#2e7d32', '#6d4c41', '#c5a059', '#0f766e', '#475569', '#9a3412', '#1d4ed8', '#dc2626'],
                stroke: { width: [...stackedComponents.map(() => 0), 3], curve: 'smooth' },
                plotOptions: { bar: { columnWidth: '38%', borderRadius: 2 } },
                markers: { size: [...stackedComponents.map(() => 0), 4] },
                xaxis: { categories: categories, labels: { style: { fontSize: '9.5px' } } },
                yaxis: yAxes,
                legend: { position: 'top', fontSize: '9.5px' }
            }).render();
        }

        // نمودار صفحه ۵: ضریب بار
        const elLoadFactor = document.querySelector("#print-chart-loadfactor");
        if (elLoadFactor) {
            new ApexCharts(elLoadFactor, {
                series: [
                    { name: 'دیماند ماکزیمم (kW)', type: 'column', data: @json($charts['max_demand_series'] ?? []) },
                    { name: 'توان متوسط دوره (kW)', type: 'column', data: @json($charts['avg_power_series'] ?? []) },
                    { name: 'قدرت قراردادی (kW)', type: 'line', data: @json($charts['contract_power_series'] ?? []) },
                    { name: 'ضریب بار (٪)', type: 'line', data: @json($charts['load_factor_series'] ?? []) }
                ],
                chart: { ...baseChartOpts, type: 'line' },
                colors: ['#143d2b', '#c5a059', '#dc2626', '#0f766e'],
                stroke: { width: [0, 0, 2, 2.5], dashArray: [0, 0, 4, 0], curve: 'smooth' },
                plotOptions: { bar: { columnWidth: '42%', borderRadius: 3 } },
                markers: { size: [0, 0, 4, 4] },
                xaxis: { categories: categories, labels: { style: { fontSize: '9.5px' } } },
                yaxis: [
                    { seriesName: 'دیماند ماکزیمم (kW)', labels: { style: { fontSize: '9.5px' }, formatter: (v) => toFaNum(Math.round(v)) } },
                    { seriesName: 'دیماند ماکزیمم (kW)', show: false },
                    { seriesName: 'دیماند ماکزیمم (kW)', show: false },
                    { seriesName: 'ضریب بار (٪)', opposite: true, min: 0, max: 100, labels: { style: { fontSize: '9.5px' }, formatter: (v) => toFaNum(v) + '٪' } }
                ],
                legend: { position: 'top', fontSize: '10px' }
            }).render();
        }

        // نمودار صفحه ۶: جرایم
        const elPenalties = document.querySelector("#print-chart-penalties");
        if (elPenalties) {
            new ApexCharts(elPenalties, {
                series: [
                    { name: 'جریمه راکتیو (ریال)', type: 'column', data: @json($charts['reactive_penalty_series'] ?? []) },
                    { name: 'جریمه تجاوز از قدرت (ریال)', type: 'column', data: @json($charts['abuse_penalty_series'] ?? []) },
                    { name: 'ضریب توان (Cos Φ)', type: 'line', data: @json($charts['cos_phi_series'] ?? []) }
                ],
                chart: { ...baseChartOpts, type: 'line', stacked: true },
                colors: ['#d97706', '#dc2626', '#143d2b'],
                stroke: { width: [0, 0, 2.5], curve: 'smooth' },
                plotOptions: { bar: { columnWidth: '36%', borderRadius: 3 } },
                markers: { size: [0, 0, 4] },
                xaxis: { categories: categories, labels: { style: { fontSize: '9.5px' } } },
                yaxis: [
                    { seriesName: 'جریمه راکتیو (ریال)', labels: { style: { fontSize: '9.5px' }, formatter: (v) => toFaNum(Math.round(v)) } },
                    { seriesName: 'جریمه راکتیو (ریال)', show: false },
                    { seriesName: 'ضریب توان (Cos Φ)', opposite: true, min: 0.5, max: 1.0, labels: { style: { fontSize: '9.5px' }, formatter: (v) => Number(v).toFixed(2) } }
                ],
                legend: { position: 'top', fontSize: '10px' }
            }).render();
        }
    });
</script>
</body>
</html>
