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
            padding: 20px 0;
            color: #1e293b;
            direction: rtl;
            text-align: right;
            font-size: 9.5px;
            line-height: 1.42;
        }

        /* نوار ابزار بالای صفحه در پیش‌نمایش مرورگر */
        .preview-toolbar {
            width: 210mm;
            margin: 0 auto 14px auto;
            background: var(--orsan-green);
            color: #ffffff;
            padding: 10px 16px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .btn-toolbar {
            background: #ffffff;
            color: var(--orsan-green);
            border: none;
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* قاب استاندارد برگه A4 */
        .a4-page {
            width: 210mm;
            min-height: 296mm;
            margin: 0 auto 20px auto;
            background: #ffffff;
            padding: 9mm 11mm;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.18);
            border-radius: 8px;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        /* سربرگ سازمانی و لوگو */
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--orsan-green);
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .header-brand-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .header-logo {
            width: 75px;
            height: 75px;
            object-fit: contain;
        }
        .header-brand .company {
            font-size: 13px;
            font-weight: 900;
            color: var(--orsan-green);
            display: block;
        }
        .header-brand .sub {
            font-size: 8.5px;
            font-weight: 700;
            color: var(--orsan-brown);
        }
        .header-center {
            text-align: center;
        }
        .header-center .title {
            font-size: 14px;
            font-weight: 900;
            color: var(--orsan-green);
        }
        .header-center .period-badge {
            display: inline-block;
            background: var(--orsan-brown);
            color: #ffffff;
            padding: 1.5px 10px;
            border-radius: 12px;
            font-size: 9px;
            font-weight: 700;
            margin-top: 2px;
        }
        .header-meta {
            text-align: left;
            font-size: 8.5px;
            color: #475569;
            line-height: 1.5;
        }

        /* نوار شناسنامه مشترک */
        .customer-info-box {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 4px 10px;
            background: var(--bg-muted);
            border: 1px solid var(--border-color);
            border-right: 4px solid var(--orsan-green);
            border-radius: 8px;
            padding: 6px 10px;
            margin-bottom: 8px;
            font-size: 9px;
        }

        /* کارت‌های KPI */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 9px;
        }
        .kpi-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-top: 3px solid var(--orsan-green);
            border-radius: 8px;
            padding: 6px 8px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(26, 77, 46, .04);
        }
        .kpi-card.brown { border-top-color: var(--orsan-brown); }
        .kpi-card.gold  { border-top-color: var(--orsan-gold); }
        .kpi-label {
            font-size: 8.5px;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 2px;
        }
        .kpi-number {
            font-size: 13px;
            font-weight: 900;
            color: #0f172a;
            direction: ltr;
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
            margin: 7px 0 4px 0;
            font-size: 10px;
            font-weight: 800;
            color: var(--orsan-green);
        }
        .section-title.brown-bar {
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
            grid-template-columns: 57% 41.5%;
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
            border-radius: 8px;
            padding: 5px 7px;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .chart-box-header {
            font-size: 9px;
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
            font-size: 9px;
        }
        table.report-table th {
            background-color: var(--orsan-green);
            color: #ffffff;
            font-weight: 700;
            font-size: 8.5px;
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
            font-size: 9.5px;
            direction: ltr;
            display: inline-block;
            font-variant-numeric: tabular-nums;
        }
        .grand-total-row {
            background-color: var(--orsan-green-light) !important;
            font-weight: 900 !important;
        }
        .grand-total-row td {
            font-size: 9.5px !important;
            color: var(--orsan-green);
            border-top: 1.5px solid var(--orsan-green);
        }

        /* باکس‌های وضعیت فنی (راکتیو و دیماند) */
        .tech-status-box {
            border: 1px solid var(--border-color);
            border-right: 4px solid var(--orsan-green);
            border-radius: 8px;
            padding: 6px 9px;
            background: #f8fafc;
            font-size: 9px;
        }
        .tech-status-box.danger {
            border-right-color: #dc2626;
            background: #fef2f2;
        }

        /* بج‌های وضعیت */
        .status-badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 999px;
            font-size: 8px;
            font-weight: 700;
        }
        .status-matched  { background: #dcfce7; color: #166534; }
        .status-minor    { background: #e0f2fe; color: #075985; }
        .status-mismatch { background: #fee2e2; color: #991b1b; }

        /* فوتر پایین هر برگه */
        .page-footer {
            border-top: 1px solid var(--border-color);
            padding-top: 4px;
            margin-top: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 8px;
            color: #64748b;
        }

        /* تنظیمات دقیق پرینت A4 */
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
                padding: 9mm 11mm !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                width: 210mm !important;
                height: 296mm !important;
                page-break-after: always;
                break-after: page;
                overflow: hidden;
            }
            .a4-page:last-of-type {
                page-break-after: auto;
                break-after: auto;
            }
        }
    </style>
</head>
<body>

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

    // فراخوانی مستقیم خروجی کلاس‌ها بدون محاسبه مجدد در ویو
    $costPercentages = $costPerKw->percent();
    $totalAllCosts   = array_sum(array_column($costPercentages, 'price'));
    $costChartLabels = array_keys(array_filter($costPercentages, fn($i) => ($i['price'] ?? 0) > 0));
    $costChartSeries = array_values(array_map(fn($i) => round($i['price']), array_filter($costPercentages, fn($i) => ($i['price'] ?? 0) > 0)));
    $savingPercent   = round((float) $profit->electricPriceBenefitPercent(), 1);
    $lfSummary       = $bill->loadFactorSummary();
    $periodDays      = (int) ($rate->dayCount() ?: 30);
    $periodHours     = $periodDays * 24;
    $consumPercents  = $bill->consum->percent();
    $niabatAmounts   = $niabatCalculator->amount();
    $niabatRates     = $rate->niabatRate();
    $niabatPrices    = $niabatCalculator->price();
    $diffAmounts     = $diffCalculator->amount();
    $diffRates       = $rate->differnceRate();
    $diffPrices      = $diffCalculator->price();
    $renewable       = $bill->purchases ? $bill->purchases->renewable() : \App\ValueObjects\PurchaseData::empty();
    $purchaseTypes   = \App\Models\Purchase::TYPE_TITLE;
@endphp

{{-- نوار ابزار بالای صفحه در پیش‌نمایش مرورگر --}}
<div class="preview-toolbar no-print">
    <div>
        <strong style="font-size: 13px;">پیش‌نمایش رسمی گزارش جامع ۳ صفحه‌ای (منطبق با استاندارد چاپ A4)</strong>
        <span style="font-size: 11px; color: #cbd5e1; margin-right: 10px;">مشترک: {{ $customer->name }}</span>
    </div>
    <div style="display: flex; gap: 8px;">
        <button onclick="window.print()" class="btn-toolbar">
            <i class="ri-printer-line"></i> چاپ / ذخیره PDF (Ctrl + P)
        </button>
    </div>
</div>

{{-- ================================================================================= --}}
{{-- برگه اول: خلاصه مدیریتی، ساختار بهای تمام‌شده و ممیزی اسناد رسمی --}}
{{-- ================================================================================= --}}
<div class="a4-page">
    <div>
        {{-- سربرگ برگه ۱ --}}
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
                <span class="period-badge">
                    دوره {{ $period->name ?? ($period->month_name . ' ' . $period->year) }} ({{ to_fa($periodDays) }} روزه)
                </span>
            </div>
            <div class="header-meta">
                <div><strong>تاریخ گزارش:</strong> {{ to_fa(verta()->format('Y/m/d')) }}</div>
                <div><strong>شناسه قبض:</strong> {{ to_fa($customer->bill_identifier ?? '-') }}</div>
                <div><strong>ساختار قبض:</strong> {{ $bill->isUnifiedBill() ? 'تجمیعی (یکجا)' : 'انرژی و ترانزیت مجزا' }}</div>
            </div>
        </div>

        {{-- شناسنامه فنی و مهندسی مشترک در دوره --}}
        <div class="customer-info-box">
            <div><strong>نام مشترک:</strong> {{ $customer->name }}</div>
            <div><strong>مصرف اکتیو کل:</strong> {{ to_fa($bill->totalActiveConsumption()) }} kWh</div>
            <div><strong>مصرف راکتیو:</strong> {{ to_fa($bill->reactiveKvarh()) }} kVARh</div>
            <div>
                <strong>ضریب توان (Cos &Phi;):</strong>
                <span class="status-badge {{ $bill->cosPhi() >= 0.90 ? 'status-matched' : 'status-mismatch' }}">{{ to_fa($bill->cosPhi(), 2) }}</span>
            </div>
            <div><strong>قدرت مجاز قراردادی:</strong> {{ to_fa($bill->contractPower()) }} kW</div>
            <div>
                <strong>دیماند ماکزیمم دوره:</strong> {{ to_fa($bill->maxDemand()) }} kW
                @if($bill->hasDemandAbuse())
                    <span class="status-badge status-mismatch">مازاد: {{ to_fa($bill->excessDemand()) }} kW</span>
                @endif
            </div>
            <div><strong>توان متوسط (P_avg):</strong> {{ to_fa($bill->consum->averageKWhPerHour($periodDays), 1) }} kW</div>
            <div><strong>ضریب بار (LF):</strong> <span class="status-badge status-minor">٪{{ to_fa($bill->loadFactor(), 1) }}</span></div>
        </div>

        {{-- ۴ کارت شاخص کلیدی (KPIs) --}}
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
                <div class="kpi-label">صرفه‌جویی در انرژی پایه شبکه</div>
                <div class="kpi-number" style="color: {{ $savingPercent >= 0 ? '#15803d' : '#b91c1c' }};">
                    {{ $savingPercent > 0 ? '+' : '' }}{{ to_fa($savingPercent, 1) }}٪
                </div>
                <span class="kpi-unit">نسبت به تأمین ۱۰۰٪ از شبکه</span>
            </div>
            <div class="kpi-card" style="background: {{ $audit->isAudited ? '#f0fdf4' : '#fef2f2' }};">
                <div class="kpi-label">وضعیت ممیزی اسناد رسمی</div>
                <div class="kpi-number" style="font-size: 11.5px; direction: rtl; color: {{ $audit->isAudited ? '#15803d' : '#b91c1c' }};">
                    {{ ($audit->isAudited && (!$audit->hasOfficialTransitBill || $audit->isTransitAudited)) ? 'تأیید ممیزی جامع' : 'نیاز به بازبینی' }}
                </div>
                <span class="kpi-unit">انطباق با قبوض رسمی</span>
            </div>
        </div>

        {{-- بخش ۱: ساختار بهای تمام‌شده و سهم هزینه‌ها + نمودار دایره‌ای --}}
        <div class="grid-cost">
            <div>
                <div class="section-title" style="margin-top: 0;">
                    <span>۱. ساختار بهای تمام‌شده و سهم هزینه‌های دوره</span>
                    <span style="font-size: 8px; color: #64748b;">ارزش کل سبد انرژی</span>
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
                        <td class="text-start">مجموع کل هزینه‌های تامین برق</td>
                        <td><span class="num-cell">{{ to_fa($totalAllCosts) }}</span></td>
                        <td>۱۰۰٪</td>
                    </tr>
                    </tbody>
                </table>
            </div>

            <div class="chart-box">
                <div class="chart-box-header">توزیع گرافیکی هزینه‌های دوره (ریال)</div>
                <div id="pdf-pie-cost" style="min-height: 150px;"></div>
            </div>
        </div>

        {{-- بخش ۲: ممیزی اقلام صورتحساب انرژی توانیر --}}
        <div class="section-title">
            <span>۲. ممیزی اقلام صورتحساب انرژی (توانیر)</span>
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
                @php
                    $diff    = (float) $row['diff'];
                    $absDiff = abs($diff);
                    $status  = $row['status'];
                    $isGrand = !empty($row['is_grand']);
                @endphp
                <tr class="{{ $isGrand ? 'grand-total-row' : '' }}">
                    <td class="text-start"><strong>{{ $row['label'] }}</strong></td>
                    <td><span class="num-cell">{{ to_fa($row['official']) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($row['calc']) }}</span></td>
                    <td>
                        <span class="num-cell">
                            {{ $absDiff == 0 ? '۰' : (($diff > 0 ? '+' : '-') . to_fa($absDiff)) }}
                        </span>
                    </td>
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

        {{-- بخش ۳: ممیزی اقلام فاکتور ترانزیت --}}
        <div class="section-title brown-bar">
            <span>۳. ممیزی اقلام فاکتور ترانزیت برق (مبنای توان مشمول: {{ to_fa($bill->transit?->amountCalculate() ?? 0) }} kW | نرخ: {{ to_fa($bill->transit?->rate() ?? 0) }} ریال)</span>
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
                @php
                    $diff      = (float) $row['diff'];
                    $absDiff   = abs($diff);
                    $status    = $row['status'];
                    $isGrand   = !empty($row['is_grand']);
                    $unitLabel = ($row['unit'] ?? 'ریال') !== 'ریال' ? ' ' . $row['unit'] : '';
                @endphp
                <tr class="{{ $isGrand ? 'grand-total-row' : '' }}">
                    <td class="text-start"><strong>{{ $row['label'] }}</strong></td>
                    <td><span class="num-cell">{{ to_fa($row['official']) }}</span><span style="font-size:8px;">{{ $unitLabel }}</span></td>
                    <td><span class="num-cell">{{ to_fa($row['calc']) }}</span><span style="font-size:8px;">{{ $unitLabel }}</span></td>
                    <td>
                        <span class="num-cell">
                            {{ $absDiff == 0 ? '۰' : (($diff > 0 ? '+' : '-') . to_fa($absDiff)) }}
                        </span>
                    </td>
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
        <span>سامانه مدیریت و ممیزی انرژی صنعتی اُرسان - گزارش تحلیلی مشترک: {{ $customer->name }}</span>
        <span>صفحه ۱ از ۳</span>
    </div>
</div>


{{-- ================================================================================= --}}
{{-- برگه دوم: مصارف کنتور، تحلیل مهندسی ضریب بار (Load Factor)، راکتیو، نیابت و مابه‌التفاوت --}}
{{-- ================================================================================= --}}
<div class="a4-page">
    <div>
        {{-- سربرگ برگه ۲ --}}
        <div class="report-header">
            <div class="header-brand-wrap">
                <img src="{{ asset('assets/images/brand-logos/logosmall.png') }}" alt="اُرسان" class="header-logo">
                <div class="header-brand">
                    <span class="company">کاوشگران انرژی اُرسان</span>
                    <span class="sub">پیوست مهندسی: تحلیل مصارف، ضریب بار (Load Factor)، راکتیو، نیابت و مابه‌التفاوت</span>
                </div>
            </div>
            <div class="header-center">
                <div class="title">تحلیل مهندسی توان، ضریب بار و محاسبات تعرفه شبکه</div>
                <span class="period-badge">
                    {{ $customer->name }} | دوره {{ $period->name ?? ($period->month_name . ' ' . $period->year) }}
                </span>
            </div>
            <div class="header-meta">
                <div><strong>تاریخ صدور:</strong> {{ to_fa(verta()->format('Y/m/d')) }}</div>
                <div><strong>ساعات دوره:</strong> {{ to_fa($periodHours) }} ساعت</div>
            </div>
        </div>

        {{-- بخش ۴: جدول مصارف کل ثبت‌شده در کنتور + نمودار پراکندگی مصرف --}}
        <div class="grid-cost">
            <div>
                <div class="section-title" style="margin-top: 0;">
                    <span>۴. مصارف کل ثبت‌شده در کنتور به تفکیک بازه‌های زمانی</span>
                    <span style="font-size: 8px; color: #64748b;">مبنای ساعات دوره: {{ to_fa($periodHours) }} ساعت</span>
                </div>
                <table class="report-table">
                    <thead>
                    <tr>
                        <th class="text-start">بازه زمانی</th>
                        <th>مصرف (kWh)</th>
                        <th>سهم مصرف</th>
                        <th>میانگین توان (kW)</th>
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
                        <td class="text-start">مجموع کل دوره</td>
                        <td><span class="num-cell">{{ to_fa($bill->consum->total()) }}</span></td>
                        <td>۱۰۰٪</td>
                        <td><span class="num-cell">{{ to_fa($bill->consum->averageKWhPerHour($periodDays), 1) }}</span></td>
                    </tr>
                    </tbody>
                </table>
            </div>

            <div class="chart-box">
                <div class="chart-box-header">پراکندگی مصرف در بازه‌ها (kWh)</div>
                <div id="pdf-pie-consum" style="min-height: 145px;"></div>
            </div>
        </div>

        {{-- بخش ۵: تحلیل مهندسی ضریب بار (Load Factor) و سطوح توان الکتریکی --}}
        <div class="section-title">
            <span>۵. تحلیل مهندسی ضریب بار (Load Factor)، دیماند و بهره‌وری شبکه</span>
            <span style="font-size: 8.5px; color: var(--orsan-brown);">
                وضعیت بهره‌وری: {{ $lfSummary['status_label'] ?? 'معمولی' }} | ظرفیت رزرو خالی: {{ to_fa(max(0, $bill->contractPower() - $bill->maxDemand())) }} kW
            </span>
        </div>

        <div class="grid-lf">
            <div class="chart-box" style="align-items: center;">
                <div class="chart-box-header" style="width: 100%;">گیج ضریب بار (نسبت بار متوسط به پیک)</div>
                <div id="pdf-lf-gauge" style="min-height: 135px; width: 100%;"></div>
                <div style="text-align: center; font-size: 8.5px; color: #475569; margin-top: -6px;">
                    ضریب بار دوره: <strong>٪{{ to_fa($bill->loadFactor(), 1) }}</strong>
                </div>
            </div>

            <div class="chart-box">
                <div class="chart-box-header">مقایسه دیماند ماکزیمم با قدرت مجاز قراردادی و توان متوسط (kW)</div>
                <div id="pdf-lf-hierarchy" style="min-height: 135px;"></div>
            </div>
        </div>

        {{-- کارت‌های وضعیت فنی دیماند و بانک خازنی (راکتیو) در کنار هم --}}
        <div class="grid-2">
            <div class="tech-status-box {{ $bill->hasDemandAbuse() ? 'danger' : '' }}">
                <div style="display: flex; justify-content: space-between; margin-bottom: 3px;">
            <strong style="color: {{ $bill->hasDemandAbuse() ? '#991b1b' : '#1a4d2e' }};">وضعیت انطباق دیماند با قدرت قراردادی:</strong>
                    <span class="status-badge {{ $bill->hasDemandAbuse() ? 'status-mismatch' : 'status-matched' }}">
                        {{ $bill->hasDemandAbuse() ? 'مشمول جریمه تجاوز از قدرت' : 'منطبق بر قرارداد (بدون جریمه)' }}
                    </span>
                </div>
                @if($bill->hasDemandAbuse())
                    <div>
                        حداکثر دیماند ({{ to_fa($bill->maxDemand()) }} kW) به میزان <strong>{{ to_fa($bill->excessDemand()) }} kW</strong> از سقف قرارداد ({{ to_fa($bill->contractPower()) }} kW) فراتر رفته و مبلغ <strong>{{ to_fa($bill->abuseOfPowerPrice) }} ریال</strong> جریمه تحمیل کرده است.
                    </div>
                @else
                    <div>
                        حداکثر توان برداشتی ({{ to_fa($bill->maxDemand()) }} kW) در محدوده مجاز قرارداد ({{ to_fa($bill->contractPower()) }} kW) قرار داشته و <strong>{{ to_fa(max(0, $bill->contractPower() - $bill->maxDemand())) }} کیلووات</strong> ظرفیت رزرو امن وجود دارد.
                    </div>
                @endif
            </div>

            <div class="tech-status-box {{ !$bill->isReactiveHealthy() ? 'danger' : '' }}">
                <div style="display: flex; justify-content: space-between; margin-bottom: 3px;">
            <strong style="color: {{ !$bill->isReactiveHealthy() ? '#991b1b' : '#1a4d2e' }};">پایش سلامت بانک خازنی و توان راکتیو:</strong>
                    <span class="status-badge {{ $bill->isReactiveHealthy() ? 'status-matched' : 'status-mismatch' }}">
                        Cos &Phi; = {{ to_fa($bill->cosPhi(), 2) }} | ضریب زیان: {{ to_fa($bill->details['loss_factor'] ?? 0, 4) }}
                    </span>
                </div>
                @if($bill->isReactiveHealthy())
                    <div>
                        عملکرد بانک خازنی مطلوب است. مصرف راکتیو ({{ to_fa($bill->reactiveKvarh()) }} kVARh) در حد مجاز بوده و جریمه راکتیو دوره <strong>صفر ریال</strong> می‌باشد.
                    </div>
                @else
                    <div>
                        به علت افت ضریب توان به <strong>{{ to_fa($bill->cosPhi(), 2) }}</strong> (زیر حد استاندارد ۰.۹۰)، مبلغ <strong>{{ to_fa($bill->reactivePrice) }} ریال</strong> بهای راکتیو تحمیل شده است. سرویس بانک خازنی ضروری است.
                    </div>
                @endif
            </div>
        </div>

        {{-- بخش ۶ و ۷: دو جدول نیابت و مابه‌التفاوت اجرای مقررات در کنار هم --}}
        <div class="grid-2" style="margin-top: 6px;">
            <div>
                <div class="section-title" style="margin-top: 0;">
                    <span>۶. بهای انرژی تأمین‌شده از شبکه (نیابت)</span>
                </div>
                <table class="report-table">
                    <thead>
                    <tr>
                        <th class="text-start">بازه زمانی</th>
                        <th>انرژی شبکه (kWh)</th>
                        <th>نرخ نیابت (ریال)</th>
                        <th>مبلغ (ریال)</th>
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
                        <td class="text-start">مجموع نیابت</td>
                        <td><span class="num-cell">{{ to_fa(array_sum($niabatAmounts)) }}</span></td>
                        <td>—</td>
                        <td><span class="num-cell">{{ to_fa($bill->niabatPrice) }}</span></td>
                    </tr>
                    </tbody>
                </table>
            </div>

            <div>
                <div class="section-title brown-bar" style="margin-top: 0;">
                    <span>۷. مابه‌التفاوت اجرای مقررات</span>
                </div>
                <table class="report-table brown-header">
                    <thead>
                    <tr>
                        <th class="text-start">بازه زمانی</th>
                        <th>مصرف مشمول (kWh)</th>
                        <th>نرخ مابه‌التفاوت (ریال)</th>
                        <th>مبلغ (ریال)</th>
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
                        <td class="text-start">مجموع مابه‌التفاوت</td>
                        <td><span class="num-cell">{{ to_fa(array_sum($diffAmounts)) }}</span></td>
                        <td>—</td>
                        <td><span class="num-cell">{{ to_fa($bill->differencePrice) }}</span></td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="page-footer">
        <span>سامانه مدیریت و ممیزی انرژی صنعتی اُرسان - گزارش تحلیلی مشترک: {{ $customer->name }}</span>
        <span>صفحه ۲ از ۳</span>
    </div>
</div>


{{-- ================================================================================= --}}
{{-- برگه سوم: جدول تفصیلی خرید دوجانبه و بورس در بازه‌ها، ماده ۱۶ و سودآوری سبد خرید --}}
{{-- ================================================================================= --}}
<div class="a4-page">
    <div>
        {{-- سربرگ برگه ۳ --}}
        <div class="report-header">
            <div class="header-brand-wrap">
                <img src="{{ asset('assets/images/brand-logos/logosmall.png') }}" alt="اُرسان" class="header-logo">
                <div class="header-brand">
                    <span class="company">کاوشگران انرژی اُرسان</span>
                    <span class="sub">پیوست اقتصادی: جزئیات قراردادهای دوجانبه و بورس، تراز بازه‌ها، ماده ۱۶ و تحلیل سود</span>
                </div>
            </div>
            <div class="header-center">
                <div class="title">تحلیل جامع خرید دوجانبه، بورس انرژی و سودآوری سبد خرید</div>
                <span class="period-badge">
                    {{ $customer->name }} | دوره {{ $period->name ?? ($period->month_name . ' ' . $period->year) }}
                </span>
            </div>
            <div class="header-meta">
                <div><strong>تاریخ صدور:</strong> {{ to_fa(verta()->format('Y/m/d')) }}</div>
                <div><strong>کد مشترک:</strong> {{ to_fa($customer->id) }}</div>
            </div>
        </div>

        {{-- بخش ۸: جدول کامل تفکیک خریدهای ثبت‌شده به کمک PurchaseData بدون محاسبه دستی در ویو --}}
        <div class="section-title" style="margin-top: 0;">
            <span>۸. جدول تفصیلی بسته‌های خرید انرژی (دوجانبه، بورس و سبز) به تفکیک بازه‌های زمانی</span>
            <span style="font-size: 8.5px; color: #64748b;">تعداد بسته‌های خرید ثبت‌شده در دوره: {{ to_fa($consumption->purchases->count()) }} مورد</span>
        </div>
        <table class="report-table">
            <thead>
            <tr>
                <th>ردیف</th>
                <th class="text-start">نوع قرارداد خرید</th>
                <th>میان‌باری (kWh)</th>
                <th>نرخ میان‌باری</th>
                <th>اوج‌بار (kWh)</th>
                <th>نرخ اوج‌بار</th>
                <th>کم‌باری (kWh)</th>
                <th>نرخ کم‌باری</th>
                <th>اوج جمعه (kWh)</th>
                <th>مجموع انرژی (kWh)</th>
                <th>مبلغ خالص (ریال)</th>
                <th>مبلغ با مالیات (ریال)</th>
            </tr>
            </thead>
            <tbody>
            @php
                $sumBaseCost  = 0;
                $sumTotalCost = 0;
            @endphp
            @forelse($consumption->purchases as $idx => $purModel)
                @php
                    $pData         = \App\ValueObjects\PurchaseData::fromObject($purModel);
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
                    <td colspan="12" style="color: #64748b;">هیچ قرارداد خریدی (دوجانبه یا بورس) در این دوره برای مشترک ثبت نشده است.</td>
                </tr>
            @endforelse
            @if($consumption->purchases->count() > 0)
                <tr class="grand-total-row">
                    <td colspan="2" class="text-start">جمع کل قراردادهای خرید دوره</td>
                    <td><span class="num-cell">{{ to_fa($consumption->purchases->sum('mid_usage')) }}</span></td>
                    <td>—</td>
                    <td><span class="num-cell">{{ to_fa($consumption->purchases->sum('peak_usage')) }}</span></td>
                    <td>—</td>
                    <td><span class="num-cell">{{ to_fa($consumption->purchases->sum('low_usage')) }}</span></td>
                    <td>—</td>
                    <td><span class="num-cell">{{ to_fa($consumption->purchases->sum('friday_usage')) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($consumption->purchases->sum('total_usage')) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($sumBaseCost) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($sumTotalCost) }}</span></td>
                </tr>
            @endif
            </tbody>
        </table>

        {{-- بخش ۹: جدول مشمول ماده ۱۶ (انرژی‌های تجدیدپذیر) --}}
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
            <span>۹. مشمول ماده ۱۶ قانون جهش تولید (انرژی‌های تجدیدپذیر - تابلوی سبز)</span>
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

        {{-- بخش ۱۰: جدول جامع تحلیل سودآوری سبد خریدهای انرژی (۱۰ نوع قرارداد) --}}
        <div class="section-title brown-bar">
            <span>۱۰. تحلیل جامع سودآوری سبد خریدهای انرژی (مقایسه بهای تمام‌شده دوجانبه و بورس با تعرفه شبکه سراسری)</span>
            <span style="font-size: 8.5px; color: var(--orsan-brown);">مبالغ با احتساب مالیات ارزش افزوده (ریال)</span>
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
                <th>نرخ میان‌باری</th>
                <th>نرخ اوج‌بار</th>
                <th>نرخ کم‌باری</th>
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
                            {{ $diff < 0 ? '-' : ($hasPurchase && $diff > 0 ? '+' : '') }}{{ to_fa(abs($diff)) }}
                        </span>
                    </td>
                    <td>
                        @if($hasPurchase)
                            <span class="status-badge {{ $isProfitable ? 'status-matched' : 'status-mismatch' }}">
                                {{ ($res->percent ?? 0) > 0 ? '+' : '' }}{{ to_fa($res->percent ?? 0, 1) }}٪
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
                $overallPercent = method_exists($profit, 'totalBenefitPercent')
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
                        {{ $totalProfit < 0 ? '-' : '+' }}{{ to_fa(abs($totalProfit)) }}
                    </span>
                </td>
                <td>
                    <span class="status-badge {{ $isTotalProfitable ? 'status-matched' : 'status-mismatch' }}">
                        {{ $overallPercent > 0 ? '+' : '' }}{{ to_fa($overallPercent, 1) }}٪
                    </span>
                </td>
            </tr>
            </tfoot>
        </table>

        {{-- بخش ۱۱: خلاصه اقلام نهایی صورتحساب دوره و ترانزیت --}}

    </div>

    {{-- فوتر صفحه ۳ --}}
    @if(view()->exists('report.pdf.footer'))
        @include('report.pdf.footer')
    @else
        <div class="page-footer">
            <span>سامانه مدیریت و ممیزی انرژی صنعتی اُرسان - گزارش تحلیلی مشترک: {{ $customer->name }}</span>
            <span>صفحه ۳ از ۳</span>
        </div>
    @endif
</div>

{{-- اسکریپت رسم ۴ نمودار گزارش (ساختار هزینه، پراکندگی مصرف، گیج ضریب بار و نمودار سطوح توان) --}}
<script>
    document.addEventListener("DOMContentLoaded", function () {
        if (typeof ApexCharts === 'undefined') return;

        // ۱. نمودار دایره‌ای ساختار هزینه‌ها (صفحه ۱)
        var costEl = document.querySelector("#pdf-pie-cost");
        if (costEl) {
            new ApexCharts(costEl, {
                series: @json($costChartSeries),
                labels: @json($costChartLabels),
                chart: {
                    type: 'donut',
                    height: 155,
                    fontFamily: 'Vazirmatn, Tahoma, sans-serif',
                    animations: { enabled: false }
                },
                colors: ["#1a4d2e", "#8b5a2b", "#2a9d8f", "#3975bd", "#c58a44"],
                stroke: { show: true, colors: ['#ffffff'], width: 1.5 },
                dataLabels: {
                    enabled: true,
                    style: { fontSize: '8px', fontFamily: 'Vazirmatn' },
                    formatter: function (val) {
                        return Math.round(val).toLocaleString('fa-IR') + "٪";
                    }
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
                                    formatter: w => {
                                        const sum = w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                        return Number(sum).toLocaleString('fa-IR');
                                    }
                                }
                            }
                        }
                    }
                }
            }).render();
        }

        // ۲. نمودار دایره‌ای پراکندگی مصرف در بازه‌ها (صفحه ۲)
        var consumEl = document.querySelector("#pdf-pie-consum");
        if (consumEl) {
            new ApexCharts(consumEl, {
                series: [
                    {{ (float) $bill->consum->mid }},
                    {{ (float) $bill->consum->peak }},
                    {{ (float) $bill->consum->low }},
                    {{ (float) $bill->consum->friday }}
                ],
                labels: ['میان‌باری', 'اوج‌بار', 'کم‌باری', 'اوج جمعه'],
                chart: {
                    type: 'donut',
                    height: 145,
                    fontFamily: 'Vazirmatn, Tahoma, sans-serif',
                    animations: { enabled: false }
                },
                colors: ['#1a4d2e', '#8b5a2b', '#2a9d8f', '#3975bd'],
                stroke: { show: true, colors: ['#ffffff'], width: 1.5 },
                dataLabels: { enabled: true, style: { fontSize: '8px', fontFamily: 'Vazirmatn' } },
                legend: { position: 'left', fontSize: '8.5px', offsetY: 5 },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '60%',
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: 'کل مصرف',
                                    fontSize: '8.5px',
                                    fontWeight: 800,
                                    color: '#1a4d2e',
                                    formatter: w => {
                                        const sum = w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                        return Number(sum).toLocaleString('fa-IR');
                                    }
                                }
                            }
                        }
                    }
                }
            }).render();
        }

        // ۳. گیج شعاعی ضریب بار (صفحه ۲)
        var gaugeEl = document.querySelector("#pdf-lf-gauge");
        if (gaugeEl) {
            var lfVal = {{ (float) $bill->loadFactor() }};
            var lfColor = lfVal >= 70 ? '#1a4d2e' : (lfVal >= 50 ? '#c58a44' : '#dc2626');
            new ApexCharts(gaugeEl, {
                series: [lfVal],
                chart: {
                    type: 'radialBar',
                    height: 145,
                    fontFamily: 'Vazirmatn, Tahoma, sans-serif',
                    animations: { enabled: false },
                    sparkline: { enabled: true }
                },
                plotOptions: {
                    radialBar: {
                        startAngle: -100,
                        endAngle: 100,
                        track: { background: "#f1f5f9", strokeWidth: '95%' },
                        dataLabels: {
                            name: { show: false },
                            value: {
                                offsetY: 2,
                                fontSize: '16px',
                                fontWeight: '800',
                                formatter: v => Number(v).toLocaleString('fa-IR') + '٪'
                            }
                        }
                    }
                },
                fill: { colors: [lfColor] },
                labels: ['ضریب بار']
            }).render();
        }

        // ۴. نمودار میله‌ای مقایسه سطوح توان: قراردادی، دیماند ماکزیمم و توان متوسط (صفحه ۲)
        var hierEl = document.querySelector("#pdf-lf-hierarchy");
        if (hierEl) {
            new ApexCharts(hierEl, {
                series: [{
                    name: 'توان الکتریکی',
                    data: [
                        {{ (float) $bill->contractPower() }},
                        {{ (float) $bill->maxDemand() }},
                        {{ (float) $bill->consum->averageKWhPerHour($periodDays) }}
                    ]
                }],
                chart: {
                    type: 'bar',
                    height: 135,
                    fontFamily: 'Vazirmatn, Tahoma, sans-serif',
                    toolbar: { show: false },
                    animations: { enabled: false }
                },
                plotOptions: {
                    bar: {
                        horizontal: true,
                        distributed: true,
                        borderRadius: 4,
                        barHeight: '55%'
                    }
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
                    style: { fontSize: '8.5px', fontFamily: 'Vazirmatn', colors: ['#ffffff'] },
                    formatter: v => Number(v).toLocaleString('fa-IR') + ' kW'
                },
                legend: { show: false }
            }).render();
        }
    });
</script>
</body>
</html>
