<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>گزارش_تعدیلات_و_پرداخت_ها_{{ str_replace(' ', '_', $selectedCustomer->name) }}_{{ $accountType === 'energy' ? 'انرژی' : 'ترانزیت' }}</title>

    {{-- فونت وزیرمتن --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
    {{-- آیکون‌های پروژه --}}
    <link href="{{ asset('assets/css/icons.css') }}" rel="stylesheet" type="text/css">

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

        /* نوار باریک انتخاب بخش‌ها در بالای صفحه (مخفی در چاپ) */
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

        .a4-page.is-excluded {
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
        .kpi-card.brown  { border-top-color: var(--orsan-brown); }
        .kpi-card.gold   { border-top-color: var(--orsan-gold); }
        .kpi-card.danger { border-top-color: #dc2626; }
        .kpi-label {
            font-size: 8px;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 1px;
        }
        .kpi-number {
            font-size: 11.5px;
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

        /* جداول استاندارد */
        table.report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        table.report-table th,
        table.report-table td {
            border: 1px solid var(--border-color);
            padding: 3.5px 5px;
            text-align: center;
            font-size: 8.5px;
        }
        table.report-table th {
            background-color: var(--orsan-green);
            color: #ffffff;
            font-weight: 700;
            font-size: 8px;
        }
        table.report-table.brown-header th {
            background-color: var(--orsan-brown);
        }
        table.report-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-start { text-align: right !important; }
        .text-end   { text-align: left !important; }
        .num-cell {
            font-weight: 700;
            font-size: 8.8px;
            display: inline-block;
            font-variant-numeric: tabular-nums;
            direction: ltr;
        }
        .grand-total-row {
            background-color: var(--orsan-green-light) !important;
            font-weight: 900 !important;
        }
        .grand-total-row td {
            font-size: 8.8px !important;
            color: var(--orsan-green);
            border-top: 1.5px solid var(--orsan-green);
        }

        /* کادر هر بازه در ریز محاسبات */
        .interval-block {
            border: 1px solid var(--border-color);
            border-radius: 6px;
            overflow: hidden;
            margin-bottom: 5px;
            break-inside: avoid;
        }
        .interval-header {
            background: var(--bg-muted);
            border-bottom: 1px solid var(--border-color);
            padding: 3px 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 8.5px;
        }
        .interval-block table.report-table {
            margin-bottom: 0;
        }
        .interval-block table.report-table th,
        .interval-block table.report-table td {
            border-left: none;
            border-right: none;
        }

        /* باکس شرح تحلیلی نحوه محاسبه (روایت متنی) */
        .narrative-box {
            border: 1px solid var(--border-color);
            border-right: 4px solid var(--orsan-brown);
            border-radius: 7px;
            padding: 6px 9px;
            background: var(--orsan-brown-light);
            font-size: 8.4px;
            line-height: 1.55;
            margin-top: 5px;
            break-inside: avoid;
        }
        .narrative-box ul {
            margin: 3px 0 5px 0;
            padding-right: 16px;
        }
        .narrative-box li {
            margin-bottom: 2px;
            color: #1e293b;
        }
        .formula-strip {
            background: #ffffff;
            border: 1px dashed var(--orsan-brown);
            border-radius: 5px;
            padding: 3.5px 8px;
            text-align: center;
            font-weight: 800;
            font-size: 8.6px;
            color: var(--orsan-green);
            direction: ltr;
        }

        /* باکس تحلیل سیستمی ریشه مغایرت */
        .analysis-box {
            border: 1px solid #fde68a;
            border-right: 4px solid #d97706;
            border-radius: 7px;
            padding: 6px 9px;
            background: #fffbeb;
            font-size: 8.4px;
            line-height: 1.5;
            margin-top: 5px;
            break-inside: avoid;
        }
        .analysis-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 4px;
            font-weight: 800;
            color: #78350f;
        }
        .reason-item {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-right: 3px solid #d97706;
            border-radius: 5px;
            padding: 4px 7px;
            margin-bottom: 4px;
        }
        .reason-item:last-child {
            margin-bottom: 0;
        }
        .reason-item.success { border-right-color: #16a34a; background: #f0fdf4; border-color: #bbf7d0; }
        .reason-item.info    { border-right-color: #0284c7; background: #f0f9ff; border-color: #bae6fd; }
        .reason-item.warning { border-right-color: #d97706; background: #ffffff; border-color: #fde68a; }
        .reason-item.danger  { border-right-color: #dc2626; background: #fef2f2; border-color: #fecaca; }
        .reason-title {
            font-weight: 800;
            font-size: 8.5px;
            margin-bottom: 1px;
            color: #0f172a;
        }
        .reason-desc {
            font-size: 8px;
            color: #334155;
        }

        /* باکس‌های وضعیت فنی */
        .tech-status-box {
            border: 1px solid var(--border-color);
            border-right: 4px solid var(--orsan-green);
            border-radius: 7px;
            padding: 5px 9px;
            background: #f8fafc;
            font-size: 8.2px;
            line-height: 1.5;
            margin-top: 5px;
            break-inside: avoid;
        }

        /* بج‌های وضعیت */
        .status-badge {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 999px;
            font-size: 7.5px;
            font-weight: 700;
        }
        .status-matched  { background: #dcfce7; color: #166534; }
        .status-minor    { background: #e0f2fe; color: #075985; }
        .status-mismatch { background: #fee2e2; color: #991b1b; }
        .status-warning  { background: #fef3c7; color: #92400e; }

        /* کادر امضا */
        .signature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 10px;
            break-inside: avoid;
        }
        .signature-box {
            border: 1px dashed var(--border-color);
            border-radius: 6px;
            padding: 6px 8px 26px 8px;
            text-align: center;
            font-size: 8px;
            font-weight: 700;
            color: #475569;
            background: #fcfcfd;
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

    if (!function_exists('to_jalali_fa')) {
        function to_jalali_fa($date) {
            if (!$date) return '—';
            try {
                $carbon = $date instanceof \Carbon\Carbon ? $date : \Carbon\Carbon::parse($date);
                if (class_exists(\Morilog\Jalali\Jalalian::class)) {
                    return to_fa(\Morilog\Jalali\Jalalian::fromCarbon($carbon)->format('Y/m/d'));
                }
                if (class_exists(\Hekmatinasser\Verta\Verta::class)) {
                    return to_fa(\Hekmatinasser\Verta\Verta::instance($carbon)->format('Y/m/d'));
                }
                return to_fa($carbon->format('Y-m-d'));
            } catch (\Throwable $e) {
                return to_fa((string) $date);
            }
        }
    }

    $accountTitle   = $accountType === 'energy' ? 'حساب بهای انرژی مصرفی' : 'حساب هزینه ترانزیت (انتقال و توزیع)';
    $printDate      = to_jalali_fa(now());
    $netDebtVal     = (float) $kpi['total_open_debt'];
    $nextBillVal    = (float) $kpi['next_bill_projected'];
    $openEntriesCnt = $ledgerEntries->whereIn('status', ['open', 'partially_paid', 'credit'])->count();

    $targetNarrative = $targetExplanation['narrative'] ?? [];
    $targetAnalysis  = $targetExplanation['discrepancy_analysis'] ?? [];
@endphp

{{-- نوار باریک انتخاب بخش‌های چاپ در بالای گزارش --}}
<div class="slim-toolbar no-print">
    <div class="toolbar-tabs">
        <span class="toolbar-title">انتخاب بخش‌های چاپ:</span>
        <label class="tab-check"><input type="checkbox" data-target="page-calc-breakdown" checked onchange="syncPrintPages()"> ۱. محاسبه تعدیل، شرح و تحلیل مغایرت</label>
        <label class="tab-check"><input type="checkbox" data-target="page-ledger-history" checked onchange="syncPrintPages()"> ۲. دفتر کل بدهی‌ها و تاریخچه ادوار</label>
        <label class="tab-check"><input type="checkbox" data-target="page-payments-history" checked onchange="syncPrintPages()"> ۳. سوابق پرداخت‌ها و ریز تخصیص</label>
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
{{-- صفحه ۱: خلاصه وضعیت مالی، نتیجه محاسبه تعدیل دوره، شرح تحلیلی و تحلیل مغایرت --}}
{{-- ================================================================================= --}}
<section class="a4-page" id="page-calc-breakdown">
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
                <div class="title">گزارش جامع تعدیل بهای برق و ممیزی پرداخت‌ها</div>
                <span class="period-badge">
                    {{ $accountTitle }}
                    @if($targetCalculation)
                        | دوره {{ to_fa($targetCalculation->period_code) }}
                    @endif
                </span>
            </div>
            <div class="header-meta">
                <span class="header-tab-tag">بخش ۱: محاسبه تعدیل و تحلیل مغایرت</span>
                <div><strong>تاریخ گزارش:</strong> {{ $printDate }}</div>
                <div><strong>شناسه قبض:</strong> {{ to_fa($selectedCustomer->bill_identifier ?? '-') }}</div>
                <div class="page-counter"></div>
            </div>
        </div>

        <div class="customer-info-box">
            <div><strong>نام مشترک:</strong> {{ $selectedCustomer->name }}</div>
            <div><strong>سرفصل دفتر کل:</strong> {{ $accountType === 'energy' ? 'انرژی مصرفی' : 'هزینه ترانزیت' }}</div>
            <div><strong>قدرت قراردادی:</strong> {{ to_fa($selectedCustomer->contracted_demand ?? 0) }} kW</div>
            <div><strong>سطح ولتاژ:</strong> {{ $selectedCustomer->voltage_level ?? '—' }}</div>
            <div><strong>اسناد باز دفتر کل:</strong> {{ to_fa($openEntriesCnt) }} فقره</div>
            <div><strong>تعداد پرداخت‌ها:</strong> {{ to_fa($payments->count()) }} فقره</div>
            <div><strong>ضریب تعدیل دوره:</strong> {{ $targetCalculation ? to_fa($targetCalculation->divisor_used) : '—' }}</div>
            <div>
                <strong>وضعیت ممیزی تعدیل:</strong>
                @if($targetCalculation && $targetCalculation->discrepancy_amount !== null)
                    <span class="status-badge {{ abs((float)$targetCalculation->discrepancy_amount) <= 10000 ? 'status-matched' : 'status-mismatch' }}">
                        {{ abs((float)$targetCalculation->discrepancy_amount) <= 10000 ? 'تطابق کامل' : 'دارای مغایرت' }}
                    </span>
                @else
                    <span class="status-badge status-minor">محاسبه سیستمی</span>
                @endif
            </div>
        </div>

        {{-- کارت‌های KPI --}}
        <div class="kpi-grid">
            <div class="kpi-card danger">
                <div class="kpi-label">مانده مشمول تعدیل فعلی</div>
                <div class="kpi-number" style="color: #b91c1c;">{{ to_fa($kpi['remaining_eligible']) }}</div>
                <span class="kpi-unit">ریال (پایه مشمول دیرکرد)</span>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">مانده غیرمشمول فعلی</div>
                <div class="kpi-number">{{ to_fa($kpi['remaining_non_eligible']) }}</div>
                <span class="kpi-unit">ریال (مالیات، عوارض و جرائم)</span>
            </div>
            <div class="kpi-card brown">
                <div class="kpi-label">تراز کل باز دفتر کل</div>
                <div class="kpi-number" style="color: {{ $netDebtVal < 0 ? '#15803d' : 'var(--orsan-brown)' }};">
                    {{ to_fa(abs($netDebtVal)) }}
                </div>
                <span class="kpi-unit">ریال {{ $netDebtVal < 0 ? '(بستانکار)' : '(بدهکار)' }}</span>
            </div>
            <div class="kpi-card gold">
                <div class="kpi-label">تراز انتقالی به صورتحساب بعدی</div>
                <div class="kpi-number" style="color: {{ $nextBillVal < 0 ? '#15803d' : '#0f172a' }};">
                    {{ to_fa(abs($nextBillVal)) }}
                </div>
                <span class="kpi-unit">ریال {{ $nextBillVal < 0 ? '(بستانکار)' : '(با احتساب تعدیل)' }}</span>
            </div>
        </div>

        @if($targetCalculation)
            @php
                $calcNextEligible = (float) bcadd((string)$targetCalculation->next_bill_overdue_eligible, (string)$targetCalculation->next_bill_unmatured_eligible, 0);
                $calcNextTotal    = (float) $targetCalculation->next_bill_total_carried_forward;
            @endphp

            {{-- جدول خلاصه نتیجه محاسبه و تراز انتقالی به قبض بعدی --}}
            <div class="section-title">
                <span>۱. خلاصه محاسبه تعدیل دوره {{ to_fa($targetCalculation->period_code) }} و تراز انتقالی به صورتحساب بعدی</span>
                <span style="font-size: 8px; color: var(--orsan-brown);">
                    بازه: {{ to_jalali_fa($targetCalculation->period_start_date) }} تا {{ to_jalali_fa($targetCalculation->period_end_date) }} | ضریب: {{ to_fa($targetCalculation->divisor_used) }}
                </span>
            </div>

            <table class="report-table">
                <thead>
                <tr>
                    <th>تعدیل محاسبه‌شده دوره (Q)</th>
                    <th>عوارض برق ۱۰٪ تعدیل</th>
                    <th>مالیات ارزش افزوده ۱۰٪ تعدیل</th>
                    <th>تعدیل درج‌شده روی قبض رسمی</th>
                    <th>مغایرت (ریال)</th>
                    <th>تراز انتقالی به قبض بعدی</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td><span class="num-cell" style="color: var(--orsan-green);">{{ to_fa($targetCalculation->calculated_adjustment) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($targetCalculation->adjustment_duties) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($targetCalculation->adjustment_vat) }}</span></td>
                    <td><span class="num-cell">{{ $targetCalculation->official_bill_adjustment !== null ? to_fa($targetCalculation->official_bill_adjustment) : '—' }}</span></td>
                    <td>
                        @if($targetCalculation->discrepancy_amount === null)
                            —
                        @elseif(abs((float)$targetCalculation->discrepancy_amount) <= 10000)
                            <span class="status-badge status-matched">{{ to_fa($targetCalculation->discrepancy_amount) }} (منطبق)</span>
                        @else
                            <span class="status-badge status-mismatch">{{ to_fa($targetCalculation->discrepancy_amount) }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="num-cell" style="color: {{ $calcNextTotal < 0 ? '#15803d' : '#b91c1c' }};">
                            {{ to_fa(abs($calcNextTotal)) }}
                        </span>
                        @if($calcNextTotal < 0) <span class="status-badge status-matched">بستانکار</span> @endif
                    </td>
                </tr>
                </tbody>
            </table>

            {{-- ریز محاسبات گام‌به‌گام بازه‌های زمانی --}}
            <div class="section-title brown-bar">
                <span>۲. ریز محاسبات گام‌به‌گام بازه‌های زمانی (روش روز-ریال با شکست در نقاط واریز)</span>
                <span style="font-size: 8px; color: var(--orsan-brown);">
                    فرمول: &Sigma; (مانده مشمول &times; تعداد روز) &divide; {{ to_fa($targetCalculation->divisor_used) }}
                </span>
            </div>

            @foreach($targetCalculation->calculation_steps ?? [] as $step)
                <div class="interval-block">
                    <div class="interval-header">
                        <div>
                            <span class="status-badge status-warning">بازه {{ to_fa($step['interval_index']) }}</span>
                            <strong>از تاریخ {{ to_jalali_fa($step['from']) }} تا {{ to_jalali_fa($step['to']) }}</strong>
                        </div>
                        <div>
                            <span style="color: #64748b;">مبلغ تعدیل گرد شده این بازه:</span>
                            <strong style="color: var(--orsan-green);">{{ to_fa($step['adjustment']) }} ریال</strong>
                        </div>
                    </div>

                    <table class="report-table">
                        <thead>
                        <tr>
                            <th class="text-start" style="width: 24%;">دوره بدهی</th>
                            <th style="width: 26%;">مانده مشمول (ریال)</th>
                            <th style="width: 12%;">مدت شمول</th>
                            <th style="width: 22%;">حاصل‌ضرب (روز-ریال)</th>
                            <th class="text-end" style="width: 16%;">سهم تعدیل (&divide; {{ to_fa($targetCalculation->divisor_used) }})</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($step['layers'] ?? [] as $layer)
                            @php
                                $rawBalance  = (float) $layer['eligible_balance'];
                                $hasDecimals = abs($rawBalance - round($rawBalance)) > 0.00001;
                                $isOpening   = str_contains((string) $layer['period_code'], '-op');
                                $cleanPeriod = str_replace('-op', '', (string) $layer['period_code']);
                                $layerShare  = bcdiv((string) $layer['day_rial'], (string) $targetCalculation->divisor_used, 0);
                            @endphp
                            <tr>
                                <td class="text-start">
                                    @if($isOpening)
                                        <strong>دوره {{ to_fa($cleanPeriod) }}</strong>
                                        <span class="status-badge status-warning">افتتاحیه</span>
                                    @else
                                        <strong>بدهی دوره {{ to_fa($cleanPeriod) }}</strong>
                                    @endif
                                </td>
                                <td><span class="num-cell">{{ to_fa($rawBalance, $hasDecimals ? 4 : 0) }}</span></td>
                                <td>{{ to_fa($layer['days']) }} روز</td>
                                <td><span class="num-cell">{{ to_fa($layer['day_rial'], 0) }}</span></td>
                                <td class="text-end"><span class="num-cell" style="color: var(--orsan-green);">{{ to_fa($layerShare) }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="color: #64748b;">در این بازه بدهی سررسیدگذشته مشمول تعدیل وجود نداشته است (تعدیل صفر).</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach

            <table class="report-table">
                <tbody>
                <tr class="grand-total-row">
                    <td class="text-start">جمع کل تعدیل محاسبه‌شده دوره {{ to_fa($targetCalculation->period_code) }} (مجموع بازه‌ها)</td>
                    <td class="text-end"><span class="num-cell">{{ to_fa($targetCalculation->calculated_adjustment) }} ریال</span></td>
                </tr>
                </tbody>
            </table>

            {{-- بخش ۳: شرح تحلیلی نحوه محاسبه (روایت متنی گام‌به‌گام) --}}
            @if(!empty($targetNarrative['narrative_lines']))
                <div class="narrative-box">
                    <div style="font-weight: 800; color: var(--orsan-brown); font-size: 8.8px;">
                        ۳. شرح تحلیلی نحوه محاسبه تعدیل دوره {{ to_fa($targetCalculation->period_code) }} (ضریب {{ to_fa($targetCalculation->divisor_used) }}):
                    </div>
                    <ul>
                        @foreach($targetNarrative['narrative_lines'] as $line)
                            <li>{{ to_fa($line) }}</li>
                        @endforeach
                    </ul>
                    @if(!empty($targetNarrative['summary_formula']))
                        <div class="formula-strip">{{ to_fa($targetNarrative['summary_formula']) }}</div>
                    @endif
                </div>
            @endif

            {{-- بخش ۴: تشخیص سیستمی علت مغایرت با صورتحساب رسمی --}}
            @if(!empty($targetAnalysis['reasons']))
                <div class="analysis-box">
                    <div class="analysis-header">
                        <span>۴. تشخیص سیستمی ریشه مغایرت با صورتحساب رسمی:</span>
                        <span class="status-badge {{ ($targetAnalysis['color'] ?? '') === 'success' ? 'status-matched' : (($targetAnalysis['color'] ?? '') === 'danger' ? 'status-mismatch' : 'status-warning') }}">
                            {{ $targetAnalysis['badge'] ?? 'بررسی مغایرت' }}
                        </span>
                    </div>
                    @foreach($targetAnalysis['reasons'] as $reason)
                        <div class="reason-item {{ $reason['severity'] ?? 'warning' }}">
                            <div class="reason-title">{{ to_fa($reason['title']) }}</div>
                            <div class="reason-desc">{{ to_fa($reason['description']) }}</div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="tech-status-box">
                <strong>یادداشت فنی مبنای محاسبه:</strong>
                طبق دستورالعمل اجرایی شرکت توانیر (شماره ۱۴۰۴/۱۱/۶۵۶۴۴)، شروع شمول تعدیل هر صورتحساب از فردای پایان مهلت پرداخت محاسبه می‌شود.
                مبلغ تعدیل دوره جاری و مالیات/عوارض آن به پایه مشمول دوره‌های آتی اضافه نشده (عدم جریمه مرکب) و پرداخت‌های جزئی مطابق ضوابط به صورت تسهیم نسبی (Pro-Rata) یا کسر مستقیم از اصل مشمول اعمال گردیده‌اند.
            </div>
        @else
            <div class="tech-status-box">
                <strong>اطلاعیه:</strong> هنوز محاسبه تعدیلی برای این سرفصل در سامانه اجرا نشده است.
            </div>
        @endif
    </div>

    <div class="page-footer">
        <span>تولید شده توسط سامانه هوشمند پایش و مدیریت انرژی اُرسان (کاوشگران انرژی اُرسان)</span>
        <span>{{ $selectedCustomer->name }} | {{ $accountTitle }}</span>
        <span class="page-counter"></span>
    </div>
</section>


{{-- ================================================================================= --}}
{{-- صفحه ۲: دفتر کل صورتحساب‌ها، اصلاحیه‌های بستانکار و تاریخچه تعدیل ادوار --}}
{{-- ================================================================================= --}}
<section class="a4-page" id="page-ledger-history">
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
                <div class="title">دفتر کل بدهی‌ها و تاریخچه تعدیل ادوار</div>
                <span class="period-badge">{{ $selectedCustomer->name }} | {{ $accountTitle }}</span>
            </div>
            <div class="header-meta">
                <span class="header-tab-tag">بخش ۲: دفتر کل و تاریخچه ادوار</span>
                <div><strong>تاریخ گزارش:</strong> {{ $printDate }}</div>
                <div><strong>شناسه قبض:</strong> {{ to_fa($selectedCustomer->bill_identifier ?? '-') }}</div>
                <div class="page-counter"></div>
            </div>
        </div>

        {{-- جدول ۱: دفتر کل صورتحساب‌ها و بستانکاری‌ها --}}
        <div class="section-title">
            <span>۱. ریز اسناد دفتر کل صورتحساب‌ها، مانده‌های افتتاحیه و اصلاحیه‌های بستانکار</span>
            <span style="font-size: 8px; color: var(--orsan-brown);">تعداد کل اسناد: {{ to_fa($ledgerEntries->count()) }} رکورد</span>
        </div>

        <table class="report-table">
            <thead>
            <tr>
                <th>دوره</th>
                <th>نوع سند</th>
                <th>مهلت پرداخت</th>
                <th>شروع شمول تعدیل</th>
                <th>مشمول اولیه (ریال)</th>
                <th>مانده مشمول فعلی</th>
                <th>مانده غیرمشمول فعلی</th>
                <th>وضعیت</th>
            </tr>
            </thead>
            <tbody>
            @forelse($ledgerEntries as $entry)
                @php
                    $isOpeningRow = $entry->entry_type === 'opening_balance' || str_contains((string) $entry->period_code, '-op');
                    $isCreditRow  = $entry->entry_type === 'credit_adjustment';
                    $cleanRowCode = str_replace(['-op', '-adj'], '', (string) $entry->period_code);
                    $initElig     = (float) $entry->initial_eligible_amount;
                    $remElig      = (float) $entry->remaining_eligible_amount;
                    $remNonElig   = (float) $entry->remaining_non_eligible_amount;
                @endphp
                <tr>
                    <td><strong>{{ to_fa($cleanRowCode) }}</strong></td>
                    <td>
                        @if($isCreditRow)
                            <span class="status-badge status-matched">اصلاحیه بستانکار</span>
                        @elseif($isOpeningRow)
                            <span class="status-badge status-warning">مانده افتتاحیه</span>
                        @else
                            صورتحساب دوره
                        @endif
                    </td>
                    <td>{{ $isCreditRow ? '—' : to_jalali_fa($entry->due_date) }}</td>
                    <td>{{ to_jalali_fa($entry->eligible_from_date) }}</td>
                    <td>
                        <span class="num-cell" style="color: {{ $initElig < 0 ? '#15803d' : '#0f172a' }};">
                            {{ to_fa(abs($initElig)) }}
                        </span>
                    </td>
                    <td>
                        <span class="num-cell" style="color: {{ $remElig < 0 ? '#15803d' : ($remElig > 0 ? '#b91c1c' : '#64748b') }};">
                            {{ to_fa(abs($remElig), abs($remElig - round($remElig)) > 0.0001 ? 2 : 0) }}
                        </span>
                    </td>
                    <td>
                        <span class="num-cell" style="color: {{ $remNonElig < 0 ? '#15803d' : '#0f172a' }};">
                            {{ to_fa(abs($remNonElig), abs($remNonElig - round($remNonElig)) > 0.0001 ? 2 : 0) }}
                        </span>
                    </td>
                    <td>
                        @if($entry->status === 'credit')
                            <span class="status-badge status-matched">بستانکار باز</span>
                        @elseif($entry->status === 'settled')
                            <span class="status-badge status-minor">تسویه‌شده</span>
                        @elseif($entry->status === 'partially_paid')
                            <span class="status-badge status-warning">تسویه جزئی</span>
                        @else
                            <span class="status-badge status-mismatch">باز</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="color: #64748b;">سندی در دفتر کل این سرفصل ثبت نشده است.</td>
                </tr>
            @endforelse
            <tr class="grand-total-row">
                <td colspan="5" class="text-start">جمع مانده‌های باز فعلی در دفتر کل</td>
                <td><span class="num-cell">{{ to_fa(abs((float)$kpi['remaining_eligible'])) }}</span></td>
                <td><span class="num-cell">{{ to_fa(abs((float)$kpi['remaining_non_eligible'])) }}</span></td>
                <td>{{ $netDebtVal < 0 ? 'بستانکار' : 'بدهکار' }}</td>
            </tr>
            </tbody>
        </table>

        {{-- جدول ۲: تاریخچه محاسبات تعدیل و ممیزی ادوار --}}
        <div class="section-title brown-bar">
            <span>۲. تاریخچه محاسبات تعدیل، مغایرت‌گیری با قبوض رسمی و تشخیص سیستمی علت اختلاف</span>
            <span style="font-size: 8px; color: var(--orsan-brown);">تعداد ادوار محاسبه‌شده: {{ to_fa($calculations->count()) }} دوره</span>
        </div>

        <table class="report-table brown-header">
            <thead>
            <tr>
                <th>دوره</th>
                <th>بازه محاسبه</th>
                <th>ضریب</th>
                <th>تعدیل محاسبه‌شده (Q)</th>
                <th>تعدیل قبض رسمی</th>
                <th>مغایرت (ریال)</th>
                <th>تشخیص سیستمی علت مغایرت</th>
                <th>تراز انتقالی به قبض بعد</th>
            </tr>
            </thead>
            <tbody>
            @forelse($calculations as $calc)
                @php
                    $rowNextVal  = (float) $calc->next_bill_total_carried_forward;
                    $rowAnalysis = $explanationsById[$calc->id]['discrepancy_analysis'] ?? null;
                    $badgeClass  = match($rowAnalysis['color'] ?? 'secondary') {
                        'success' => 'status-matched',
                        'danger'  => 'status-mismatch',
                        'warning' => 'status-warning',
                        default   => 'status-minor',
                    };
                @endphp
                <tr>
                    <td><strong>{{ to_fa($calc->period_code) }}</strong></td>
                    <td>{{ to_jalali_fa($calc->period_start_date) }} تا {{ to_jalali_fa($calc->period_end_date) }}</td>
                    <td>{{ to_fa($calc->divisor_used) }}</td>
                    <td><span class="num-cell" style="color: var(--orsan-green);">{{ to_fa($calc->calculated_adjustment) }}</span></td>
                    <td><span class="num-cell">{{ $calc->official_bill_adjustment !== null ? to_fa($calc->official_bill_adjustment) : '—' }}</span></td>
                    <td>
                        @if($calc->discrepancy_amount === null)
                            —
                        @elseif(abs((float)$calc->discrepancy_amount) <= 10000)
                            <span class="status-badge status-matched">{{ to_fa($calc->discrepancy_amount) }} (منطبق)</span>
                        @else
                            <span class="status-badge status-mismatch">{{ to_fa($calc->discrepancy_amount) }}</span>
                        @endif
                    </td>
                    <td>
                        @if($rowAnalysis)
                            <span class="status-badge {{ $badgeClass }}">{{ $rowAnalysis['badge'] }}</span>
                        @else
                            —
                        @endif
                    </td>
                    <td>
                        <span class="num-cell" style="color: {{ $rowNextVal < 0 ? '#15803d' : '#0f172a' }};">
                            {{ to_fa(abs($rowNextVal)) }}
                        </span>
                        @if($rowNextVal < 0) <span class="status-badge status-matched">بستانکار</span> @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="color: #64748b;">هنوز محاسبه تعدیلی برای این سرفصل ثبت نشده است.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="page-footer">
        <span>تولید شده توسط سامانه هوشمند پایش و مدیریت انرژی اُرسان (کاوشگران انرژی اُرسان)</span>
        <span>{{ $selectedCustomer->name }} | {{ $accountTitle }}</span>
        <span class="page-counter"></span>
    </div>
</section>


{{-- ================================================================================= --}}
{{-- صفحه ۳: سوابق پرداخت‌ها، اسناد تهاتر و ریز تخصیص روی صورتحساب‌ها --}}
{{-- ================================================================================= --}}
<section class="a4-page" id="page-payments-history">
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
                <div class="title">گزارش سوابق پرداخت‌ها و ریز تخصیص روی بدهی‌ها</div>
                <span class="period-badge">{{ $selectedCustomer->name }} | {{ $accountTitle }}</span>
            </div>
            <div class="header-meta">
                <span class="header-tab-tag">بخش ۳: سوابق پرداخت‌ها و تخصیص</span>
                <div><strong>تاریخ گزارش:</strong> {{ $printDate }}</div>
                <div><strong>شناسه قبض:</strong> {{ to_fa($selectedCustomer->bill_identifier ?? '-') }}</div>
                <div class="page-counter"></div>
            </div>
        </div>

        {{-- جدول ۱: فهرست کامل پرداخت‌ها و اسناد تسویه --}}
        <div class="section-title">
            <span>۱. فهرست پرداخت‌های نقدی، تهاتر کالا و تسویه‌های اداره امور مالیاتی</span>
            <span style="font-size: 8px; color: var(--orsan-brown);">تعداد کل اسناد پرداخت: {{ to_fa($payments->count()) }} فقره</span>
        </div>

        <table class="report-table">
            <thead>
            <tr>
                <th>ردیف</th>
                <th>تاریخ فیش / احراز</th>
                <th>تاریخ مؤثر در تعدیل</th>
                <th>روش تسویه</th>
                <th>نحوه تخصیص</th>
                <th>مبلغ کل واریزی (ریال)</th>
                <th>کسر از اصل مشمول</th>
                <th>کسر از غیرمشمول</th>
                <th>شماره پیگیری / سند</th>
            </tr>
            </thead>
            <tbody>
            @php
                $totalPaidSum       = '0';
                $totalAllocEligSum  = '0';
                $totalAllocNonElig  = '0';
            @endphp
            @forelse($payments as $idx => $pay)
                @php
                    $sumAllocEligible    = (string) $pay->allocations->sum('allocated_to_eligible');
                    $sumAllocNonEligible = (string) $pay->allocations->sum('allocated_to_non_eligible');

                    $totalPaidSum      = bcadd($totalPaidSum, (string) $pay->amount, 0);
                    $totalAllocEligSum = bcadd($totalAllocEligSum, $sumAllocEligible, 2);
                    $totalAllocNonElig = bcadd($totalAllocNonElig, $sumAllocNonEligible, 2);

                    $methodLabel = match($pay->payment_method) {
                        'commodity_offset'      => 'تهاتر کالا (تبصره ۶)',
                        'tax_office_collection' => 'امور مالیاتی (تبصره ۷)',
                        default                 => 'نقدی / بانکی',
                    };
                    $isDirect = ($pay->allocation_mode ?? 'pro_rata') === 'direct_eligible';
                @endphp
                <tr>
                    <td>{{ to_fa($idx + 1) }}</td>
                    <td>{{ to_jalali_fa($pay->payment_date) }}</td>
                    <td><strong>{{ to_jalali_fa($pay->effective_date) }}</strong></td>
                    <td>{{ $methodLabel }}</td>
                    <td>
                        <span class="status-badge {{ $isDirect ? 'status-warning' : 'status-minor' }}">
                            {{ $isDirect ? 'کسر مستقیم مشمول' : 'تسهیم نسبی' }}
                        </span>
                    </td>
                    <td><span class="num-cell" style="color: #15803d;">{{ to_fa($pay->amount) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($sumAllocEligible, 2) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($sumAllocNonEligible, 2) }}</span></td>
                    <td>{{ $pay->tracking_code ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="color: #64748b;">هنوز پرداختی برای این سرفصل ثبت نشده است.</td>
                </tr>
            @endforelse
            @if($payments->isNotEmpty())
                <tr class="grand-total-row">
                    <td colspan="5" class="text-start">جمع کل پرداخت‌ها و مبالغ تخصیص‌یافته</td>
                    <td><span class="num-cell">{{ to_fa($totalPaidSum) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($totalAllocEligSum, 2) }}</span></td>
                    <td><span class="num-cell">{{ to_fa($totalAllocNonElig, 2) }}</span></td>
                    <td>—</td>
                </tr>
            @endif
            </tbody>
        </table>

        {{-- جدول ۲: ماتریس ریز تخصیص پرداخت‌ها روی دوره‌های صورتحساب --}}
        <div class="section-title brown-bar">
            <span>۲. ریز تخصیص پرداخت‌ها روی دوره‌های صورتحساب (مطابق تبصره‌های ۴ و ۵ توانیر)</span>
            <span style="font-size: 8px; color: var(--orsan-brown);">جزئیات سهم مشمول و غیرمشمول</span>
        </div>

        <table class="report-table brown-header">
            <thead>
            <tr>
                <th>تاریخ مؤثر پرداخت</th>
                <th>سند / کد پیگیری</th>
                <th>دوره صورتحساب</th>
                <th>ضریب تخصیص (&alpha;)</th>
                <th>کسر از اصل مشمول (ریال)</th>
                <th>کسر از غیرمشمول (ریال)</th>
            </tr>
            </thead>
            <tbody>
            @php $hasAnyAllocation = false; @endphp
            @foreach($payments as $pay)
                @foreach($pay->allocations as $alloc)
                    @php
                        $hasAnyAllocation = true;
                        $allocPeriodClean = str_replace(['-op', '-adj'], '', (string) ($alloc->ledgerEntry?->period_code ?? '—'));
                    @endphp
                    <tr>
                        <td>{{ to_jalali_fa($pay->effective_date) }}</td>
                        <td>{{ $pay->tracking_code ?? '—' }}</td>
                        <td><strong>{{ to_fa($allocPeriodClean) }}</strong></td>
                        <td>٪{{ to_fa((float)$alloc->allocation_ratio * 100, 4) }}</td>
                        <td><span class="num-cell" style="color: var(--orsan-green);">{{ to_fa($alloc->allocated_to_eligible, 2) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($alloc->allocated_to_non_eligible, 2) }}</span></td>
                    </tr>
                @endforeach
            @endforeach
            @if(!$hasAnyAllocation)
                <tr>
                    <td colspan="6" style="color: #64748b;">رکورد تخصیصی برای نمایش وجود ندارد.</td>
                </tr>
            @endif
            </tbody>
        </table>


    </div>

    <div class="page-footer">
        <span>تولید شده توسط سامانه هوشمند پایش و مدیریت انرژی اُرسان (کاوشگران انرژی اُرسان)</span>
        <span>{{ $selectedCustomer->name }} | {{ $accountTitle }}</span>
        <span class="page-counter"></span>
    </div>
</section>

<script>
    function syncPrintPages() {
        const checkboxes = document.querySelectorAll('.slim-toolbar input[type="checkbox"][data-target]');
        checkboxes.forEach(cb => {
            const targetEl = document.getElementById(cb.dataset.target);
            if (targetEl) {
                targetEl.classList.toggle('is-excluded', !cb.checked);
            }
        });

        const visiblePages = Array.from(document.querySelectorAll('.a4-page:not(.is-excluded)'));
        const total = visiblePages.length;

        visiblePages.forEach((page, index) => {
            page.classList.toggle('is-last-visible', index === total - 1);
            const counters = page.querySelectorAll('.page-counter');
            counters.forEach(counter => {
                counter.textContent = `صفحه ${(index + 1).toLocaleString('fa-IR')} از ${total.toLocaleString('fa-IR')}`;
            });
        });

        const allChecked = Array.from(checkboxes).every(cb => cb.checked);
        const toggleBtn = document.getElementById('btn-toggle-all');
        if (toggleBtn) {
            toggleBtn.textContent = allChecked ? 'لغو انتخاب همه' : 'انتخاب همه';
        }
    }

    function toggleAllTabs() {
        const checkboxes = Array.from(document.querySelectorAll('.slim-toolbar input[type="checkbox"][data-target]'));
        const allChecked = checkboxes.every(cb => cb.checked);
        checkboxes.forEach(cb => cb.checked = !allChecked);
        syncPrintPages();
    }

    document.addEventListener('DOMContentLoaded', syncPrintPages);
</script>

</body>
</html>
