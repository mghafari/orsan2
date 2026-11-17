<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        body {
            font-family: 'Vazirmatn', Tahoma, sans-serif;
            font-size: 8px;
            color: #64748b;
            direction: rtl;
            width: 100%;
            padding: 0 10mm;
            margin: 0;
            box-sizing: border-box;
        }
        .footer-wrap {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #cbd5e1;
            padding-top: 4px;
        }
    </style>
</head>
<body>
<div class="page-footer">
    <div style="display: flex; align-items: center; gap: 6px;">
        <img src="{{ asset('assets/images/brand-logos/logosmall.png') }}" alt="logo" style="width: 60px; object-fit: contain; opacity: 0.8;">
        <span>سامانه مدیریت و ممیزی انرژی صنعتی اُرسان - گزارش تحلیلی مشترک: {{ $customer->name }}</span>
    </div>
</div>
</body>
</html>
