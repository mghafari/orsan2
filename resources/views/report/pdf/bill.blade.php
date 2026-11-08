<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>صورتحساب و ممیزی مصرف برق - {{ $customer->name }}</title>
    <style>
        @page {
            margin: 12mm 14mm 14mm 14mm;
            size: A4 portrait;
        }
        body {
            font-family: 'vazir', 'IRANSans', 'Tahoma', sans-serif;
            direction: rtl;
            text-align: right;
            font-size: 10.5px;
            color: #1e293b;
            line-height: 1.5;
            background: #ffffff;
        }
        .header-table {
            width: 100%;
            border-bottom: 2.5px solid #143d2b;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .brand-title {
            font-size: 15px;
            font-weight: bold;
            color: #143d2b;
        }
        .meta-card {
            width: 100%;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            margin-bottom: 12px;
            border-collapse: collapse;
        }
        .meta-card td {
            padding: 5px 8px;
            font-size: 10.5px;
        }
        .section-header {
            font-size: 11.5px;
            font-weight: bold;
            color: #143d2b;
            background-color: #f1f5f9;
            padding: 4px 8px;
            border-right: 3px solid #143d2b;
            margin: 12px 0 6px 0;
        }
        table.grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.grid th, table.grid td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            text-align: center;
            font-size: 10px;
        }
        table.grid th {
            background-color: #f8fafc;
            color: #334155;
            font-weight: bold;
        }
        .text-start { text-align: right !important; }
        .text-end   { text-align: left !important; }
        .num        { font-family: 'vazir', 'tahoma'; direction: ltr; display: inline-block; }
        .grand-row  { background-color: #ecfdf5; font-weight: bold; }
        .badge-pill {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
        }
        .badge-success { background: #dcfce7; color: #15803d; }
        .badge-danger  { background: #fee2e2; color: #b91c1c; }
        .page-break    { page-break-after: always; }
    </style>
</head>
<body>

@php
    $toFa = function ($number, $decimals = 0) {
        if (!is_numeric($number)) return $number;
        $formatted = number_format((float)$number, $decimals, '.', ',');
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, $formatted);
    };
@endphp

{{-- هدر گزارش --}}
<table class="header-table">
    <tr>
        <td style="width: 25%;">
            <strong style="color: #143d2b;">سامانه انرژی اُرسان</strong><br>
            <span style="font-size: 9px; color: #64748b;">مدیریت و ممیزی انرژی صنعتی</span>
        </td>
        <td style="width: 50%; text-align: center;">
            <div class="brand-title">گزارش جامع ممیزی و تفکیک صورتحساب برق</div>
            <div style="font-size: 10.5px; color: #475569; margin-top: 2px;">
                دوره مصرف: {{ $period->name ?? ($period->year . '/' . str_pad($period->month, 2, '0', STR_PAD_LEFT)) }}
            </div>
        </td>
        <td style="width: 25%; text-align: left;">
            <span style="font-size: 9px; color: #64748b;">تاریخ صدور: {{ verta()->format('Y/m/d') }}</span>
        </td>
    </tr>
</table>

{{-- اطلاعات شناسنامه دوره و مشترک --}}
<table class="meta-card">
    <tr>
        <td style="width: 33%;"><strong>مشترک:</strong> {{ $customer->name }}</td>
        <td style="width: 33%;"><strong>شناسه قبض:</strong> {{ $customer->bill_identifier ?? '-' }}</td>
        <td style="width: 34%;"><strong>تعداد روز دوره:</strong> {{ $toFa($period->days_count ?? 30) }} روز</td>
    </tr>
    <tr>
        <td><strong>قدرت قراردادی:</strong> {{ $toFa($consumption->contract_power) }} kW</td>
        <td><strong>دیماند مصرفی:</strong> {{ $toFa($consumption->use_power) }} kW</td>
        <td>
            <strong>وضعیت تطبیق ممیزی:</strong>
            @if($audit->isAudited && (!$audit->hasOfficialTransitBill || $audit->isTransitAudited))
                <span class="badge-pill badge-success">کاملاً منطبق</span>
            @else
                <span class="badge-pill badge-danger">دارای مغایرت</span>
            @endif
        </td>
    </tr>
</table>

{{-- جدول خلاصه مصارف کنتور --}}
<div class="section-header">۱. مصارف کنتور و کارکرد اکتیو دوره</div>
<table class="grid">
    <thead>
    <tr>
        <th>بازه مصرف</th>
        <th>میان‌باری</th>
        <th>اوج‌بار</th>
        <th>کم‌باری</th>
        <th>جمعه و تعطیل</th>
        <th>مجموع اکتیو (kWh)</th>
        <th>توان راکتیو (kVARh)</th>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td><strong>مقدار (kWh)</strong></td>
        <td>{{ $toFa($consumption->all_mid_use) }}</td>
        <td>{{ $toFa($consumption->all_pik_use) }}</td>
        <td>{{ $toFa($consumption->all_low_use) }}</td>
        <td>{{ $toFa($consumption->all_friday_use) }}</td>
        <td style="font-weight: bold; background: #f8fafc;">{{ $toFa($bill->consum->total()) }}</td>
        <td>{{ $toFa($consumption->reactive_use) }}</td>
    </tr>
    </tbody>
</table>

{{-- جدول ممیزی صورتحساب رسمی توانیر --}}
<div class="section-header">۲. ممیزی مقایسه‌ای اقلام صورتحساب انرژی (توانیر)</div>
<table class="grid">
    <thead>
    <tr>
        <th class="text-start" style="width: 34%;">سرفصل مالی صورتحساب</th>
        <th style="width: 22%;">قبض رسمی (ریال)</th>
        <th style="width: 22%;">محاسبه سیستم (ریال)</th>
        <th style="width: 12%;">اختلاف (ریال)</th>
        <th style="width: 10%;">وضعیت</th>
    </tr>
    </thead>
    <tbody>
    @foreach($audit->items as $row)
        @php
            $isGrand = !empty($row['is_grand']);
            $diff = (float) $row['diff'];
        @endphp
        <tr class="{{ $isGrand ? 'grand-row' : '' }}">
            <td class="text-start"><strong>{{ $row['label'] }}</strong></td>
            <td>{{ $toFa($row['official']) }}</td>
            <td>{{ $toFa($row['calc']) }}</td>
            <td class="num">
                @if($diff == 0)
                    ۰
                @else
                    {{ $diff > 0 ? '+' : '-' }}{{ $toFa(abs($diff)) }}
                @endif
            </td>
            <td>
                @if($row['status'] === 'matched')
                    <span class="badge-pill badge-success">منطبق</span>
                @elseif($row['status'] === 'minor')
                    <span class="badge-pill" style="background:#e0f2fe; color:#0369a1;">جزئی</span>
                @else
                    <span class="badge-pill badge-danger">مغایرت</span>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>

{{-- جدول ممیزی فاکتور ترانزیت --}}
@if($audit->hasOfficialTransitBill || !empty($bill->transit))
    <div class="section-header">۳. ممیزی اقلام فاکتور ترانزیت برق</div>
    <table class="grid">
        <thead>
        <tr>
            <th class="text-start" style="width: 34%;">سرفصل فاکتور ترانزیت</th>
            <th style="width: 22%;">فاکتور رسمی (ریال)</th>
            <th style="width: 22%;">محاسبه سیستم (ریال)</th>
            <th style="width: 12%;">اختلاف (ریال)</th>
            <th style="width: 10%;">وضعیت</th>
        </tr>
        </thead>
        <tbody>
        @foreach($audit->transitItems as $row)
            @php
                $isGrand = !empty($row['is_grand']);
                $diff = (float) $row['diff'];
            @endphp
            <tr class="{{ $isGrand ? 'grand-row' : '' }}">
                <td class="text-start"><strong>{{ $row['label'] }}</strong></td>
                <td>{{ $toFa($row['official']) }}</td>
                <td>{{ $toFa($row['calc']) }}</td>
                <td class="num">
                    @if($diff == 0)
                        ۰
                    @else
                        {{ $diff > 0 ? '+' : '-' }}{{ $toFa(abs($diff)) }}
                    @endif
                </td>
                <td>
                    @if($row['status'] === 'matched')
                        <span class="badge-pill badge-success">منطبق</span>
                    @else
                        <span class="badge-pill badge-danger">مغایرت</span>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

</body>
</html>
