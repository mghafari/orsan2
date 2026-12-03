@if(isset($result))
    @once
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css">
        <script src="{{ asset('assets/libs/apexcharts/apexcharts.min.js') }}"></script>
    @endonce

    <style>
        :root {
            --orsan-green: #1a4d2e;
            --orsan-green-light: #eef5f0;
            --orsan-brown: #8b5a2b;
            --orsan-brown-light: #fdf8f3;
            --orsan-gold: #c58a44;
            --orsan-border: #d8e3dc;
            --orsan-bg-muted: #f8fafc;
        }

        /* نگه‌داشتن ویوی چاپ خارج از دید در حالت عادی با حفظ عرض واقعی 210mm برای رندر دقیق ApexCharts */
        @media screen {
            #procurement-print-view {
                position: fixed;
                left: -99999px;
                top: 0;
                width: 210mm;
                visibility: hidden;
                pointer-events: none;
                z-index: -1;
            }
            #procurement-print-view.is-preview-open {
                position: fixed;
                inset: 0;
                width: 100%;
                height: 100vh;
                overflow-y: auto;
                background: #cbd5e1;
                padding: 20px 0 40px;
                visibility: visible;
                pointer-events: auto;
                z-index: 9999;
            }
        }

        #procurement-print-view {
            font-family: 'Vazirmatn', Tahoma, sans-serif;
            color: #1e293b;
            direction: rtl;
            text-align: right;
            font-size: 9.5px;
            line-height: 1.42;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        #procurement-print-view * {
            box-sizing: border-box;
            font-family: 'Vazirmatn', Tahoma, sans-serif;
        }

        /* نوار ابزار پیش‌نمایش A4 */
        #procurement-print-view .preview-toolbar {
            width: 210mm;
            margin: 0 auto 14px auto;
            background: var(--orsan-green);
            color: #ffffff;
            padding: 10px 16px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        #procurement-print-view .btn-toolbar {
            background: #ffffff;
            color: var(--orsan-green);
            border: none;
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        #procurement-print-view .btn-toolbar.secondary {
            background: rgba(255, 255, 255, 0.15);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.35);
        }

        /* قاب استاندارد برگه A4 عمودی */
        #procurement-print-view .a4-page {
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
        #procurement-print-view .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid var(--orsan-green);
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        #procurement-print-view .header-brand-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        #procurement-print-view .header-logo {
            width: 68px;
            height: 68px;
            object-fit: contain;
        }
        #procurement-print-view .header-brand .company {
            font-size: 13px;
            font-weight: 900;
            color: var(--orsan-green);
            display: block;
        }
        #procurement-print-view .header-brand .sub {
            font-size: 8.5px;
            font-weight: 700;
            color: var(--orsan-brown);
        }
        #procurement-print-view .header-center {
            text-align: center;
        }
        #procurement-print-view .header-center .title {
            font-size: 13.5px;
            font-weight: 900;
            color: var(--orsan-green);
        }
        #procurement-print-view .header-center .period-badge {
            display: inline-block;
            background: var(--orsan-brown);
            color: #ffffff;
            padding: 1.5px 10px;
            border-radius: 12px;
            font-size: 9px;
            font-weight: 700;
            margin-top: 3px;
        }
        #procurement-print-view .header-meta {
            text-align: left;
            font-size: 8.5px;
            color: #475569;
            line-height: 1.55;
        }

        /* نوار شناسنامه مشترک */
        #procurement-print-view .customer-info-box {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 4px 10px;
            background: var(--orsan-bg-muted);
            border: 1px solid var(--orsan-border);
            border-right: 4px solid var(--orsan-green);
            border-radius: 8px;
            padding: 6px 10px;
            margin-bottom: 8px;
            font-size: 8.8px;
        }

        /* کارت‌های KPI */
        #procurement-print-view .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 8px;
        }
        #procurement-print-view .kpi-card {
            background: #ffffff;
            border: 1px solid var(--orsan-border);
            border-top: 3px solid var(--orsan-green);
            border-radius: 8px;
            padding: 6px 8px;
            text-align: center;
        }
        #procurement-print-view .kpi-card.brown { border-top-color: var(--orsan-brown); }
        #procurement-print-view .kpi-card.gold  { border-top-color: var(--orsan-gold); }
        #procurement-print-view .kpi-label {
            font-size: 8.2px;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 2px;
        }
        #procurement-print-view .kpi-number {
            font-size: 12.5px;
            font-weight: 900;
            color: #0f172a;
            direction: ltr;
            display: inline-block;
            font-variant-numeric: tabular-nums;
        }
        #procurement-print-view .kpi-unit {
            font-size: 7.5px;
            color: #64748b;
            display: block;
        }

        /* سرتیتر بخش‌ها */
        #procurement-print-view .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(to left, var(--orsan-green-light), #ffffff 78%);
            border-right: 4px solid var(--orsan-green);
            border-bottom: 1px solid var(--orsan-border);
            border-radius: 0 6px 6px 0;
            padding: 4px 8px;
            margin: 7px 0 5px 0;
            font-size: 9.8px;
            font-weight: 800;
            color: var(--orsan-green);
        }
        #procurement-print-view .section-title.brown-bar {
            border-right-color: var(--orsan-brown);
            color: var(--orsan-brown);
            background: linear-gradient(to left, var(--orsan-brown-light), #ffffff 78%);
        }

        /* شبکه‌های چیدمان و باکس نمودار */
        #procurement-print-view .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 6px;
        }
        #procurement-print-view .grid-cost {
            display: grid;
            grid-template-columns: 46% 52.5%;
            justify-content: space-between;
            align-items: stretch;
            margin-bottom: 6px;
        }
        #procurement-print-view .chart-box {
            border: 1px solid var(--orsan-border);
            border-radius: 8px;
            padding: 5px 7px;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        #procurement-print-view .chart-box-header {
            font-size: 8.8px;
            font-weight: 800;
            color: var(--orsan-brown);
            text-align: center;
            border-bottom: 1px dashed var(--orsan-border);
            padding-bottom: 3px;
            margin-bottom: 3px;
        }

        /* جداول استاندارد گزارش */
        #procurement-print-view table.report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }
        #procurement-print-view table.report-table th,
        #procurement-print-view table.report-table td {
            border: 1px solid var(--orsan-border);
            padding: 3.5px 5px;
            text-align: center;
            font-size: 8.6px;
        }
        #procurement-print-view table.report-table th {
            background-color: var(--orsan-green);
            color: #ffffff;
            font-weight: 700;
            font-size: 8.2px;
        }
        #procurement-print-view table.report-table.brown-header th {
            background-color: var(--orsan-brown);
        }
        #procurement-print-view table.report-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        #procurement-print-view .text-start { text-align: right !important; }
        #procurement-print-view .num-cell {
            font-weight: 700;
            font-size: 9px;
            direction: ltr;
            display: inline-block;
            font-variant-numeric: tabular-nums;
        }
        #procurement-print-view .grand-total-row {
            background-color: var(--orsan-green-light) !important;
            font-weight: 900 !important;
        }
        #procurement-print-view .grand-total-row td {
            font-size: 9px !important;
            color: var(--orsan-green);
            border-top: 1.5px solid var(--orsan-green);
        }
        #procurement-print-view .brown-total-row {
            background-color: var(--orsan-brown-light) !important;
            font-weight: 900 !important;
        }
        #procurement-print-view .brown-total-row td {
            font-size: 9px !important;
            color: var(--orsan-brown);
            border-top: 1.5px solid var(--orsan-brown);
        }

        /* باکس‌های توضیحات و وضعیت */
        #procurement-print-view .tech-status-box {
            border: 1px solid var(--orsan-border);
            border-right: 4px solid var(--orsan-green);
            border-radius: 8px;
            padding: 5px 9px;
            background: #f8fafc;
            font-size: 8.6px;
            margin-bottom: 6px;
        }
        #procurement-print-view .tech-status-box.amber {
            border-right-color: var(--orsan-gold);
            background: #fffbeb;
        }
        #procurement-print-view .status-badge {
            display: inline-block;
            padding: 1px 6px;
            border-radius: 999px;
            font-size: 7.8px;
            font-weight: 700;
        }
        #procurement-print-view .status-matched  { background: #dcfce7; color: #166534; }
        #procurement-print-view .status-minor    { background: #e0f2fe; color: #075985; }
        #procurement-print-view .status-mismatch { background: #fee2e2; color: #991b1b; }

        /* فوتر پایین هر برگه */
        #procurement-print-view .page-footer {
            border-top: 1px solid var(--orsan-border);
            padding-top: 4px;
            margin-top: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 8px;
            color: #64748b;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 0;
            }
            html, body {
                width: 210mm !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
                background: #ffffff !important;
            }
            body > #loader,
            .no-print,
            .preview-toolbar {
                display: none !important;
            }
            .page {
                display: block !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .page > :not(.main-content) {
                display: none !important;
            }
            .main-content.app-content,
            .main-content .container-fluid {
                display: block !important;
                position: static !important;
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .main-content .container-fluid > :not(#procurement-print-view) {
                display: none !important;
            }
            #procurement-print-view {
                position: static !important;
                left: auto !important;
                visibility: visible !important;
                display: block !important;
                width: 210mm !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            #procurement-print-view .a4-page {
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
            #procurement-print-view .a4-page:last-of-type {
                page-break-after: auto;
                break-after: auto;
            }
        }
    </style>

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

        // متغیرهای پایه با مقدار جایگزین جهت استقلال کامل پارشیال
        $validated          = $validated ?? [];
        $fin                = $fin ?? ($result['financial_summary'] ?? []);
        $plan               = $plan ?? ($result['purchases'] ?? []);
        $simBill            = $simBill ?? $result['simulated_bill'];
        $baseBill           = $baseBill ?? $result['baseline_bill'];

        $totalGrossKwh      = $totalGrossKwh ?? collect($result['slot_balance'] ?? [])->sum('gross_consumption');
        $totalPeriodHours   = $totalPeriodHours ?? (float) collect($result['applied_hours'] ?? [])->sum();

        $baseBillPerKwh     = $baseBillPerKwh ?? ($totalGrossKwh > 0 ? round($baseBill->currentPeriodTotal() / $totalGrossKwh) : 0);
        $simBillPerKwh      = $simBillPerKwh ?? ($totalGrossKwh > 0 ? round($simBill->currentPeriodTotal() / $totalGrossKwh) : 0);
        $baseTotalPerKwh    = $baseTotalPerKwh ?? ($totalGrossKwh > 0 ? round(($fin['baseline_total_outflow'] ?? 0) / $totalGrossKwh) : 0);
        $optTotalPerKwh     = $optTotalPerKwh ?? ($totalGrossKwh > 0 ? round(($fin['optimal_total_outflow'] ?? 0) / $totalGrossKwh) : 0);
        $savedPerKwh        = $savedPerKwh ?? ($baseTotalPerKwh - $optTotalPerKwh);

        $planRenewableKwh    = $planRenewableKwh ?? (float) ($plan['renewable']['total_kwh'] ?? 0);
        $planFlatKwh         = $planFlatKwh ?? (float) ($plan['flat']['total_kwh'] ?? 0);
        $planSlotKwh         = $planSlotKwh ?? (float) ($plan['slot']['total_kwh'] ?? 0);
        $planTotalKwh        = $planTotalKwh ?? ($planRenewableKwh + $planFlatKwh + $planSlotKwh);
        $activePlanChannels  = $activePlanChannels ?? ((int) ($planRenewableKwh > 0) + (int) ($planFlatKwh > 0) + (int) ($planSlotKwh > 0));

        // شاخص‌های فنی و مالی صفحه چاپ
        $printPeriodDays    = (int) ($result['applied_rates']['day_count'] ?? 30);
        $printPeriodHours   = $totalPeriodHours > 0 ? $totalPeriodHours : ($printPeriodDays * 24);
        $printContractKw    = (float) ($validated['contract_power'] ?? ($customer->contracted_demand ?? 0));
        $printUseKw         = (float) ($validated['use_power'] ?? 0);
        $printReactiveKvar  = (float) ($validated['reactive_use'] ?? 0);
        $printAvgKw         = $printPeriodHours > 0 ? ($totalGrossKwh / $printPeriodHours) : 0;
        $printCosPhi        = $totalGrossKwh > 0
            ? ($totalGrossKwh / sqrt(pow($totalGrossKwh, 2) + pow($printReactiveKvar, 2)))
            : 1.0;
        $printLoadFactor    = $printUseKw > 0 ? min(100, ($printAvgKw / $printUseKw) * 100) : 0;
        $printHasAbuse      = $printContractKw > 0 && $printUseKw > $printContractKw;
        $reportDateFa       = to_fa(function_exists('verta') ? verta()->format('Y/m/d') : date('Y/m/d'));
        $periodTitle        = $period->name ?? (($period->month_name ?? '') . ' ' . ($period->year ?? ''));

        $existingList       = $validated['existing_purchases'] ?? [];
        $purchaseTypeMap    = \App\Models\Purchase::TYPE_TITLE;
        $mandatoryWithVat   = ($fin['mandatory_purchase_cost'] ?? 0) + ($fin['mandatory_purchase_vat'] ?? 0);
        $newPurchWithVat    = ($fin['total_new_purchase_cost'] ?? 0) + ($fin['new_purchase_vat'] ?? 0);
        $totalPurchWithVat  = $mandatoryWithVat + $newPurchWithVat;
    @endphp

    <div id="procurement-print-view" class="procurement-print-view">
        {{-- نوار ابزار بالای صفحه در حالت پیش‌نمایش مرورگر --}}
        <div class="preview-toolbar no-print">
            <div>
                <strong style="font-size: 13px;">پیش‌نمایش رسمی گزارش بهینه‌سازی سبد خرید برق (استاندارد چاپ A4)</strong>
                <span style="font-size: 11px; color: #cbd5e1; margin-right: 10px;">مشترک: {{ $customer->name }}</span>
            </div>
            <div style="display: flex; gap: 8px;">
                <button type="button" onclick="window.print()" class="btn-toolbar">
                    <i class="ri-printer-line"></i> چاپ / ذخیره PDF (Ctrl + P)
                </button>
                <button type="button" onclick="toggleA4Preview(false)" class="btn-toolbar secondary">
                    <i class="ri-close-line"></i> بستن پیش‌نمایش
                </button>
            </div>
        </div>

        {{-- ================================================================================= --}}
        {{-- برگه اول: خلاصه مدیریتی، برنامه بهینه سبد خرید، موازنه بازه‌ها و نمودارهای تحلیل --}}
        {{-- ================================================================================= --}}
        <div class="a4-page">
            <div>
                {{-- سربرگ برگه ۱ --}}
                <div class="report-header">
                    <div class="header-brand-wrap">
                        <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="اُرسان" class="header-logo">
                        <div class="header-brand">
                            <span class="company">کاوشگران انرژی اُرسان</span>
                            <span class="sub">سامانه تخصصی پایش، تحلیل و بهینه‌سازی سبد خرید برق صنعتی</span>
                        </div>
                    </div>
                    <div class="header-center">
                        <div class="title">گزارش بهینه‌سازی سبد خرید برق و شبیه‌ساز صورتحساب</div>
                        <span class="period-badge">
                            دوره {{ $periodTitle }} ({{ to_fa($printPeriodDays) }} روزه)
                        </span>
                    </div>
                    <div class="header-meta">
                        <div><strong>تاریخ گزارش:</strong> {{ $reportDateFa }}</div>
                        <div><strong>شناسه قبض:</strong> {{ to_fa($customer->bill_identifier ?? '-') }}</div>
                        <div><strong>ساعات مبنای دوره:</strong> {{ to_fa($printPeriodHours) }} ساعت</div>
                    </div>
                </div>

                {{-- شناسنامه فنی مشترک در شبیه‌سازی --}}
                @include('procurement.partials.advisory-notice', ['forPrint' => true])

                <div class="customer-info-box">
                    <div><strong>نام مشترک:</strong> {{ $customer->name }}</div>
                    <div><strong>مصرف اکتیو کل:</strong> {{ to_fa($totalGrossKwh) }} kWh</div>
                    <div><strong>مصرف راکتیو:</strong> {{ to_fa($printReactiveKvar) }} kVARh</div>
                    <div>
                        <strong>ضریب توان (Cos &Phi;):</strong>
                        <span class="status-badge {{ $printCosPhi >= 0.90 ? 'status-matched' : 'status-mismatch' }}">{{ to_fa($printCosPhi, 2) }}</span>
                    </div>
                    <div><strong>قدرت مجاز قراردادی:</strong> {{ to_fa($printContractKw) }} kW</div>
                    <div>
                        <strong>دیماند مصرفی دوره:</strong> {{ to_fa($printUseKw) }} kW
                        @if($printHasAbuse)
                            <span class="status-badge status-mismatch">مازاد: {{ to_fa($printUseKw - $printContractKw) }} kW</span>
                        @endif
                    </div>
                    <div><strong>توان متوسط (P_avg):</strong> {{ to_fa($printAvgKw, 1) }} kW</div>
                    <div><strong>ضریب بار (LF):</strong> <span class="status-badge status-minor">٪{{ to_fa($printLoadFactor, 1) }}</span></div>
                </div>

                {{-- ۴ کارت شاخص کلیدی (KPIs) --}}
                <div class="kpi-grid">
                    <div class="kpi-card" style="background: #f0fdf4;">
                        <div class="kpi-label">سود خالص حاصل از سبد بهینه</div>
                        <div class="kpi-number" style="color: #15803d;">+{{ to_fa($fin['net_profit'] ?? 0) }}</div>
                        <span class="kpi-unit">ریال (٪{{ to_fa($fin['profit_percent'] ?? 0, 1) }} صرفه‌جویی)</span>
                    </div>
                    <div class="kpi-card brown">
                        <div class="kpi-label">بهای تمام‌شده هر کیلووات‌ساعت</div>
                        <div class="kpi-number" style="color: var(--orsan-brown);">{{ to_fa($optTotalPerKwh) }}</div>
                        <span class="kpi-unit">ریال/kWh (بدون خرید: {{ to_fa($baseTotalPerKwh) }})</span>
                    </div>
                    <div class="kpi-card gold">
                        <div class="kpi-label">مجموع پرداختی سبد بهینه</div>
                        <div class="kpi-number">{{ to_fa($fin['optimal_total_outflow'] ?? 0) }}</div>
                        <span class="kpi-unit">ریال (خرید قراردادها + قبض برق)</span>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-label">صورتحساب شبیه‌سازی‌شده توانیر</div>
                        <div class="kpi-number" style="color: var(--orsan-green);">{{ to_fa($simBill->currentPeriodTotal()) }}</div>
                        <span class="kpi-unit">ریال (بدون خرید: {{ to_fa($baseBill->currentPeriodTotal()) }})</span>
                    </div>
                </div>

                {{-- منطق پیشنهاد موتور بهینه‌سازی --}}
                <div class="tech-status-box amber">
                    <strong style="color: var(--orsan-brown);">منطق پیشنهاد موتور بهینه‌سازی سبد:</strong>
                    <span>{{ $plan['renewable']['reason'] ?? 'تخصیص بهینه بین بار ثابت، بازه‌ای و سهم تجدیدپذیر ماده ۱۶ بر اساس کمترین بهای تمام‌شده نهایی.' }}</span>
                </div>

                {{-- بخش ۱: برنامه بهینه خرید برق به تفکیک کانال‌ها --}}
                <div class="section-title" style="margin-top: 0;">
                    <span>۱. برنامه پیشنهادی سبد خرید بهینه به تفکیک کانال‌ها و بازه‌های زمانی</span>
                    <span style="font-size: 8px; color: #64748b;">{{ to_fa($activePlanChannels) }} کانال فعال در سبد پیشنهادی</span>
                </div>
                <table class="report-table">
                    <thead>
                    <tr>
                        <th class="text-start">کانال خرید</th>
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
                    <tr>
                        <td class="text-start"><strong>تجدیدپذیر (ماده ۱۶)</strong></td>
                        <td><span class="num-cell">{{ ($plan['renewable']['power_kw'] ?? 0) > 0 ? to_fa($plan['renewable']['power_kw'], 1) : '—' }}</span></td>
                        <td><span class="num-cell">{{ to_fa($plan['renewable']['slots']['mid'] ?? 0) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($plan['renewable']['slots']['peak'] ?? 0) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($plan['renewable']['slots']['low'] ?? 0) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($plan['renewable']['slots']['friday'] ?? 0) }}</span></td>
                        <td><span class="num-cell" style="color: #15803d;">{{ to_fa($planRenewableKwh) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($plan['renewable']['rate'] ?? 0) }}</span></td>
                        <td><span class="num-cell" style="color: #15803d;">{{ to_fa($plan['renewable']['cost'] ?? 0) }}</span></td>
                    </tr>
                    <tr>
                        <td class="text-start">
                            <strong>بار ثابت</strong>
                            <span style="font-size: 7.5px; color: #64748b;">({{ !empty($plan['flat']['include_friday']) ? 'شامل جمعه' : 'جمعه صفر' }})</span>
                        </td>
                        <td><span class="num-cell">{{ to_fa($plan['flat']['power_kw'] ?? 0, 1) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($plan['flat']['slots']['mid'] ?? 0) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($plan['flat']['slots']['peak'] ?? 0) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($plan['flat']['slots']['low'] ?? 0) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($plan['flat']['slots']['friday'] ?? 0) }}</span></td>
                        <td><span class="num-cell" style="color: var(--orsan-brown);">{{ to_fa($planFlatKwh) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($plan['flat']['rate'] ?? 0) }}</span></td>
                        <td><span class="num-cell" style="color: var(--orsan-brown);">{{ to_fa($plan['flat']['cost'] ?? 0) }}</span></td>
                    </tr>
                    <tr>
                        <td class="text-start"><strong>بار بازه‌ای</strong></td>
                        <td style="font-size: 7.8px; color: #64748b;">متغیر بازه‌ای</td>
                        <td>
                            <span class="num-cell">{{ to_fa($plan['slot']['slots']['mid'] ?? 0) }}</span>
                            <span style="display:block; font-size:7px; color:#64748b;">نرخ: {{ to_fa($plan['slot']['rates']['mid'] ?? 0) }}</span>
                        </td>
                        <td>
                            <span class="num-cell">{{ to_fa($plan['slot']['slots']['peak'] ?? 0) }}</span>
                            <span style="display:block; font-size:7px; color:#64748b;">نرخ: {{ to_fa($plan['slot']['rates']['peak'] ?? 0) }}</span>
                        </td>
                        <td>
                            <span class="num-cell">{{ to_fa($plan['slot']['slots']['low'] ?? 0) }}</span>
                            <span style="display:block; font-size:7px; color:#64748b;">نرخ: {{ to_fa($plan['slot']['rates']['low'] ?? 0) }}</span>
                        </td>
                        <td>
                            <span class="num-cell">{{ to_fa($plan['slot']['slots']['friday'] ?? 0) }}</span>
                            <span style="display:block; font-size:7px; color:#64748b;">نرخ: {{ to_fa($plan['slot']['rates']['friday'] ?? 0) }}</span>
                        </td>
                        <td><span class="num-cell" style="color: #1d4ed8;">{{ to_fa($planSlotKwh) }}</span></td>
                        <td style="font-size: 7.8px; color: #64748b;">طبق بازه</td>
                        <td><span class="num-cell" style="color: #1d4ed8;">{{ to_fa($plan['slot']['cost'] ?? 0) }}</span></td>
                    </tr>
                    <tr class="grand-total-row">
                        <td colspan="6" class="text-start">جمع کل سبد خرید پیشنهادی جدید (خالص)</td>
                        <td><span class="num-cell">{{ to_fa($planTotalKwh) }} kWh</span></td>
                        <td>—</td>
                        <td><span class="num-cell">{{ to_fa($fin['total_new_purchase_cost'] ?? 0) }} ریال</span></td>
                    </tr>
                    </tbody>
                </table>

                {{-- در صورت وجود خریدهای اجباری قبلی، نمایش خلاصه آن‌ها --}}
                @if(!empty($existingList))
                    <div class="section-title brown-bar">
                        <span>خریدهای اجباری تأمین‌شده قبلی لحاظ‌شده در تراز انرژی</span>
                        <span style="font-size: 8px; color: var(--orsan-brown);">تعداد: {{ to_fa(count($existingList)) }} قرارداد</span>
                    </div>
                    <table class="report-table brown-header">
                        <thead>
                        <tr>
                            <th>ردیف</th>
                            <th class="text-start">نوع خرید قبلی</th>
                            <th>میان‌باری (kWh)</th>
                            <th>اوج‌بار (kWh)</th>
                            <th>کم‌باری (kWh)</th>
                            <th>اوج جمعه (kWh)</th>
                            <th>مجموع انرژی (kWh)</th>
                            <th>نرخ پایه (ریال)</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($existingList as $eIdx => $ep)
                            @php
                                $epTotal = (float)($ep['mid_usage'] ?? 0) + (float)($ep['peak_usage'] ?? 0) + (float)($ep['low_usage'] ?? 0) + (float)($ep['friday_usage'] ?? 0);
                                $epRate  = (float)($ep['rate'] ?? ($ep['mid_rate'] ?? 0));
                            @endphp
                            <tr>
                                <td>{{ to_fa($eIdx + 1) }}</td>
                                <td class="text-start"><strong>{{ $purchaseTypeMap[$ep['type'] ?? 1] ?? 'قرارداد قبلی' }}</strong></td>
                                <td><span class="num-cell">{{ to_fa($ep['mid_usage'] ?? 0) }}</span></td>
                                <td><span class="num-cell">{{ to_fa($ep['peak_usage'] ?? 0) }}</span></td>
                                <td><span class="num-cell">{{ to_fa($ep['low_usage'] ?? 0) }}</span></td>
                                <td><span class="num-cell">{{ to_fa($ep['friday_usage'] ?? 0) }}</span></td>
                                <td><span class="num-cell">{{ to_fa($epTotal) }}</span></td>
                                <td><span class="num-cell">{{ to_fa($epRate) }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif

                {{-- بخش ۲: موازنه مصرف، تأمین شبکه و بازخرید ۷۵٪ عدم مصرف --}}
                <div class="section-title">
                    <span>۲. موازنه مصرف، تأمین از شبکه سراسری و بستانکاری ۷۵٪ عدم مصرف</span>
                    <span style="font-size: 8px; color: #64748b;">مبنای نرخ بازخرید: ۷۵٪ متوسط تابلوی اول بورس</span>
                </div>
                <table class="report-table">
                    <thead>
                    <tr>
                        <th class="text-start">بازه زمانی</th>
                        <th>ساعات بازه</th>
                        <th>مصرف کل (kWh)</th>
                        <th>کل خرید پوشش‌دهنده (kWh)</th>
                        <th>تأمین از شبکه (kWh)</th>
                        <th>مازاد عدم مصرف (kWh)</th>
                        <th>بستانکاری ۷۵٪ (ریال)</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php
                        $sbCollection = collect($result['slot_balance'] ?? []);
                    @endphp
                    @foreach($sbCollection as $sbRow)
                        <tr>
                            <td class="text-start"><strong>{{ $sbRow['label'] }}</strong></td>
                            <td><span class="num-cell">{{ to_fa($sbRow['hours']) }}</span></td>
                            <td><span class="num-cell">{{ to_fa($sbRow['gross_consumption']) }}</span></td>
                            <td><span class="num-cell">{{ to_fa($sbRow['total_purchased']) }}</span></td>
                            <td><span class="num-cell" style="color: #b91c1c;">{{ to_fa($sbRow['unmet_grid_kwh']) }}</span></td>
                            <td><span class="num-cell">{{ to_fa($sbRow['unused_kwh']) }}</span></td>
                            <td><span class="num-cell" style="color: #15803d;">{{ to_fa($sbRow['refund_credit']) }}</span></td>
                        </tr>
                    @endforeach
                    <tr class="grand-total-row">
                        <td class="text-start">جمع کل دوره</td>
                        <td><span class="num-cell">{{ to_fa($sbCollection->sum('hours')) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($sbCollection->sum('gross_consumption')) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($sbCollection->sum('total_purchased')) }}</span></td>
                        <td><span class="num-cell" style="color: #b91c1c;">{{ to_fa($sbCollection->sum('unmet_grid_kwh')) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($sbCollection->sum('unused_kwh')) }}</span></td>
                        <td><span class="num-cell" style="color: #15803d;">{{ to_fa($sbCollection->sum('refund_credit')) }}</span></td>
                    </tr>
                    </tbody>
                </table>

                {{-- بخش ۳: ۲ نمودار تحلیلی سبد خرید و مقایسه هزینه‌ها --}}
                <div class="grid-2" style="margin-top: 6px;">
                    <div class="chart-box">
                        <div class="chart-box-header">سهم اجزای هزینه در سبد بهینه (ریال)</div>
                        <div id="print-pie-basket" style="min-height: 140px;"></div>
                    </div>
                    <div class="chart-box">
                        <div class="chart-box-header">مقایسه کل پرداختی دوره: بدون خرید در برابر سبد بهینه (میلیون ریال)</div>
                        <div id="print-bar-outflow" style="min-height: 140px;"></div>
                    </div>
                </div>
            </div>

            <div class="page-footer">
                <span>سامانه مدیریت و ممیزی انرژی صنعتی اُرسان - گزارش بهینه‌سازی خرید برق: {{ $customer->name }}</span>
                <span>صفحه ۱ از ۲</span>
            </div>
        </div>

        {{-- ================================================================================= --}}
        {{-- برگه دوم: صورتحساب تفصیلی شبیه‌سازی‌شده (مقایسه دو سناریو) و پارامترهای مبنای محاسبه --}}
        {{-- ================================================================================= --}}
        <div class="a4-page">
            <div>
                {{-- سربرگ برگه ۲ --}}
                <div class="report-header">
                    <div class="header-brand-wrap">
                        <img src="{{ asset('assets/images/brand-logos/logosmall.png') }}" alt="اُرسان" class="header-logo">
                        <div class="header-brand">
                            <span class="company">کاوشگران انرژی اُرسان</span>
                            <span class="sub">پیوست مالی: شبیه‌سازی ردیف‌به‌ردیف صورتحساب انرژی و تحلیل بهای تمام‌شده</span>
                        </div>
                    </div>
                    <div class="header-center">
                        <div class="title">مقایسه صورتحساب شبیه‌سازی‌شده (موتور محاسباتی قبض)</div>
                        <span class="period-badge">
                            {{ $customer->name }} | دوره {{ $periodTitle }}
                        </span>
                    </div>
                    <div class="header-meta">
                        <div><strong>تاریخ صدور:</strong> {{ $reportDateFa }}</div>
                        <div><strong>مصرف مبنا:</strong> {{ to_fa($totalGrossKwh) }} kWh</div>
                    </div>
                </div>

                {{-- ۳ کارت مقایسه نرخ تمام‌شده هر کیلووات‌ساعت --}}
                <div class="kpi-grid" style="grid-template-columns: repeat(3, 1fr);">
                    <div class="kpi-card brown">
                        <div class="kpi-label">بهای تمام‌شده هر kWh (بدون خرید جدید)</div>
                        <div class="kpi-number" style="color: #b91c1c;">{{ to_fa($baseTotalPerKwh) }}</div>
                        <span class="kpi-unit">ریال/kWh (فقط قبض: {{ to_fa($baseBillPerKwh) }} ریال)</span>
                    </div>
                    <div class="kpi-card">
                        <div class="kpi-label">بهای تمام‌شده هر kWh (با سبد بهینه)</div>
                        <div class="kpi-number" style="color: var(--orsan-green);">{{ to_fa($optTotalPerKwh) }}</div>
                        <span class="kpi-unit">ریال/kWh (فقط قبض: {{ to_fa($simBillPerKwh) }} ریال)</span>
                    </div>
                    <div class="kpi-card gold" style="background: #f0fdf4;">
                        <div class="kpi-label">کاهش بهای تمام‌شده هر کیلووات‌ساعت</div>
                        <div class="kpi-number" style="color: #15803d;">-{{ to_fa($savedPerKwh) }}</div>
                        <span class="kpi-unit">ریال کاهش در هر kWh (٪{{ to_fa($fin['profit_percent'] ?? 0, 1) }})</span>
                    </div>
                </div>

                {{-- بخش ۴: جدول کامل مقایسه ردیف‌به‌ردیف صورتحساب شبیه‌سازی‌شده --}}
                <div class="section-title" style="margin-top: 0;">
                    <span>۳. جدول مقایسه ردیف‌های صورتحساب برق (خروجی BillEngine) در دو سناریو</span>
                    <span style="font-size: 8px; color: #64748b;">ارقام به ریال</span>
                </div>
                @php
                    $billCompareRows = [
                        ['label' => '۱. بهای انرژی تأمین‌شده از شبکه (نیابت)', 'base' => $baseBill->niabatPrice, 'sim' => $simBill->niabatPrice, 'is_credit' => false],
                        ['label' => '۲. مابه‌التفاوت اجرای مقررات', 'base' => $baseBill->differencePrice, 'sim' => $simBill->differencePrice, 'is_credit' => false],
                        ['label' => '۳. ماده ۱۶ قانون جهش تولید (تجدیدپذیر)', 'base' => $baseBill->renewablePrice, 'sim' => $simBill->renewablePrice, 'is_credit' => false],
                        ['label' => '۴. هزینه سوخت نیروگاهی (تبصره ۱۴)', 'base' => $baseBill->powerPlantFuelPrice, 'sim' => $simBill->powerPlantFuelPrice, 'is_credit' => false],
                        ['label' => '۵. بهای تجاوز از قدرت (دیماند)', 'base' => $baseBill->abuseOfPowerPrice, 'sim' => $simBill->abuseOfPowerPrice, 'is_credit' => false],
                        ['label' => '۶. بهای انرژی راکتیو', 'base' => $baseBill->reactivePrice, 'sim' => $simBill->reactivePrice, 'is_credit' => false],
                        ['label' => '۷. آبونمان', 'base' => $baseBill->abonmanPrice, 'sim' => $simBill->abonmanPrice, 'is_credit' => false],
                        ['label' => '۸. بستانکاری خرید مصرف‌نشده (۷۵٪ تابلوی اول بورس)', 'base' => $baseBill->unUsedPurchaseDeduction, 'sim' => $simBill->unUsedPurchaseDeduction, 'is_credit' => true],
                        ['label' => '۹. عوارض برق (۱۰٪)', 'base' => $baseBill->chargePrice, 'sim' => $simBill->chargePrice, 'is_credit' => false],
                        ['label' => '۱۰. مالیات بر ارزش افزوده (۱۰٪)', 'base' => $baseBill->taxPrice, 'sim' => $simBill->taxPrice, 'is_credit' => false],
                    ];
                @endphp
                <table class="report-table">
                    <thead>
                    <tr>
                        <th class="text-start" style="width: 38%;">ردیف‌های صورتحساب و هزینه‌های تأمین</th>
                        <th style="width: 21%;">حالت ۱: بدون خرید جدید (ریال)</th>
                        <th style="width: 21%;">حالت ۲: با سبد خرید بهینه (ریال)</th>
                        <th style="width: 20%;">تفاوت / کاهش هزینه (ریال)</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($billCompareRows as $bRow)
                        @php
                            $bVal = (float) $bRow['base'];
                            $sVal = (float) $bRow['sim'];
                            $delta = $bRow['is_credit'] ? ($sVal - $bVal) : ($bVal - $sVal);
                        @endphp
                        <tr style="{{ $bRow['is_credit'] ? 'background-color: #f0fdf4;' : '' }}">
                            <td class="text-start">
                                <strong style="{{ $bRow['is_credit'] ? 'color: #15803d;' : '' }}">{{ $bRow['label'] }}</strong>
                            </td>
                            <td>
                                <span class="num-cell">{{ $bRow['is_credit'] && $bVal > 0 ? '-' : '' }}{{ to_fa($bVal) }}</span>
                            </td>
                            <td>
                                <span class="num-cell" style="{{ $bRow['is_credit'] ? 'color: #15803d;' : '' }}">{{ $bRow['is_credit'] && $sVal > 0 ? '-' : '' }}{{ to_fa($sVal) }}</span>
                            </td>
                            <td>
                                <span class="num-cell" style="color: {{ $delta > 0 ? '#15803d' : ($delta < 0 ? '#b91c1c' : '#64748b') }};">
                                    {{ $delta > 0 ? '+' : ($delta < 0 ? '-' : '') }}{{ to_fa(abs($delta)) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach

                    {{-- جمع‌های کلیدی انتهای جدول --}}
                    <tr class="grand-total-row">
                        <td class="text-start">الف) مبلغ قابل پرداخت صورتحساب برق (قبض توانیر)</td>
                        <td><span class="num-cell" style="color: #b91c1c;">{{ to_fa($baseBill->currentPeriodTotal()) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($simBill->currentPeriodTotal()) }}</span></td>
                        <td><span class="num-cell" style="color: #15803d;">+{{ to_fa($baseBill->currentPeriodTotal() - $simBill->currentPeriodTotal()) }}</span></td>
                    </tr>
                    <tr>
                        <td class="text-start" style="color: #475569;">نرخ هر کیلووات‌ساعت فقط در صورتحساب برق (ریال / kWh)</td>
                        <td><span class="num-cell">{{ to_fa($baseBillPerKwh) }} ریال</span></td>
                        <td><span class="num-cell">{{ to_fa($simBillPerKwh) }} ریال</span></td>
                        <td><span class="num-cell" style="color: #15803d;">-{{ to_fa($baseBillPerKwh - $simBillPerKwh) }} ریال</span></td>
                    </tr>
                    <tr>
                        <td class="text-start">ب) جمع هزینه قراردادهای خرید برق (با احتساب مالیات ارزش افزوده)</td>
                        <td><span class="num-cell">{{ to_fa($mandatoryWithVat) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($totalPurchWithVat) }}</span></td>
                        <td><span class="num-cell" style="color: var(--orsan-brown);">{{ to_fa($newPurchWithVat) }} (خرید جدید)</span></td>
                    </tr>
                    <tr class="brown-total-row">
                        <td class="text-start">ج) مجموع کل پرداختی مشترک (قبض برق + ترانزیت + خرید قراردادها)</td>
                        <td><span class="num-cell" style="color: #b91c1c;">{{ to_fa($fin['baseline_total_outflow'] ?? 0) }}</span></td>
                        <td><span class="num-cell">{{ to_fa($fin['optimal_total_outflow'] ?? 0) }}</span></td>
                        <td><span class="num-cell" style="color: #15803d;">+{{ to_fa($fin['net_profit'] ?? 0) }}</span></td>
                    </tr>
                    <tr class="grand-total-row">
                        <td class="text-start">شاخص نهایی: بهای تمام‌شده هر کیلووات‌ساعت (قبض + خرید برق)</td>
                        <td><span class="num-cell" style="color: #b91c1c;">{{ to_fa($baseTotalPerKwh) }} ریال/kWh</span></td>
                        <td><span class="num-cell">{{ to_fa($optTotalPerKwh) }} ریال/kWh</span></td>
                        <td><span class="num-cell" style="color: #15803d;">-{{ to_fa($savedPerKwh) }} ریال/kWh</span></td>
                    </tr>
                    </tbody>
                </table>

                {{-- بخش ۵: جدول پارامترهای مبنای محاسبه + نمودار مقایسه‌ای اقلام قبض --}}
                <div class="grid-cost" style="margin-top: 6px;">
                    <div>
                        <div class="section-title brown-bar" style="margin-top: 0;">
                            <span>۴. نرخ‌های تعرفه و پارامترهای مبنای شبیه‌سازی</span>
                        </div>
                        <table class="report-table brown-header">
                            <thead>
                            <tr>
                                <th class="text-start">پارامتر / نرخ مبنا</th>
                                <th>مقدار ثبت‌شده</th>
                                <th>واحد</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <td class="text-start">نرخ پیشنهادی بار ثابت</td>
                                <td><span class="num-cell">{{ to_fa($validated['offer_rates']['flat'] ?? ($plan['flat']['rate'] ?? 0)) }}</span></td>
                                <td>ریال/kWh</td>
                            </tr>
                            <tr>
                                <td class="text-start">نرخ پیشنهادی تجدیدپذیر</td>
                                <td><span class="num-cell">{{ to_fa($validated['offer_rates']['renewable'] ?? ($plan['renewable']['rate'] ?? 0)) }}</span></td>
                                <td>ریال/kWh</td>
                            </tr>
                            <tr>
                                <td class="text-start">نرخ بازه‌ای (میان‌بار / اوج / کم‌بار)</td>
                                <td>
                                    <span class="num-cell">
                                        {{ to_fa($plan['slot']['rates']['mid'] ?? 0) }} / {{ to_fa($plan['slot']['rates']['peak'] ?? 0) }} / {{ to_fa($plan['slot']['rates']['low'] ?? 0) }}
                                    </span>
                                </td>
                                <td>ریال/kWh</td>
                            </tr>
                            <tr>
                                <td class="text-start">سهم و جریمه ماده ۱۶</td>
                                <td>
                                    <span class="num-cell">٪{{ to_fa($result['applied_rates']['made16_percent'] ?? 4) }}</span> |
                                    <span class="num-cell">{{ to_fa($result['applied_rates']['made16_rate'] ?? 0) }}</span>
                                </td>
                                <td>ریال/kWh</td>
                            </tr>
                            <tr>
                                <td class="text-start">نرخ سوخت نیروگاهی (تبصره ۱۴)</td>
                                <td><span class="num-cell">{{ to_fa($result['applied_rates']['tabsare14'] ?? 0) }}</span></td>
                                <td>ریال/kWh</td>
                            </tr>
                            <tr>
                                <td class="text-start">ساعات شبانه‌روز (میان‌بار / اوج / کم‌بار)</td>
                                <td>
                                    <span class="num-cell">
                                        {{ to_fa($validated['daily_hours']['mid'] ?? 12, 1) }} / {{ to_fa($validated['daily_hours']['peak'] ?? 6, 1) }} / {{ to_fa($validated['daily_hours']['low'] ?? 6, 1) }}
                                    </span>
                                </td>
                                <td>ساعت</td>
                            </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="chart-box">
                        <div class="chart-box-header">مقایسه اقلام کلیدی صورتحساب در دو حالت (میلیون ریال)</div>
                        <div id="print-bar-bill-items" style="min-height: 155px;"></div>
                    </div>
                </div>

                {{-- باکس جمع‌بندی و امضای تایید --}}
                <div class="tech-status-box" style="margin-top: 6px; display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <strong style="color: var(--orsan-green);">نتیجه نهایی بهینه‌سازی:</strong>
                        اجرای سبد پیشنهادی فوق موجب کاهش <strong>{{ to_fa($fin['net_profit'] ?? 0) }} ریال</strong> (معادل <strong>٪{{ to_fa($fin['profit_percent'] ?? 0, 1) }}</strong>) در کل هزینه تأمین انرژی دوره می‌گردد.
                    </div>
                    <div style="text-align: left; white-space: nowrap; color: #475569;">
                        تأیید واحد مهندسی و بازرگانی برق: ............................
                    </div>
                </div>
            </div>

            <div class="page-footer">
                <span>سامانه مدیریت و ممیزی انرژی صنعتی اُرسان - گزارش بهینه‌سازی خرید برق: {{ $customer->name }}</span>
                <span>صفحه ۲ از ۲</span>
            </div>
        </div>
    </div>

    <script>
        function toggleA4Preview(open) {
            const el = document.getElementById('procurement-print-view');
            if (!el) return;
            el.classList.toggle('is-preview-open', !!open);
            document.body.style.overflow = open ? 'hidden' : '';
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                toggleA4Preview(false);
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            if (typeof ApexCharts === 'undefined') return;

            // ۱. نمودار دایره‌ای ترکیب هزینه‌های سبد بهینه (صفحه ۱)
            const pieBasketEl = document.querySelector('#print-pie-basket');
            if (pieBasketEl) {
                const rawBasketItems = [
                    { label: 'قبض شبیه‌سازی‌شده', val: {{ round((float) ($fin['simulated_bill_payable'] ?? $simBill->currentPeriodTotal())) }} },
                    { label: 'خرید بار ثابت', val: {{ round((float) ($plan['flat']['cost'] ?? 0)) }} },
                    { label: 'خرید بار بازه‌ای', val: {{ round((float) ($plan['slot']['cost'] ?? 0)) }} },
                    { label: 'خرید تجدیدپذیر', val: {{ round((float) ($plan['renewable']['cost'] ?? 0)) }} },
                    { label: 'خرید اجباری قبلی', val: {{ round((float) ($fin['mandatory_purchase_cost'] ?? 0)) }} }
                ].filter(i => i.val > 0);

                new ApexCharts(pieBasketEl, {
                    series: rawBasketItems.map(i => i.val),
                    labels: rawBasketItems.map(i => i.label),
                    chart: {
                        type: 'donut',
                        height: 145,
                        fontFamily: 'Vazirmatn, Tahoma, sans-serif',
                        animations: { enabled: false }
                    },
                    colors: ['#8b5a2b', '#1a4d2e', '#3975bd', '#2a9d8f', '#64748b'],
                    stroke: { show: true, colors: ['#ffffff'], width: 1.5 },
                    dataLabels: {
                        enabled: true,
                        style: { fontSize: '8px', fontFamily: 'Vazirmatn' },
                        formatter: val => Math.round(val).toLocaleString('fa-IR') + '٪'
                    },
                    legend: { position: 'left', fontSize: '8px', offsetY: 4 },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '60%',
                                labels: {
                                    show: true,
                                    total: {
                                        show: true,
                                        label: 'جمع سبد',
                                        fontSize: '8px',
                                        fontWeight: 800,
                                        color: '#1a4d2e',
                                        formatter: w => {
                                            const s = w.globals.seriesTotals.reduce((a, b) => a + b, 0);
                                            return Math.round(s / 1000000).toLocaleString('fa-IR') + ' م‌ر';
                                        }
                                    }
                                }
                            }
                        }
                    }
                }).render();
            }

            // ۲. نمودار میله‌ای مقایسه کل پرداختی دوره (صفحه ۱)
            const barOutflowEl = document.querySelector('#print-bar-outflow');
            if (barOutflowEl) {
                new ApexCharts(barOutflowEl, {
                    series: [{
                        name: 'میلیون ریال',
                        data: [
                            Math.round({{ (float) ($fin['baseline_total_outflow'] ?? 0) }} / 1000000),
                            Math.round({{ (float) ($fin['optimal_total_outflow'] ?? 0) }} / 1000000),
                            Math.round({{ (float) ($fin['net_profit'] ?? 0) }} / 1000000)
                        ]
                    }],
                    chart: {
                        type: 'bar',
                        height: 145,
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
                    colors: ['#b91c1c', '#1a4d2e', '#c58a44'],
                    xaxis: {
                        categories: ['بدون خرید جدید', 'با سبد بهینه', 'سود خالص دوره'],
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
                        formatter: v => Number(v).toLocaleString('fa-IR') + ' م‌ر'
                    },
                    legend: { show: false }
                }).render();
            }

            // ۳. نمودار مقایسه اقلام کلیدی صورتحساب در دو سناریو (صفحه ۲)
            const barBillEl = document.querySelector('#print-bar-bill-items');
            if (barBillEl) {
                new ApexCharts(barBillEl, {
                    series: [
                        {
                            name: 'بدون خرید جدید',
                            data: [
                                Math.round({{ (float) $baseBill->niabatPrice }} / 1000000),
                                Math.round({{ (float) $baseBill->differencePrice }} / 1000000),
                                Math.round({{ (float) $baseBill->renewablePrice }} / 1000000),
                                Math.round({{ (float) $baseBill->powerPlantFuelPrice }} / 1000000),
                                Math.round({{ (float) $baseBill->currentPeriodTotal() }} / 1000000)
                            ]
                        },
                        {
                            name: 'با سبد بهینه',
                            data: [
                                Math.round({{ (float) $simBill->niabatPrice }} / 1000000),
                                Math.round({{ (float) $simBill->differencePrice }} / 1000000),
                                Math.round({{ (float) $simBill->renewablePrice }} / 1000000),
                                Math.round({{ (float) $simBill->powerPlantFuelPrice }} / 1000000),
                                Math.round({{ (float) $simBill->currentPeriodTotal() }} / 1000000)
                            ]
                        }
                    ],
                    chart: {
                        type: 'bar',
                        height: 155,
                        fontFamily: 'Vazirmatn, Tahoma, sans-serif',
                        toolbar: { show: false },
                        animations: { enabled: false }
                    },
                    plotOptions: {
                        bar: {
                            horizontal: false,
                            columnWidth: '58%',
                            borderRadius: 3
                        }
                    },
                    colors: ['#8b5a2b', '#1a4d2e'],
                    xaxis: {
                        categories: ['نیابت', 'مابه‌التفاوت', 'ماده ۱۶', 'سوخت', 'جمع قبض'],
                        labels: { style: { fontSize: '8px', fontWeight: 700, fontFamily: 'Vazirmatn' } }
                    },
                    yaxis: {
                        labels: {
                            style: { fontSize: '7.5px', fontFamily: 'Vazirmatn' },
                            formatter: v => Number(v).toLocaleString('fa-IR')
                        }
                    },
                    dataLabels: { enabled: false },
                    legend: { position: 'top', fontSize: '8px' }
                }).render();
            }
        });
    </script>
@endif
