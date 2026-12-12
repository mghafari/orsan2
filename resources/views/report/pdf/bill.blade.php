<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>گزارش_جامع_ممیزی_{{ str_replace(' ', '_', $customer->name) }}_{{ $period->year }}_{{ str_pad($period->month, 2, '0', STR_PAD_LEFT) }}</title>

    {{-- فونت وزیرمتن --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    {{-- آیکون‌های پروژه --}}
    <link href="{{ asset('assets/css/icons.css') }}" rel="stylesheet" type="text/css">
    {{-- کتابخانه ApexCharts پروژه --}}
    <script src="{{ asset('assets/libs/apexcharts/apexcharts.min.js') }}"></script>

    <style>
        :root {
            --orsan-green: #1a4d2e;
            --orsan-green-light: #eef5f0;
            --orsan-brown: #8b5a2b;
            --orsan-brown-light: #fdf8f3;
            --orsan-gold: #c58a44;
            --border-color: #d8e3dc;
            --bg-muted: #f8fafc;
        }

        * {
            box-sizing: border-box;
            font-family: 'Vazirmatn', Tahoma, sans-serif;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            background-color: #cbd5e1;
            margin: 0;
            padding: 0 0 24px 0;
            color: #1e293b;
            direction: rtl;
            text-align: right;
            font-size: 9.5px;
            line-height: 1.4;
        }

        /* نوار باریک انتخاب تب‌ها در بالای صفحه (مخفی در چاپ) */
        .slim-toolbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: #102a1b;
            color: #f8fafc;
            padding: 8px 20px;
            margin-bottom: 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            border-bottom: 2px solid var(--orsan-gold);
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.25);
        }

        .toolbar-tabs {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            font-size: 11px;
        }

        .toolbar-title {
            color: #86efac;
            font-weight: 800;
            margin-left: 4px;
        }

        .tab-check {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: rgba(255, 255, 255, 0.09);
            padding: 4px 9px;
            border-radius: 6px;
            cursor: pointer;
            user-select: none;
            border: 1px solid rgba(255, 255, 255, 0.14);
            transition: background 0.15s ease;
        }

        .tab-check:hover {
            background: rgba(255, 255, 255, 0.18);
        }

        .tab-check input[type="checkbox"] {
            accent-color: #10b981;
            width: 14px;
            height: 14px;
            cursor: pointer;
            margin: 0;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .btn-toolbar {
            border: none;
            padding: 6px 13px;
            border-radius: 6px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-select-all {
            background: rgba(255, 255, 255, 0.15);
            color: #f1f5f9;
        }

        .btn-print {
            background: #10b981;
            color: #ffffff;
        }

        .btn-close {
            background: var(--orsan-brown);
            color: #ffffff;
        }

        /* قاب استاندارد برگه A4 عمودی */
        .a4-page {
            width: 210mm;
            min-height: 296mm;
            margin: 0 auto 18px auto;
            background: #ffffff;
            padding: 8mm 10mm;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.18);
            border-radius: 8px;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .a4-page.is-excluded,
        .is-hidden-sub {
            display: none !important;
        }

        /* سربرگ سازمانی و لوگو */
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--orsan-green);
            padding-bottom: 5px;
            margin-bottom: 7px;
        }
        .header-brand-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .header-logo {
            width: 56px;
            height: 56px;
            object-fit: contain;
        }
        .header-brand .company {
            font-size: 12px;
            font-weight: 900;
            color: var(--orsan-green);
            display: block;
        }
        .header-brand .sub {
            font-size: 8px;
            font-weight: 700;
            color: var(--orsan-brown);
        }
        .header-center {
            text-align: center;
        }
        .header-center .title {
            font-size: 12.5px;
            font-weight: 900;
            color: var(--orsan-green);
        }
        .header-center .period-badge {
            display: inline-block;
            background: var(--orsan-brown);
            color: #ffffff;
            padding: 1.5px 10px;
            border-radius: 12px;
            font-size: 8.5px;
            font-weight: 700;
            margin-top: 2px;
        }
        .header-meta {
            text-align: left;
            font-size: 8.5px;
            color: #475569;
            line-height: 1.5;
        }
        .header-tab-tag {
            display: inline-block;
            background: var(--orsan-green-light);
            color: var(--orsan-green);
            border: 1px solid var(--border-color);
            font-weight: 800;
            padding: 1px 7px;
            border-radius: 4px;
            margin-bottom: 2px;
        }

        /* نوار شناسنامه مشترک */
        .customer-info-box {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 4px 10px;
            background: var(--bg-muted);
            border: 1px solid var(--border-color);
            border-right: 4px solid var(--orsan-green);
            border-radius: 7px;
            padding: 5px 9px;
            margin-bottom: 7px;
            font-size: 8.5px;
        }

        /* کارت‌های KPI */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 7px;
            margin-bottom: 7px;
        }
        .kpi-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-top: 3px solid var(--orsan-green);
            border-radius: 7px;
            padding: 5px 7px;
            text-align: center;
            box-shadow: 0 2px 6px rgba(26, 77, 46, .04);
        }
        .kpi-card.brown { border-top-color: var(--orsan-brown); }
        .kpi-card.gold  { border-top-color: var(--orsan-gold); }
        .kpi-label {
            font-size: 8px;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 1px;
        }
        .kpi-number {
            font-size: 12px;
            font-weight: 900;
            color: #0f172a;
            display: inline-block;
            font-variant-numeric: tabular-nums;
        }
        .kpi-unit {
            font-size: 7.5px;
            color: #64748b;
            display: block;
        }

        /* سرتیتر بخش‌ها */
        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(to left, var(--orsan-green-light), #ffffff 78%);
            border-right: 4px solid var(--orsan-green);
            border-bottom: 1px solid var(--border-color);
            border-radius: 0 6px 6px 0;
            padding: 4px 8px;
            margin: 6px 0 5px 0;
            font-size: 9.5px;
            font-weight: 800;
            color: var(--orsan-green);
        }
        .section-title.brown-bar {
            background: linear-gradient(to left, var(--orsan-brown-light), #ffffff 78%);
            border-right-color: var(--orsan-brown);
            color: var(--orsan-brown);
        }

        /* شبکه‌های چیدمان */
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 6px;
        }
        .grid-cost {
            display: grid;
            grid-template-columns: 56% 42.5%;
            justify-content: space-between;
            align-items: stretch;
            margin-bottom: 6px;
        }
        .grid-lf {
            display: grid;
            grid-template-columns: 35% 63.5%;
            justify-content: space-between;
            align-items: stretch;
            margin-bottom: 6px;
        }
        .chart-box {
            border: 1px solid var(--border-color);
            border-radius: 7px;
            padding: 4px 6px;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .chart-box-header {
            font-size: 8.5px;
            font-weight: 800;
            color: var(--orsan-brown);
            text-align: center;
            border-bottom: 1px dashed var(--border-color);
            padding-bottom: 3px;
            margin-bottom: 3px;
        }

        /* جداول استاندارد */
        table.report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }
        table.report-table th,
        table.report-table td {
            border: 1px solid var(--border-color);
            padding: 3.5px 5px;
            text-align: center;
            font-size: 8.8px;
        }
        table.report-table th {
            background-color: var(--orsan-green);
            color: #ffffff;
            font-weight: 700;
            font-size: 8.3px;
        }
        table.report-table.brown-header th {
            background-color: var(--orsan-brown);
        }
        table.report-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-start { text-align: right !important; }
        .num-cell {
            font-weight: 700;
            font-size: 9px;
            display: inline-block;
            font-variant-numeric: tabular-nums;
        }
        .grand-total-row {
            background-color: var(--orsan-green-light) !important;
            font-weight: 900 !important;
        }
        .grand-total-row td {
            font-size: 9px !important;
            color: var(--orsan-green);
            border-top: 1.5px solid var(--orsan-green);
        }

        /* باکس‌های وضعیت فنی */
        .tech-status-box {
            border: 1px solid var(--border-color);
            border-right: 4px solid var(--orsan-green);
            border-radius: 7px;
            padding: 5px 8px;
            background: #f8fafc;
            font-size: 8.8px;
            line-height: 1.55;
        }
        .tech-status-box.danger {
            border-right-color: #dc2626;
            background: #fef2f2;
        }

        /* بج‌های وضعیت */
        .status-badge {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 999px;
            font-size: 7.8px;
            font-weight: 700;
        }
        .status-matched  { background: #dcfce7; color: #166534; }
        .status-minor    { background: #e0f2fe; color: #075985; }
        .status-mismatch { background: #fee2e2; color: #991b1b; }

        /* استایل صفحه تحلیل مدیریتی هوشمند */
        .exec-summary-box {
            background: #f8fafc;
            border: 1px solid var(--border-color);
            border-right: 4px solid var(--orsan-green);
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 10px;
        }
        .exec-summary-title {
            font-size: 10.5px;
            font-weight: 900;
            color: var(--orsan-green);
            margin-bottom: 4px;
        }
        .exec-summary-text {
            font-size: 9.5px;
            color: #1e293b;
            line-height: 1.85;
            text-align: justify;
        }
        .insights-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            margin-bottom: 10px;
        }
        .insight-card {
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            padding: 8px 10px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            break-inside: avoid;
        }
        .insight-card.is-full-span {
            grid-column: span 2;
        }
        .insight-card.type-positive { background: #f0fdf4; border-color: #bbf7d0; }
        .insight-card.type-warning  { background: #fef2f2; border-color: #fecaca; }
        .insight-card.type-action   { background: #fffbeb; border-color: #fde68a; }

        .insight-symbol {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 11px;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .type-positive .insight-symbol { background: #dcfce7; color: #15803d; }
        .type-warning  .insight-symbol { background: #fee2e2; color: #b91c1c; }
        .type-action   .insight-symbol { background: #fef3c7; color: #b45309; }

        .insight-body strong {
            display: block;
            font-size: 10px;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .insight-body p {
            margin: 0;
            font-size: 9px;
            color: #475569;
            line-height: 1.7;
            text-align: justify;
        }

        /* فوتر پایین هر برگه */
        .page-footer {
            border-top: 1px solid var(--border-color);
            padding-top: 4px;
            margin-top: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 8px;
            color: #64748b;
        }

        /* استایل صفحه نرخ‌های دوره */
        #page-period-rates .period-rate-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        #page-period-rates .card { break-inside: avoid; }
        #page-period-rates .card + .card { margin-top: 10px; }
        #page-period-rates .avatar { display: none; }
        #page-period-rates .rate-summary { margin-bottom: 12px; }
        #page-period-rates .rate-summary small { display: none; }
        #page-period-rates .rate-summary .badge { display: block; font-size: 10px; margin: 4px 0; }
        #page-period-rates .rate-band-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 6px; }
        #page-period-rates .rate-kpi-card { padding: 6px 8px; border: 1px solid #d9e2dd; border-radius: 4px; font-size: 11px; }
        #page-period-rates .rate-kpi-card .align-items-baseline { display: flex; align-items: baseline; justify-content: space-between; gap: 4px; }
        #page-period-rates .rate-kpi-card bdi { font-size: 14px; font-weight: bold; }
        #page-period-rates .rate-kpi-card .fs-11 { font-size: 9px; color: #475569; }
        #page-period-rates .rate-kpi-card .progress { background: #e3ebe5; margin-top: 4px; border-radius: 3px; overflow: hidden; }
        #page-period-rates .rate-kpi-card .progress-bar { height: 100%; background: var(--orsan-green); }
        #page-period-rates h3 { margin: 0; padding: 5px 8px; color: white; background: var(--orsan-green); font-size: 11px; }
        #page-period-rates table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 10px; }
        #page-period-rates th, #page-period-rates td { padding: 4px; border: 1px solid #d9e2dd; text-align: center; }
        #page-period-rates th:first-child { width: 43%; text-align: start; }
        #page-period-rates thead { background: #edf3ef; }
        #page-period-rates .text-success { color: #17623b; }
        #page-period-rates .text-danger { color: #ac2525; }

        /* تنظیمات دقیق پرینت A4 عمودی */
        @page {
            size: A4 portrait;
            margin: 0;
        }

        @media print {
            html, body {
                width: 210mm;
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .a4-page {
                margin: 0 !important;
                padding: 7mm 9mm !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                width: 210mm !important;
                min-height: 296mm !important;
                height: auto !important;
                overflow: visible !important;
            }
            .a4-page:not(.is-last-visible) {
                page-break-after: always;
                break-after: page;
            }
            .a4-page.is-last-visible {
                page-break-after: auto;
                break-after: auto;
            }
        }
    </style>
</head>
<body>

@php
    if (!function_exists('to_fa')) {
        function to_fa($number, $decimals = 0, $withSign = false) {
            $faDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
            $enDigits = ['0','1','2','3','4','5','6','7','8','9'];

            if ($number === null || $number === '') return '۰';

            if (!is_numeric($number)) {
                return str_replace($enDigits, $faDigits, (string) $number);
            }

            $val = (float) $number;
            $sign = '';
            if ($val < 0) {
                $sign = "\u{200E}-";
            } elseif ($withSign && $val > 0) {
                $sign = "\u{200E}+";
            }

            $formatted = number_format(abs($val), $decimals, '.', ',');
            return $sign . str_replace($enDigits, $faDigits, $formatted);
        }
    }

    $periodTitle      = $period->name ?? ($period->month_name . ' ' . $period->year);
    $printDate        = function_exists('verta') ? to_fa(verta()->format('Y/m/d')) : to_fa(now()->format('Y/m/d'));
    $costPercentages  = $costPerKw->percent();
    $totalAllCosts    = array_sum(array_column($costPercentages, 'price'));
    $costChartLabels  = array_keys(array_filter($costPercentages, fn($i) => ($i['price'] ?? 0) > 0));
    $costChartSeries  = array_values(array_map(fn($i) => round($i['price']), array_filter($costPercentages, fn($i) => ($i['price'] ?? 0) > 0)));
    $savingPercent    = round((float) $profit->electricPriceBenefitPercent(), 1);
    $totalProfitVal   = (float) $profit->totalProfit();
    $profitPercent    = round((float) $profit->totalBenefitPercent(), 1);
    $lfSummary        = $bill->loadFactorSummary();
    $periodDays       = (int) ($rate->dayCount() ?: 30);
    $periodHours      = $periodDays * 24;
    $consumPercents   = $bill->consum->percent();
    $hasDemandAbuse   = $bill->hasDemandAbuse();
    $hasDemandPenalty = $bill->hasDemandPenalty();
    $niabatAmounts    = $niabatCalculator->amount();
    $niabatRates      = $rate->niabatRate();
    $niabatPrices     = $niabatCalculator->price();
    $diffAmounts      = $diffCalculator->amount();
    $diffRates        = $rate->differnceRate();
    $diffPrices       = $diffCalculator->price();
    $renewable        = $bill->purchases ? $bill->purchases->renewable() : \App\ValueObjects\PurchaseData::empty();
    $purchaseTypes    = \App\Models\Purchase::TYPE_TITLE;

    $baseBillWithoutPurchases = $profit->billWithoutAnyPurchase();
    $costWithoutPurchases     = $baseBillWithoutPurchases->currentPeriodTotal()
        + ($bill->isUnifiedBill() ? 0 : $costPerKw->getTransitCostWithTax());
@endphp

{{-- نوار باریک انتخاب تب‌ها در بالای گزارش --}}
<div class="slim-toolbar no-print">
    <div class="toolbar-tabs">
        <span class="toolbar-title">انتخاب تب‌های چاپ:</span>
        <label class="tab-check"><input type="checkbox" id="chk-tab-1" data-sub="sec-tab-consumption" checked onchange="syncPrintPages()"> ۱. مصارف انرژی</label>
        <label class="tab-check"><input type="checkbox" id="chk-tab-2" data-sub="sec-tab-loadfactor" checked onchange="syncPrintPages()"> ۲. دیماند و ضریب بار</label>
        <label class="tab-check"><input type="checkbox" data-target="page-bill-costs" checked onchange="syncPrintPages()"> ۳. ریز هزینه‌ها</label>
        <label class="tab-check"><input type="checkbox" data-target="page-purchases" checked onchange="syncPrintPages()"> ۴. بورس و دوجانبه</label>
        <label class="tab-check"><input type="checkbox" data-target="page-cost-analysis" checked onchange="syncPrintPages()"> ۵. بهای تمام‌شده</label>
        <label class="tab-check"><input type="checkbox" data-target="page-audit" checked onchange="syncPrintPages()"> ۶. صحت‌سنجی و ممیزی</label>
        <label class="tab-check"><input type="checkbox" data-target="page-analysis" checked onchange="syncPrintPages()"> ۷. تحلیل هوشمند</label>
        <label class="tab-check"><input type="checkbox" data-target="page-period-rates" checked onchange="syncPrintPages()"> ۸. نرخ‌های دوره</label>
    </div>

    <div class="toolbar-actions">
        <button type="button" id="btn-toggle-all" onclick="toggleAllTabs()" class="btn-toolbar btn-select-all">لغو انتخاب همه</button>
        <button type="button" onclick="window.print()" class="btn-toolbar btn-print">
            <i class="ri-printer-line"></i> چاپ / ذخیره PDF
        </button>
        <button type="button" onclick="window.close()" class="btn-toolbar btn-close">بستن</button>
    </div>
</div>


{{-- ================================================================================= --}}
{{-- صفحه ۱ (ترکیب تب ۱ و تب ۲): مصارف انرژی + پایش دیماند و ضریب بار --}}
{{-- ================================================================================= --}}
<section class="a4-page" id="page-consum-lf">
    <div>
        <div class="report-header">
            <div class="header-brand-wrap">
                <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="اُرسان" class="header-logo">
                <div class="header-brand">
                    <span class="company">کاوشگران انرژی اُرسان</span>
                    <span class="sub">سامانه تخصصی پایش، تحلیل و ممیزی برق صنعتی</span>
                </div>
            </div>
            <div class="header-center">
                <div class="title">گزارش جامع تحلیل صورتحساب و ممیزی انرژی</div>
                <span class="period-badge">دوره {{ $periodTitle }} ({{ to_fa($periodDays) }} روزه)</span>
            </div>
            <div class="header-meta">
                <span class="header-tab-tag" id="badge-consum-lf">تب ۱ و ۲: مصارف، دیماند و ضریب بار</span>
                <div><strong>تاریخ گزارش:</strong> {{ $printDate }}</div>
                <div><strong>شناسه قبض:</strong> {{ to_fa($customer->bill_identifier ?? '-') }}</div>
                <div class="page-counter"></div>
            </div>
        </div>

        <div class="customer-info-box">
            <div><strong>نام مشترک:</strong> {{ $customer->name }}</div>
            <div><strong>ساختار قبض:</strong> {{ $bill->isUnifiedBill() ? 'تجمیعی (یکجا)' : 'انرژی و ترانزیت مجزا' }}</div>
            <div><strong>ساعات دوره:</strong> {{ to_fa($periodHours) }} ساعت</div>
            <div>
                <strong>وضعیت ممیزی:</strong>
                <span class="status-badge {{ ($audit->isAudited && (!$audit->hasOfficialTransitBill || $audit->isTransitAudited)) ? 'status-matched' : 'status-mismatch' }}">
                    {{ ($audit->isAudited && (!$audit->hasOfficialTransitBill || $audit->isTransitAudited)) ? 'تأیید جامع' : 'نیاز به بررسی' }}
                </span>
            </div>
            <div><strong>قدرت قراردادی:</strong> {{ to_fa($bill->contractPower()) }} kW</div>
            <div><strong>دیماند ماکزیمم:</strong> {{ to_fa($bill->maxDemand()) }} kW</div>
            <div><strong>توان متوسط:</strong> {{ to_fa($bill->consum->averageKWhPerHour($periodDays), 1) }} kW</div>
            <div><strong>ضریب بار (LF):</strong> <span class="status-badge status-minor">٪{{ to_fa($bill->loadFactor(), 1) }}</span></div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-label">ارزش کل سبد انرژی دوره</div>
                <div class="kpi-number">{{ to_fa($totalAllCosts) }}</div>
                <span class="kpi-unit">ریال (انرژی، ترانزیت و خرید)</span>
            </div>
            <div class="kpi-card brown">
                <div class="kpi-label">بهای تمام‌شده هر کیلووات‌ساعت</div>
                <div class="kpi-number" style="color: var(--orsan-brown);">{{ to_fa($costPerKw->cost(), 1) }}</div>
                <span class="kpi-unit">ریال به ازای هر kWh مصرفی</span>
            </div>
            <div class="kpi-card gold">
                <div class="kpi-label">سود خالص سبد خرید</div>
                <div class="kpi-number" style="color: {{ $totalProfitVal >= 0 ? '#15803d' : '#b91c1c' }};">
                    {{ to_fa($totalProfitVal, 0, true) }}
                </div>
                <span class="kpi-unit">کاهش هزینه کل سبد: {{ to_fa($profitPercent, 1, true) }}٪</span>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">صرفه‌جویی در انرژی پایه شبکه</div>
                <div class="kpi-number" style="color: {{ $savingPercent >= 0 ? '#15803d' : '#b91c1c' }};">
                    {{ to_fa($savingPercent, 1, true) }}٪
                </div>
                <span class="kpi-unit">نسبت به تأمین ۱۰۰٪ از شبکه</span>
            </div>
        </div>

        {{-- ======================== بخش تب ۱: مصارف انرژی (اکتیو و راکتیو) ======================== --}}
        <div id="sec-tab-consumption">
            <div class="section-title">
                <span>۱. تفکیک مصارف انرژی اکتیو در بازه‌های زمانی و وضعیت توان راکتیو</span>
                @if(isset($change) && $change !== null)
                    <span style="font-size: 8px; color: var(--orsan-brown);">
                        تغییر مصرف نسبت به دوره قبل: {{ to_fa($change, 1, true) }}٪
                    </span>
                @endif
            </div>

            <div class="grid-cost">
                <div>
                    <table class="report-table">
                        <thead>
                        <tr>
                            <th class="text-start">بازه زمانی</th>
                            <th>مصرف (kWh)</th>
                            <th>سهم مصرف</th>
                            <th>توان متوسط (kW)</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($rows as $row)
                            @php
                                $bandKwh = (float) ($bill->consum->{$row['key']} ?? 0);
                                $bandPct = $consumPercents[$row['key']] ?? 0;
                            @endphp
                            <tr>
                                <td class="text-start"><strong>{{ $row['label'] }}</strong></td>
                                <td><span class="num-cell">{{ to_fa($bandKwh) }}</span></td>
                                <td>٪{{ to_fa($bandPct, 1) }}</td>
                                <td><span class="num-cell">{{ to_fa($periodHours > 0 ? $bandKwh / $periodHours : 0, 1) }}</span></td>
                            </tr>
                        @endforeach
                        <tr class="grand-total-row">
                            <td class="text-start">جمع کل مصرف اکتیو دوره</td>
                            <td><span class="num-cell">{{ to_fa($bill->consum->total()) }}</span></td>
                            <td>۱۰۰٪</td>
                            <td><span class="num-cell">{{ to_fa($bill->consum->averageKWhPerHour($periodDays), 1) }}</span></td>
                        </tr>
                        </tbody>
                    </table>
                </div>

                <div class="chart-box">
                    <div class="chart-box-header">توزیع گرافیکی مصرف در بازه‌ها (kWh)</div>
                    <div id="pdf-pie-consum" style="min-height: 125px;"></div>
                </div>
            </div>

            <table class="report-table brown-header">
                <thead>
                <tr>
                    <th>مصرف راکتیو (kVARh)</th>
                    <th>ضریب توان (Cos &Phi;)</th>
                    <th>ضریب زیان راکتیو</th>
                    <th>مبلغ جریمه راکتیو (ریال)</th>
                    <th>وضعیت بانک خازنی</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td><span class="num-cell">{{ to_fa($bill->reactiveKvarh()) }}</span></td>
                    <td>
                        <span class="status-badge {{ $bill->cosPhi() >= 0.90 ? 'status-matched' : 'status-mismatch' }}">
                            {{ to_fa($bill->cosPhi(), 3) }}
                        </span>
                    </td>
                    <td><span class="num-cell">{{ to_fa($bill->details['loss_factor'] ?? 0, 4) }}</span></td>
                    <td>
                        <span class="num-cell" style="color: {{ $bill->reactivePrice > 0 ? '#b91c1c' : '#15803d' }};">
                            {{ to_fa($bill->reactivePrice) }}
                        </span>
                    </td>
                    <td>
                        <span class="status-badge {{ $bill->isReactiveHealthy() ? 'status-matched' : 'status-mismatch' }}">
                            {{ $bill->isReactiveHealthy() ? 'سالم و بدون جریمه (Cos Φ ≥ 0.90)' : 'افت ضریب توان؛ نیازمند سرویس خازن' }}
                        </span>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>

        {{-- ======================== بخش تب ۲: پایش دیماند و ضریب بار ======================== --}}
        <div id="sec-tab-loadfactor">
            <div class="section-title brown-bar">
                <span>۲. تحلیل مهندسی دیماند، قدرت قراردادی و ضریب بار (Load Factor)</span>
                <span style="font-size: 8px; color: var(--orsan-brown);">
                    وضعیت بهره‌وری بار: {{ $lfSummary['status_label'] ?? 'متعادل' }}
                </span>
            </div>

            <table class="report-table">
                <thead>
                <tr>
                    <th>قدرت قراردادی (kW)</th>
                    <th>دیماند ماکزیمم (kW)</th>
                    <th>ظرفیت رزرو / مازاد (kW)</th>
                    <th>توان متوسط دوره (kW)</th>
                    <th>ضریب بار (Load Factor)</th>
                    <th>جریمه تجاوز از قدرت (ریال)</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td><span class="num-cell">{{ to_fa($bill->contractPower()) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($bill->maxDemand()) }}</span></td>
                    <td>
                        @if($hasDemandAbuse)
                            <span class="status-badge status-mismatch">{{ to_fa($bill->excessDemand(), 0, true) }} مازاد</span>
                        @else
                            <span class="status-badge status-matched">{{ to_fa(max(0, $bill->contractPower() - $bill->maxDemand())) }} رزرو</span>
                        @endif
                    </td>
                    <td><span class="num-cell">{{ to_fa($bill->consum->averageKWhPerHour($periodDays), 1) }}</span></td>
                    <td><span class="num-cell" style="color: var(--orsan-green);">٪{{ to_fa($bill->loadFactor(), 1) }}</span></td>
                    <td>
                        <span class="num-cell" style="color: {{ $bill->abuseOfPowerPrice > 0 ? '#b91c1c' : '#15803d' }};">
                            {{ to_fa($bill->abuseOfPowerPrice) }}
                        </span>
                    </td>
                </tr>
                </tbody>
            </table>

            <div class="grid-lf">
                <div class="chart-box" style="align-items: center;">
                    <div class="chart-box-header" style="width: 100%;">گیج ضریب بار (بار متوسط به پیک)</div>
                    <div id="pdf-lf-gauge" style="min-height: 120px; width: 100%;"></div>
                    <div style="text-align: center; font-size: 8.5px; color: #475569; margin-top: -6px;">
                        ضریب بار دوره: <strong>٪{{ to_fa($bill->loadFactor(), 1) }}</strong>
                    </div>
                </div>

                <div class="chart-box">
                    <div class="chart-box-header">مقایسه دیماند ماکزیمم با قدرت مجاز قراردادی و توان متوسط (kW)</div>
                    <div id="pdf-lf-hierarchy" style="min-height: 120px;"></div>
                </div>
            </div>

            <div class="tech-status-box {{ $hasDemandAbuse ? 'danger' : '' }}">
                <div style="display: flex; justify-content: space-between; margin-bottom: 2px;">
                    <strong style="color: {{ $hasDemandAbuse ? '#991b1b' : '#1a4d2e' }};">نتیجه پایش سقف قدرت قراردادی:</strong>
                    <span class="status-badge {{ $hasDemandAbuse ? 'status-mismatch' : 'status-matched' }}">
                        @if($hasDemandAbuse)
                            {{ $hasDemandPenalty ? 'تجاوز از قدرت؛ جریمه محاسبه شد' : 'تجاوز از قدرت؛ جریمه اعمال نشد' }}
                        @else
                            منطبق بر قرارداد (بدون تجاوز)
                        @endif
                    </span>
                </div>
                @if($hasDemandAbuse)
                    <div>
                        حداکثر دیماند ثبت‌شده ({{ to_fa($bill->maxDemand()) }} kW) به میزان <strong>{{ to_fa($bill->excessDemand()) }} کیلووات</strong> از سقف قدرت قراردادی ({{ to_fa($bill->contractPower()) }} kW) فراتر رفته است.
                        @if($hasDemandPenalty)
                            مبلغ جریمه تجاوز از قدرت محاسبه‌شده در این دوره <strong>{{ to_fa($bill->abuseOfPowerPrice) }} ریال</strong> می‌باشد.
                        @else
                            با وجود عبور دیماند از مرز قراردادی، جریمه در صورتحساب لحاظ نشده و مبلغ آن <strong>صفر ریال</strong> است.
                        @endif
                    </div>
                @else
                    <div>
                        حداکثر توان برداشتی کارخانه در این دوره ({{ to_fa($bill->maxDemand()) }} kW) در محدوده مجاز قرارداد ({{ to_fa($bill->contractPower()) }} kW) قرار داشته و <strong>{{ to_fa(max(0, $bill->contractPower() - $bill->maxDemand())) }} کیلووات</strong> ظرفیت رزرو امن باقی مانده است.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="page-footer">
        <span>سامانه مدیریت و ممیزی انرژی صنعتی اُرسان — مشترک: {{ $customer->name }} ({{ $periodTitle }})</span>
        <span class="page-counter-footer"></span>
    </div>
</section>


{{-- ================================================================================= --}}
{{-- صفحه بعد (تب ۳): ریز هزینه‌های صورتحساب (نیابت، مابه‌التفاوت و سرفصل‌های قبض) --}}
{{-- ================================================================================= --}}
<section class="a4-page" id="page-bill-costs">
    <div>
        <div class="report-header">
            <div class="header-brand-wrap">
                <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="اُرسان" class="header-logo">
                <div class="header-brand">
                    <span class="company">کاوشگران انرژی اُرسان</span>
                    <span class="sub">پیوست محاسباتی: ریز اقلام صورتحساب انرژی شبکه و ترانزیت</span>
                </div>
            </div>
            <div class="header-center">
                <div class="title">ریز هزینه‌های صورتحساب انرژی و ترانزیت</div>
                <span class="period-badge">{{ $customer->name }} | دوره {{ $periodTitle }}</span>
            </div>
            <div class="header-meta">
                <span class="header-tab-tag">تب ۳: ریز هزینه‌ها</span>
                <div><strong>تاریخ گزارش:</strong> {{ $printDate }}</div>
                <div><strong>ساختار قبض:</strong> {{ $bill->isUnifiedBill() ? 'تجمیعی' : 'مجزا' }}</div>
                <div class="page-counter"></div>
            </div>
        </div>

        <div class="section-title" style="margin-top: 0;">
            <span>الف) محاسبه بهای انرژی تأمین‌شده از شبکه (نیابت) به تفکیک بازه‌ها</span>
            <span style="font-size: 8px; color: #64748b;">مبالغ به ریال</span>
        </div>
        <table class="report-table">
            <thead>
            <tr>
                <th class="text-start">بازه زمانی</th>
                <th>انرژی مشمول نیابت (kWh)</th>
                <th>نرخ نیابت (ریال/kWh)</th>
                <th>مبلغ محاسبه‌شده (ریال)</th>
            </tr>
            </thead>
            <tbody>
            @foreach($rows as $row)
                <tr>
                    <td class="text-start"><strong>{{ $row['label'] }}</strong></td>
                    <td><span class="num-cell">{{ to_fa($niabatAmounts[$row['key']] ?? 0) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($niabatRates[$row['key']] ?? 0) }}</span></td>
                    <td><span class="num-cell" style="color: var(--orsan-green);">{{ to_fa($niabatPrices[$row['key']] ?? 0) }}</span></td>
                </tr>
            @endforeach
            <tr class="grand-total-row">
                <td class="text-start">مجموع بهای انرژی شبکه (نیابت)</td>
                <td><span class="num-cell">{{ to_fa(array_sum($niabatAmounts)) }}</span></td>
                <td>—</td>
                <td><span class="num-cell">{{ to_fa($bill->niabatPrice) }}</span></td>
            </tr>
            </tbody>
        </table>

        <div class="section-title brown-bar">
            <span>ب) محاسبه مابه‌التفاوت اجرای مقررات به تفکیک بازه‌ها</span>
            <span style="font-size: 8px; color: var(--orsan-brown);">مبالغ به ریال</span>
        </div>
        <table class="report-table brown-header">
            <thead>
            <tr>
                <th class="text-start">بازه زمانی</th>
                <th>انرژی مشمول مابه‌التفاوت (kWh)</th>
                <th>نرخ مابه‌التفاوت (ریال/kWh)</th>
                <th>مبلغ محاسبه‌شده (ریال)</th>
            </tr>
            </thead>
            <tbody>
            @foreach($rows as $row)
                <tr>
                    <td class="text-start"><strong>{{ $row['label'] }}</strong></td>
                    <td><span class="num-cell">{{ to_fa($diffAmounts[$row['key']] ?? 0) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($diffRates[$row['key']] ?? 0) }}</span></td>
                    <td><span class="num-cell" style="color: var(--orsan-brown);">{{ to_fa($diffPrices[$row['key']] ?? 0) }}</span></td>
                </tr>
            @endforeach
            <tr class="grand-total-row">
                <td class="text-start">مجموع مابه‌التفاوت اجرای مقررات</td>
                <td><span class="num-cell">{{ to_fa(array_sum($diffAmounts)) }}</span></td>
                <td>—</td>
                <td><span class="num-cell">{{ to_fa($bill->differencePrice) }}</span></td>
            </tr>
            </tbody>
        </table>

        <div class="section-title">
            <span>ج) خلاصه سرفصل‌های مالی صورتحساب انرژی و ترانزیت دوره</span>
            <span style="font-size: 8px; color: #64748b;">مبنای توان ترانزیت: {{ to_fa($bill->transit?->amountCalculate() ?? 0) }} kW</span>
        </div>
        <table class="report-table">
            <thead>
            <tr>
                <th class="text-start" style="width: 65%;">شرح سرفصل محاسبه‌شده در سیستم</th>
                <th style="width: 35%;">مبلغ محاسبه‌شده (ریال)</th>
            </tr>
            </thead>
            <tbody>
            @foreach($audit->items as $item)
                <tr class="{{ !empty($item['is_grand']) ? 'grand-total-row' : '' }}">
                    <td class="text-start"><strong>{{ $item['label'] }}</strong></td>
                    <td><span class="num-cell">{{ to_fa($item['calc']) }}</span></td>
                </tr>
            @endforeach
            @if(!$bill->isUnifiedBill() && $bill->transitTotalPrice() > 0)
                <tr class="grand-total-row">
                    <td class="text-start">جمع کل فاکتور ترانزیت برق (با احتساب مالیات)</td>
                    <td><span class="num-cell">{{ to_fa($bill->transitTotalPrice()) }}</span></td>
                </tr>
            @endif
            </tbody>
        </table>
    </div>

    <div class="page-footer">
        <span>سامانه مدیریت و ممیزی انرژی صنعتی اُرسان — مشترک: {{ $customer->name }} ({{ $periodTitle }})</span>
        <span class="page-counter-footer"></span>
    </div>
</section>


{{-- ================================================================================= --}}
{{-- صفحه بعد (تب ۴): معاملات بورس و دوجانبه (+ انرژی تجدیدپذیر ماده ۱۶) --}}
{{-- ================================================================================= --}}
<section class="a4-page" id="page-purchases">
    <div>
        <div class="report-header">
            <div class="header-brand-wrap">
                <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="اُرسان" class="header-logo">
                <div class="header-brand">
                    <span class="company">کاوشگران انرژی اُرسان</span>
                    <span class="sub">پیوست اقتصادی: جزئیات قراردادهای دوجانبه و بورس، ماده ۱۶ و تحلیل سود</span>
                </div>
            </div>
            <div class="header-center">
                <div class="title">تحلیل جامع خرید دوجانبه، بورس انرژی و سودآوری سبد خرید</div>
                <span class="period-badge">{{ $customer->name }} | دوره {{ $periodTitle }}</span>
            </div>
            <div class="header-meta">
                <span class="header-tab-tag">تب ۴: بورس و دوجانبه</span>
                <div><strong>تاریخ گزارش:</strong> {{ $printDate }}</div>
                <div><strong>تعداد قراردادها:</strong> {{ to_fa($consumption->purchases->count()) }} مورد</div>
                <div class="page-counter"></div>
            </div>
        </div>

        <div class="section-title" style="margin-top: 0;">
            <span>الف) جدول تفصیلی بسته‌های خرید انرژی (دوجانبه، بورس و سبز) به تفکیک بازه‌ها</span>
        </div>
        <table class="report-table">
            <thead>
            <tr>
                <th>ردیف</th>
                <th class="text-start">نوع قرارداد خرید</th>
                <th>میان‌باری</th>
                <th>نرخ میان</th>
                <th>اوج‌بار</th>
                <th>نرخ اوج</th>
                <th>کم‌باری</th>
                <th>نرخ کم</th>
                <th>اوج جمعه</th>
                <th>مجموع (kWh)</th>
                <th>مبلغ خالص (ریال)</th>
                <th>مبلغ با مالیات (ریال)</th>
            </tr>
            </thead>
            <tbody>
            @php
                $sumMid = $sumPeak = $sumLow = $sumFriday = $sumTotalKwh = $sumBaseCost = $sumTotalCost = 0;
            @endphp
            @forelse($consumption->purchases as $idx => $purModel)
                @php
                    $pData         = \App\ValueObjects\PurchaseData::fromObject($purModel);
                    $sumMid       += $pData->mid;
                    $sumPeak      += $pData->peak;
                    $sumLow       += $pData->low;
                    $sumFriday    += $pData->friday;
                    $sumTotalKwh  += $pData->total();
                    $sumBaseCost  += $pData->baseCost();
                    $sumTotalCost += $pData->cost();
                @endphp
                <tr>
                    <td>{{ to_fa($idx + 1) }}</td>
                    <td class="text-start"><strong>{{ $purModel->type_title }}</strong></td>
                    <td><span class="num-cell">{{ to_fa($pData->mid) }}</span></td>
                    <td><span class="num-cell">{{ $pData->rateFor('mid') > 0 ? to_fa($pData->rateFor('mid')) : '-' }}</span></td>
                    <td><span class="num-cell">{{ to_fa($pData->peak) }}</span></td>
                    <td><span class="num-cell">{{ $pData->rateFor('peak') > 0 ? to_fa($pData->rateFor('peak')) : '-' }}</span></td>
                    <td><span class="num-cell">{{ to_fa($pData->low) }}</span></td>
                    <td><span class="num-cell">{{ $pData->rateFor('low') > 0 ? to_fa($pData->rateFor('low')) : '-' }}</span></td>
                    <td><span class="num-cell">{{ to_fa($pData->friday) }}</span></td>
                    <td><span class="num-cell" style="color: #15803d;">{{ to_fa($pData->total()) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($pData->baseCost()) }}</span></td>
                    <td><span class="num-cell" style="color: var(--orsan-brown);">{{ to_fa($pData->cost()) }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" style="color: #64748b;">هیچ قرارداد خریدی در این دوره برای مشترک ثبت نشده است.</td>
                </tr>
            @endforelse
            @if($consumption->purchases->count() > 0)
                <tr class="grand-total-row">
                    <td colspan="2" class="text-start">جمع کل قراردادهای خرید دوره</td>
                    <td><span class="num-cell">{{ to_fa($sumMid) }}</span></td>
                    <td>—</td>
                    <td><span class="num-cell">{{ to_fa($sumPeak) }}</span></td>
                    <td>—</td>
                    <td><span class="num-cell">{{ to_fa($sumLow) }}</span></td>
                    <td>—</td>
                    <td><span class="num-cell">{{ to_fa($sumFriday) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($sumTotalKwh) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($sumBaseCost) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($sumTotalCost) }}</span></td>
                </tr>
                @php
                    $buybackByBand = [
                        max(0, $sumMid - $bill->consum->mid),
                        max(0, $sumPeak - $bill->consum->peak),
                        max(0, $sumLow - $bill->consum->low),
                        max(0, $sumFriday - $bill->consum->friday),
                    ];
                @endphp
                <tr>
                    <th colspan="2" scope="row" class="text-start">میزان بازخرید (kWh)</th>
                    @foreach($buybackByBand as $quantity)
                        <td><span class="num-cell">{{ to_fa($quantity) }}</span></td>
                        @unless($loop->last)
                            <td>—</td>
                        @endunless
                    @endforeach
                    <td><strong class="num-cell">{{ to_fa(array_sum($buybackByBand)) }}</strong></td>
                    <td colspan="2">—</td>
                </tr>
            @endif
            </tbody>
        </table>

        @php
            $made16Percent  = $rate ? $rate->made16Percent() : 0;
            $subjectAmount  = round($bill->consum->total() * ($made16Percent / 100));
            $purchasedGreen = $renewable->total();
            $greenRate      = $renewable->rate > 0 ? $renewable->rate : ($purchasedGreen > 0 ? round($renewable->baseCost() / $purchasedGreen) : 0);
            $tavanirGreen   = $rate ? $rate->renewableRate() : 0;
            $greenDiffRate  = $rate ? $rate->renewableDiffRate() : 0;
            $unUsedGreen    = max(0, $purchasedGreen - $subjectAmount);
            $coveredGreen   = min($purchasedGreen, $subjectAmount);
            $greenProfit    = $coveredGreen > 0 ? max(0, ($tavanirGreen - $greenRate) * $coveredGreen) : 0;
        @endphp
        <div class="section-title">
            <span>ب) مشمول ماده ۱۶ قانون جهش تولید (انرژی‌های تجدیدپذیر - تابلوی سبز)</span>
            <span style="font-size: 8.5px; color: var(--orsan-green);">سهم مصوب قانونی دوره: ٪{{ to_fa($made16Percent) }}</span>
        </div>
        <table class="report-table">
            <thead>
            <tr>
                <th>میزان مشمول (kWh)</th>
                <th>میزان خرید سبز (kWh)</th>
                <th>نرخ خرید (ریال)</th>
                <th>نرخ جریمه توانیر (ریال)</th>
                <th>نرخ مابه‌التفاوت (ریال)</th>
                <th>مازاد خرید (kWh)</th>
                <th>سود خرید سبز (ریال)</th>
                <th>مبلغ ماده ۱۶ در قبض (ریال)</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td><span class="num-cell">{{ to_fa($subjectAmount) }}</span></td>
                <td><span class="num-cell" style="color: #15803d;">{{ to_fa($purchasedGreen) }}</span></td>
                <td><span class="num-cell">{{ to_fa($greenRate) }}</span></td>
                <td><span class="num-cell">{{ to_fa($tavanirGreen) }}</span></td>
                <td><span class="num-cell">{{ to_fa($greenDiffRate) }}</span></td>
                <td><span class="num-cell">{{ to_fa($unUsedGreen) }}</span></td>
                <td><span class="num-cell" style="color: #15803d;">{{ to_fa($greenProfit) }}</span></td>
                <td style="background: #fef2f2;"><span class="num-cell" style="color: #b91c1c;">{{ to_fa($bill->renewablePrice) }}</span></td>
            </tr>
            </tbody>
        </table>

        <div class="section-title brown-bar">
            <span>ج) تحلیل جامع سودآوری سبد خریدهای انرژی (مقایسه با تعرفه شبکه سراسری)</span>
            <span style="font-size: 8px; color: var(--orsan-brown);">مبالغ با احتساب مالیات ارزش افزوده (ریال)</span>
        </div>
        @php
            $totalPurchaseAmount = 0;
            $totalPurchaseCost   = 0;
            $totalProfit         = 0;
        @endphp
        <table class="report-table brown-header">
            <thead>
            <tr>
                <th class="text-start">نوع قرارداد</th>
                <th>میزان خرید (kWh)</th>
                <th>نرخ میان</th>
                <th>نرخ اوج</th>
                <th>نرخ کم</th>
                <th>نرخ جمعه</th>
                <th>بهای پرداختی خرید (ریال)</th>
                <th>بهای معادل شبکه (ریال)</th>
                <th>سود خالص خرید (ریال)</th>
                <th>کاهش هزینه (٪)</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($purchaseTypes as $type => $title)
                @php
                    $res    = $profit->result($type);
                    $amt    = (float) ($res->amountPurchase ?? 0);
                    $cost   = (float) ($res->purchaseCost ?? 0);
                    $diff   = (float) ($res->difference ?? 0);
                    $gridEq = $cost + $diff;

                    $hasPurchase  = $amt > 0;
                    $isProfitable = $diff >= 0;

                    $totalPurchaseAmount += $amt;
                    $totalPurchaseCost   += $cost;
                    $totalProfit         += $diff;

                    $rateMid    = is_array($res->rate ?? null) ? ($res->rate['mid'] ?? 0) : ($res->rateMid ?? $res->rate ?? 0);
                    $ratePeak   = is_array($res->rate ?? null) ? ($res->rate['peak'] ?? 0) : ($res->ratePeak ?? $res->rate ?? 0);
                    $rateLow    = is_array($res->rate ?? null) ? ($res->rate['low'] ?? 0) : ($res->rateLow ?? $res->rate ?? 0);
                    $rateFriday = is_array($res->rate ?? null) ? ($res->rate['friday'] ?? 0) : ($res->rateFriday ?? $res->rate ?? 0);
                @endphp
                <tr style="{{ !$hasPurchase ? 'color: #94a3b8;' : '' }}">
                    <td class="text-start"><strong>{{ $title }}</strong></td>
                    <td><span class="num-cell">{{ to_fa($amt) }}</span></td>
                    <td><span class="num-cell">{{ $hasPurchase && $rateMid > 0 ? to_fa($rateMid) : '-' }}</span></td>
                    <td><span class="num-cell">{{ $hasPurchase && $ratePeak > 0 ? to_fa($ratePeak) : '-' }}</span></td>
                    <td><span class="num-cell">{{ $hasPurchase && $rateLow > 0 ? to_fa($rateLow) : '-' }}</span></td>
                    <td><span class="num-cell">{{ $hasPurchase && $rateFriday > 0 ? to_fa($rateFriday) : '-' }}</span></td>
                    <td><span class="num-cell">{{ to_fa($cost) }}</span></td>
                    <td><span class="num-cell">{{ $hasPurchase ? to_fa($gridEq) : '۰' }}</span></td>
                    <td>
                        <span class="num-cell" style="color: {{ $hasPurchase ? ($isProfitable ? '#15803d' : '#b91c1c') : 'inherit' }};">
                            {{ to_fa($diff, 0, $hasPurchase) }}
                        </span>
                    </td>
                    <td>
                        @if($hasPurchase)
                            <span class="status-badge {{ $isProfitable ? 'status-matched' : 'status-mismatch' }}">
                                {{ to_fa($res->percent ?? 0, 1, true) }}٪
                            </span>
                        @else
                            ۰٪
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
            @php
                $isTotalProfitable = $totalProfit >= 0;
                $overallPercent    = method_exists($profit, 'totalBenefitPercent')
                    ? $profit->totalBenefitPercent()
                    : (($totalPurchaseCost + $totalProfit) > 0 ? round(($totalProfit / ($totalPurchaseCost + $totalProfit)) * 100, 1) : 0);
            @endphp
            <tfoot>
            <tr class="grand-total-row">
                <td class="text-start">جمع کل سبد خرید</td>
                <td><span class="num-cell">{{ to_fa($totalPurchaseAmount) }}</span></td>
                <td colspan="4">—</td>
                <td><span class="num-cell">{{ to_fa($totalPurchaseCost) }}</span></td>
                <td><span class="num-cell">{{ to_fa($totalPurchaseCost + $totalProfit) }}</span></td>
                <td>
                    <span class="num-cell" style="color: {{ $isTotalProfitable ? '#15803d' : '#b91c1c' }};">
                        {{ to_fa($totalProfit, 0, true) }}
                    </span>
                </td>
                <td>
                    <span class="status-badge {{ $isTotalProfitable ? 'status-matched' : 'status-mismatch' }}">
                        {{ to_fa($overallPercent, 1, true) }}٪
                    </span>
                </td>
            </tr>
            </tfoot>
        </table>
    </div>

    <div class="page-footer">
        <span>سامانه مدیریت و ممیزی انرژی صنعتی اُرسان — مشترک: {{ $customer->name }} ({{ $periodTitle }})</span>
        <span class="page-counter-footer"></span>
    </div>
</section>


{{-- ================================================================================= --}}
{{-- صفحه بعد (تب ۵): آنالیز بهای تمام‌شده و مقایسه سناریوی خرید --}}
{{-- ================================================================================= --}}
<section class="a4-page" id="page-cost-analysis">
    <div>
        <div class="report-header">
            <div class="header-brand-wrap">
                <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="اُرسان" class="header-logo">
                <div class="header-brand">
                    <span class="company">کاوشگران انرژی اُرسان</span>
                    <span class="sub">پیوست اقتصادی: آنالیز ساختار بهای تمام‌شده و اثربخشی سبد خرید</span>
                </div>
            </div>
            <div class="header-center">
                <div class="title">آنالیز بهای تمام‌شده و مقایسه سناریوهای تأمین</div>
                <span class="period-badge">{{ $customer->name }} | دوره {{ $periodTitle }}</span>
            </div>
            <div class="header-meta">
                <span class="header-tab-tag">تب ۵: بهای تمام‌شده</span>
                <div><strong>تاریخ گزارش:</strong> {{ $printDate }}</div>
                <div><strong>نرخ موثر:</strong> {{ to_fa($costPerKw->cost(), 1) }} ریال/kWh</div>
                <div class="page-counter"></div>
            </div>
        </div>

        <div class="grid-cost">
            <div>
                <div class="section-title" style="margin-top: 0;">
                    <span>الف) ساختار بهای تمام‌شده و سهم هزینه‌های دوره</span>
                </div>
                <table class="report-table">
                    <thead>
                    <tr>
                        <th class="text-start">سرفصل هزینه</th>
                        <th>مبلغ پرداختی (ریال)</th>
                        <th>سهم از کل (٪)</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($costPercentages as $label => $data)
                        <tr>
                            <td class="text-start"><strong>{{ $label }}</strong></td>
                            <td><span class="num-cell">{{ to_fa($data['price'] ?? 0) }}</span></td>
                            <td>٪{{ to_fa($data['percent'] ?? 0, 1) }}</td>
                        </tr>
                    @endforeach
                    <tr class="grand-total-row">
                        <td class="text-start">مجموع کل هزینه‌های جاری تأمین برق</td>
                        <td><span class="num-cell">{{ to_fa($totalAllCosts) }}</span></td>
                        <td>۱۰۰٪</td>
                    </tr>
                    </tbody>
                </table>
            </div>

            <div class="chart-box">
                <div class="chart-box-header">توزیع گرافیکی هزینه‌های سبد انرژی (ریال)</div>
                <div id="pdf-pie-cost" style="min-height: 175px;"></div>
            </div>
        </div>

        <div class="section-title brown-bar" style="margin-top: 10px;">
            <span>ب) تحلیل حساسیت و مقایسه سناریوی فعلی با تأمین ۱۰۰٪ از شبکه سراسری</span>
        </div>

        <div class="chart-box" style="margin-bottom: 8px;">
            <div class="chart-box-header">مقایسه هزینه کل سبد انرژی در دو سناریوی تأمین (ریال)</div>
            <div id="pdf-bar-scenario" style="min-height: 170px;"></div>
        </div>

        <table class="report-table brown-header">
            <thead>
            <tr>
                <th class="text-start">سناریوی تأمین انرژی</th>
                <th>مجموع هزینه سبد (ریال)</th>
                <th>بهای واحد (ریال/kWh)</th>
                <th>تفاوت هزینه (سود / زیان خالص)</th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td class="text-start"><strong>سناریوی ۱: تأمین ۱۰۰٪ برق از شبکه سراسری (بدون خرید بورس/دوجانبه)</strong></td>
                <td><span class="num-cell">{{ to_fa($costWithoutPurchases) }}</span></td>
                <td><span class="num-cell">{{ to_fa($bill->totalActiveConsumption() > 0 ? $costWithoutPurchases / $bill->totalActiveConsumption() : 0, 1) }}</span></td>
                <td>مبنای مقایسه</td>
            </tr>
            <tr>
                <td class="text-start"><strong>سناریوی ۲: وضعیت فعلی (ترکیب خریدهای ثبت‌شده + شبکه سراسری)</strong></td>
                <td><span class="num-cell">{{ to_fa($totalAllCosts) }}</span></td>
                <td><span class="num-cell" style="color: var(--orsan-brown);">{{ to_fa($costPerKw->cost(), 1) }}</span></td>
                <td>
                    <span class="status-badge {{ $totalProfitVal >= 0 ? 'status-matched' : 'status-mismatch' }}">
                        {{ to_fa($totalProfitVal, 0, true) }} ریال ({{ to_fa($profitPercent, 1, true) }}٪)
                    </span>
                </td>
            </tr>
            </tbody>
        </table>
    </div>

    <div class="page-footer">
        <span>سامانه مدیریت و ممیزی انرژی صنعتی اُرسان — مشترک: {{ $customer->name }} ({{ $periodTitle }})</span>
        <span class="page-counter-footer"></span>
    </div>
</section>


{{-- ================================================================================= --}}
{{-- صفحه بعد (تب ۶): صحت‌سنجی و ممیزی اسناد رسمی (توانیر و ترانزیت) --}}
{{-- ================================================================================= --}}
<section class="a4-page" id="page-audit">
    <div>
        <div class="report-header">
            <div class="header-brand-wrap">
                <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="اُرسان" class="header-logo">
                <div class="header-brand">
                    <span class="company">کاوشگران انرژی اُرسان</span>
                    <span class="sub">پیوست حقوقی و ممیزی: تطبیق اسناد رسمی توانیر و برق منطقه‌ای</span>
                </div>
            </div>
            <div class="header-center">
                <div class="title">صحت‌سنجی و ممیزی صورتحساب‌های رسمی</div>
                <span class="period-badge">{{ $customer->name }} | دوره {{ $periodTitle }}</span>
            </div>
            <div class="header-meta">
                <span class="header-tab-tag">تب ۶: صحت‌سنجی و ممیزی</span>
                <div><strong>تاریخ گزارش:</strong> {{ $printDate }}</div>
                <div><strong>وضعیت کلی:</strong> {{ ($audit->isAudited && (!$audit->hasOfficialTransitBill || $audit->isTransitAudited)) ? 'منطبق' : 'نیاز به بررسی' }}</div>
                <div class="page-counter"></div>
            </div>
        </div>

        <div class="section-title" style="margin-top: 0;">
            <span>الف) ممیزی اقلام صورتحساب انرژی (توانیر)</span>
            <span style="font-size: 8.5px; color: var(--orsan-brown);">شماره سریال قبض: {{ to_fa($audit->billNumber ?? 'ثبت‌نشده') }}</span>
        </div>
        <table class="report-table">
            <thead>
            <tr>
                <th class="text-start" style="width: 34%;">سرفصل صورتحساب</th>
                <th style="width: 22%;">رقم درج‌شده در قبض رسمی (ریال)</th>
                <th style="width: 22%;">رقم محاسبه‌شده سیستم (ریال)</th>
                <th style="width: 12%;">میزان اختلاف (ریال)</th>
                <th style="width: 10%;">وضعیت انطباق</th>
            </tr>
            </thead>
            <tbody>
            @forelse($audit->items as $row)
                @if($row['status'] === 'manual')
                    @include('report.bill.manual-extra-audit-row')
                    @continue
                @endif
                @php
                    $diff    = (float) $row['diff'];
                    $status  = $row['status'];
                    $isGrand = !empty($row['is_grand']);
                @endphp
                <tr class="{{ $isGrand ? 'grand-total-row' : '' }}">
                    <td class="text-start"><strong>{{ $row['label'] }}</strong></td>
                    <td><span class="num-cell">{{ to_fa($row['official']) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($row['calc']) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($diff, 0, true) }}</span></td>
                    <td>
                        @if($status === 'matched')
                            <span class="status-badge status-matched">منطبق</span>
                        @elseif($status === 'minor')
                            <span class="status-badge status-minor">اختلاف جزئی</span>
                        @else
                            <span class="status-badge status-mismatch">مغایرت</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">سند رسمی انرژی برای مقایسه یافت نشد.</td></tr>
            @endforelse
            </tbody>
        </table>

        <div class="section-title brown-bar" style="margin-top: 10px;">
            <span>ب) ممیزی اقلام فاکتور ترانزیت برق (مبنای توان: {{ to_fa($bill->transit?->amountCalculate() ?? 0) }} kW | نرخ: {{ to_fa($bill->transit?->rate() ?? 0) }} ریال)</span>
            <span style="font-size: 8.5px; color: var(--orsan-brown);">سریال فاکتور: {{ to_fa($audit->transitBillNumber ?? 'ثبت‌نشده') }}</span>
        </div>
        <table class="report-table brown-header">
            <thead>
            <tr>
                <th class="text-start" style="width: 34%;">سرفصل فاکتور ترانزیت</th>
                <th style="width: 22%;">رقم مندرج در فاکتور رسمی (ریال)</th>
                <th style="width: 22%;">رقم محاسبه‌شده سیستم (ریال)</th>
                <th style="width: 12%;">میزان اختلاف (ریال)</th>
                <th style="width: 10%;">وضعیت انطباق</th>
            </tr>
            </thead>
            <tbody>
            @forelse($audit->transitItems as $row)
                @if($row['status'] === 'manual')
                    @include('report.bill.manual-extra-audit-row')
                    @continue
                @endif
                @php
                    $diff      = (float) $row['diff'];
                    $status    = $row['status'];
                    $isGrand   = !empty($row['is_grand']);
                    $unitLabel = ($row['unit'] ?? 'ریال') !== 'ریال' ? ' ' . $row['unit'] : '';
                @endphp
                <tr class="{{ $isGrand ? 'grand-total-row' : '' }}">
                    <td class="text-start"><strong>{{ $row['label'] }}</strong></td>
                    <td><span class="num-cell">{{ to_fa($row['official']) }}</span><span style="font-size:8px;">{{ $unitLabel }}</span></td>
                    <td><span class="num-cell">{{ to_fa($row['calc']) }}</span><span style="font-size:8px;">{{ $unitLabel }}</span></td>
                    <td><span class="num-cell">{{ to_fa($diff, 0, true) }}</span></td>
                    <td>
                        @if($status === 'matched')
                            <span class="status-badge status-matched">منطبق</span>
                        @elseif($status === 'minor')
                            <span class="status-badge status-minor">اختلاف جزئی</span>
                        @else
                            <span class="status-badge status-mismatch">مغایرت</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">فاکتور رسمی ترانزیت برای مقایسه ثبت نشده است.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="page-footer">
        <span>سامانه مدیریت و ممیزی انرژی صنعتی اُرسان — مشترک: {{ $customer->name }} ({{ $periodTitle }})</span>
        <span class="page-counter-footer"></span>
    </div>
</section>


{{-- ================================================================================= --}}
{{-- صفحه بعد (تب ۷): تحلیل مدیریتی و توصیه‌های بهینه‌سازی هوشمند --}}
{{-- ================================================================================= --}}
<section class="a4-page" id="page-analysis">
    <div>
        <div class="report-header">
            <div class="header-brand-wrap">
                <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="اُرسان" class="header-logo">
                <div class="header-brand">
                    <span class="company">کاوشگران انرژی اُرسان</span>
                    <span class="sub">جمع‌بندی مدیریتی و توصیه‌های بهینه‌سازی هوشمند صورتحساب</span>
                </div>
            </div>
            <div class="header-center">
                <div class="title">تحلیل مدیریتی و توصیه‌های بهینه‌سازی</div>
                <span class="period-badge">{{ $customer->name }} | دوره {{ $periodTitle }}</span>
            </div>
            <div class="header-meta">
                <span class="header-tab-tag">تب ۷: تحلیل هوشمند</span>
                <div><strong>تاریخ گزارش:</strong> {{ $printDate }}</div>
                <div class="page-counter"></div>
            </div>
        </div>

        @if(!empty($analysis['executive_summary']))
            <div class="exec-summary-box">
                <div class="exec-summary-title">جمع‌بندی اجرایی صورتحساب (مخصوص مدیریت ارشد):</div>
                <div class="exec-summary-text">{{ $analysis['executive_summary'] }}</div>
            </div>
        @endif

        <div class="section-title brown-bar">
            <span>یافته‌های کلیدی، نقاط قوت و اقدامات اصلاحی پیشنهادی</span>
            <span style="font-size: 8px; color: var(--orsan-brown);">تولید خودکار بر پایه داده‌های دوره</span>
        </div>

        @if(!empty($analysis['insights']))
            <div class="insights-grid">
                @foreach($analysis['insights'] as $item)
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
                    <div class="insight-card {{ $cardClass }} {{ $spanClass }}">
                        <span class="insight-symbol">{{ $symbol }}</span>
                        <div class="insight-body">
                            <strong>{{ $item['title'] }}</strong>
                            <p>{{ $item['text'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div style="text-align: center; padding: 24px; border: 1px dashed #cbd5e1; border-radius: 8px; color: #64748b;">
                داده‌ای برای تحلیل مدیریتی در این دوره ثبت نشده است.
            </div>
        @endif
    </div>

    <div class="page-footer">
        <span>سامانه مدیریت و ممیزی انرژی صنعتی اُرسان — مشترک: {{ $customer->name }} ({{ $periodTitle }})</span>
        <span class="page-counter-footer"></span>
    </div>
</section>


{{-- ================================================================================= --}}
{{-- صفحه آخر (تب ۸): نرخ‌های دوره --}}
{{-- ================================================================================= --}}
<section class="a4-page" id="page-period-rates">
    <div>
        <div class="report-header">
            <div class="header-brand-wrap">
                <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="اُرسان" class="header-logo">
                <div class="header-brand">
                    <span class="company">کاوشگران انرژی اُرسان</span>
                    <span class="sub">پیوست تعرفه‌ای: جداول نرخ‌های مصوب و اعمال‌شده دوره</span>
                </div>
            </div>
            <div class="header-center">
                <div class="title">نرخ‌های دوره</div>
                <span class="period-badge">{{ $customer->name }} | دوره {{ $periodTitle }}</span>
            </div>
            <div class="header-meta">
                <span class="header-tab-tag">تب ۸: نرخ‌های دوره</span>
                <div><strong>تاریخ گزارش:</strong> {{ $printDate }}</div>
                <div class="page-counter"></div>
            </div>
        </div>
        @include('report.bill.tabPeriodRates', ['tablesOnly' => true, 'toFa' => 'to_fa'])
    </div>

    <div class="page-footer">
        <span>سامانه مدیریت و ممیزی انرژی صنعتی اُرسان — مشترک: {{ $customer->name }} ({{ $periodTitle }})</span>
        <span class="page-counter-footer"></span>
    </div>
</section>


<script>
    function syncPrintPages() {
        const chk1 = document.getElementById('chk-tab-1');
        const chk2 = document.getElementById('chk-tab-2');
        const sec1 = document.getElementById('sec-tab-consumption');
        const sec2 = document.getElementById('sec-tab-loadfactor');
        const combinedPage = document.getElementById('page-consum-lf');
        const combinedBadge = document.getElementById('badge-consum-lf');

        if (chk1 && chk2 && sec1 && sec2 && combinedPage) {
            sec1.classList.toggle('is-hidden-sub', !chk1.checked);
            sec2.classList.toggle('is-hidden-sub', !chk2.checked);

            if (!chk1.checked && !chk2.checked) {
                combinedPage.classList.add('is-excluded');
            } else {
                combinedPage.classList.remove('is-excluded');
                if (combinedBadge) {
                    if (chk1.checked && chk2.checked) {
                        combinedBadge.textContent = 'تب ۱ و ۲: مصارف، دیماند و ضریب بار';
                    } else if (chk1.checked) {
                        combinedBadge.textContent = 'تب ۱: مصارف انرژی';
                    } else {
                        combinedBadge.textContent = 'تب ۲: دیماند و ضریب بار';
                    }
                }
            }
        }

        document.querySelectorAll('.slim-toolbar input[type="checkbox"][data-target]').forEach((cb) => {
            const pageEl = document.getElementById(cb.getAttribute('data-target'));
            if (pageEl) pageEl.classList.toggle('is-excluded', !cb.checked);
        });

        const allCheckboxes = Array.from(document.querySelectorAll('.slim-toolbar input[type="checkbox"]'));
        const toggleBtn = document.getElementById('btn-toggle-all');
        if (toggleBtn) {
            toggleBtn.textContent = allCheckboxes.every(cb => cb.checked) ? 'لغو انتخاب همه' : 'انتخاب همه';
        }

        const visiblePages = Array.from(document.querySelectorAll('.a4-page:not(.is-excluded)'));
        const totalVisible = visiblePages.length;

        visiblePages.forEach((pageEl, index) => {
            pageEl.classList.toggle('is-last-visible', index === totalVisible - 1);
            const labelText = `صفحه ${(index + 1).toLocaleString('fa-IR')} از ${totalVisible.toLocaleString('fa-IR')}`;

            const headerCounter = pageEl.querySelector('.page-counter');
            if (headerCounter) headerCounter.textContent = labelText;

            const footerCounter = pageEl.querySelector('.page-counter-footer');
            if (footerCounter) footerCounter.textContent = labelText;
        });

        window.dispatchEvent(new Event('resize'));
    }

    function toggleAllTabs() {
        const checkboxes = Array.from(document.querySelectorAll('.slim-toolbar input[type="checkbox"]'));
        const allChecked = checkboxes.every(cb => cb.checked);
        checkboxes.forEach(cb => cb.checked = !allChecked);
        syncPrintPages();
    }

    function renderChart(selector, options) {
        const el = document.querySelector(selector);
        if (!el || typeof ApexCharts === 'undefined') return;

        const baseOptions = {
            chart: {
                fontFamily: 'Vazirmatn, Tahoma, sans-serif',
                animations: { enabled: false },
                toolbar: { show: false }
            }
        };

        new ApexCharts(el, {
            ...options,
            chart: { ...baseOptions.chart, ...(options.chart || {}) }
        }).render();
    }

    document.addEventListener('DOMContentLoaded', function () {
        syncPrintPages();

        // ۱. نمودار دایره‌ای پراکندگی مصرف در بازه‌ها
        renderChart('#pdf-pie-consum', {
            series: [
                {{ (float) $bill->consum->mid }},
                {{ (float) $bill->consum->peak }},
                {{ (float) $bill->consum->low }},
                {{ (float) $bill->consum->friday }}
            ],
            labels: ['میان‌باری', 'اوج‌بار', 'کم‌باری', 'اوج جمعه'],
            chart: { type: 'donut', height: 125 },
            colors: ['#1a4d2e', '#8b5a2b', '#2a9d8f', '#3975bd'],
            stroke: { show: true, colors: ['#ffffff'], width: 1.5 },
            dataLabels: { enabled: true, style: { fontSize: '8px', fontFamily: 'Vazirmatn' } },
            legend: { position: 'left', fontSize: '8px', offsetY: 2 },
            plotOptions: {
                pie: {
                    donut: {
                        size: '60%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'کل مصرف',
                                fontSize: '8px',
                                fontWeight: 800,
                                color: '#1a4d2e',
                                formatter: w => Number(w.globals.seriesTotals.reduce((a, b) => a + b, 0)).toLocaleString('fa-IR')
                            }
                        }
                    }
                }
            }
        });

        // ۲. گیج شعاعی ضریب بار
        const lfVal = {{ (float) $bill->loadFactor() }};
        const lfColor = lfVal >= 70 ? '#1a4d2e' : (lfVal >= 50 ? '#c58a44' : '#dc2626');
        renderChart('#pdf-lf-gauge', {
            series: [lfVal],
            chart: { type: 'radialBar', height: 125, sparkline: { enabled: true } },
            plotOptions: {
                radialBar: {
                    startAngle: -100,
                    endAngle: 100,
                    track: { background: '#f1f5f9', strokeWidth: '95%' },
                    dataLabels: {
                        name: { show: false },
                        value: {
                            offsetY: 2,
                            fontSize: '15px',
                            fontWeight: '800',
                            formatter: v => Number(v).toLocaleString('fa-IR') + '٪'
                        }
                    }
                }
            },
            fill: { colors: [lfColor] },
            labels: ['ضریب بار']
        });

        // ۳. نمودار میله‌ای مقایسه سطوح توان
        renderChart('#pdf-lf-hierarchy', {
            series: [{
                name: 'توان الکتریکی',
                data: [
                    {{ (float) $bill->contractPower() }},
                    {{ (float) $bill->maxDemand() }},
                    {{ (float) $bill->consum->averageKWhPerHour($periodDays) }}
                ]
            }],
            chart: { type: 'bar', height: 120 },
            plotOptions: {
                bar: { horizontal: true, distributed: true, borderRadius: 4, barHeight: '55%' }
            },
            colors: ['#1a4d2e', '#b91c1c', '#8b5a2b'],
            xaxis: {
                categories: ['قدرت قراردادی', 'دیماند ماکزیمم', 'توان متوسط'],
                labels: {
                    style: { fontSize: '8px', fontFamily: 'Vazirmatn' },
                    formatter: v => Number(v).toLocaleString('fa-IR')
                }
            },
            yaxis: {
                labels: { style: { fontSize: '8.5px', fontWeight: 700, fontFamily: 'Vazirmatn' } }
            },
            dataLabels: {
                enabled: true,
                style: { fontSize: '8px', fontFamily: 'Vazirmatn', colors: ['#ffffff'] },
                formatter: v => Number(v).toLocaleString('fa-IR') + ' kW'
            },
            legend: { show: false }
        });

        // ۴. نمودار دایره‌ای ساختار هزینه‌ها
        renderChart('#pdf-pie-cost', {
            series: @json($costChartSeries),
            labels: @json($costChartLabels),
            chart: { type: 'donut', height: 175 },
            colors: ['#1a4d2e', '#8b5a2b', '#2a9d8f', '#3975bd', '#c58a44', '#475569', '#9a3412'],
            stroke: { show: true, colors: ['#ffffff'], width: 1.5 },
            dataLabels: {
                enabled: true,
                style: { fontSize: '8px', fontFamily: 'Vazirmatn' },
                formatter: val => Math.round(val).toLocaleString('fa-IR') + '٪'
            },
            legend: { position: 'left', fontSize: '8.5px', offsetY: 5 },
            plotOptions: {
                pie: {
                    donut: {
                        size: '62%',
                        labels: {
                            show: true,
                            name: { show: true, fontSize: '8.5px' },
                            value: {
                                show: true,
                                fontSize: '9.5px',
                                fontWeight: 700,
                                formatter: val => Number(val).toLocaleString('fa-IR')
                            },
                            total: {
                                show: true,
                                label: 'جمع کل',
                                fontSize: '8.5px',
                                fontWeight: 800,
                                color: '#1a4d2e',
                                formatter: w => Number(w.globals.seriesTotals.reduce((a, b) => a + b, 0)).toLocaleString('fa-IR')
                            }
                        }
                    }
                }
            }
        });

        // ۵. نمودار مقایسه سناریوی مالی
        renderChart('#pdf-bar-scenario', {
            series: [{
                name: 'هزینه کل سبد (ریال)',
                data: [{{ (float) $totalAllCosts }}, {{ (float) $costWithoutPurchases }}]
            }],
            chart: { type: 'bar', height: 170 },
            plotOptions: {
                bar: { distributed: true, borderRadius: 5, columnWidth: '38%', dataLabels: { position: 'top' } }
            },
            colors: ['#1a4d2e', '#c5221f'],
            xaxis: {
                categories: ['سناریوی فعلی (با خریدهای ثبت‌شده)', 'سناریوی بدون خرید (۱۰۰٪ تعرفه شبکه)'],
                labels: { style: { fontSize: '9px', fontWeight: 700, fontFamily: 'Vazirmatn' } }
            },
            yaxis: {
                labels: {
                    style: { fontSize: '8.5px', fontFamily: 'Vazirmatn' },
                    formatter: val => Math.round(val / 1000000).toLocaleString('fa-IR') + ' م.ر'
                }
            },
            dataLabels: {
                enabled: true,
                offsetY: -18,
                style: { fontSize: '9px', fontWeight: 800, fontFamily: 'Vazirmatn', colors: ['#1e293b'] },
                formatter: val => Math.round(val).toLocaleString('fa-IR') + ' ریال'
            },
            legend: { show: false }
        });
    });
</script>
</body>
</html>
