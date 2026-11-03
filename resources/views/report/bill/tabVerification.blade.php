@php
    $toFa = function ($number, $decimals = 0) {
        if (!is_numeric($number)) return $number;
        $formatted = number_format((float)$number, $decimals, '.', ',');
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, $formatted);
    };
@endphp

<div class="verification-tab-wrapper" dir="rtl">

    {{-- بنر وضعیت کلی --}}
    <div class="row g-3 mb-4">
        <div class="col-12">
            @if(!$audit->hasOfficialBill)
                <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center p-3 mb-0 rounded-3">
                    <i class="ri-alert-line fs-24 me-2"></i>
                    <div>
                        <strong class="fs-15 d-block">سند رسمی صورتحساب برای این دوره پیوست نشده است.</strong>
                        <span class="fs-13 text-muted">برای صحت‌سنجی، لازم است قبض از طریق فرانت‌اند اسکن شده یا مقادیر رسمی آن ثبت گردند.</span>
                    </div>
                </div>
            @elseif($audit->isAudited)
                <div class="alert bg-success-subtle text-success border-0 shadow-sm d-flex justify-content-between align-items-center p-3 mb-0 rounded-3">
                    <div class="d-flex align-items-center">
                        <i class="ri-checkbox-circle-fill fs-28 me-2"></i>
                        <div>
                            <strong class="fs-16 d-block">محاسبات سیستم با صورتحساب رسمی توانیر کاملاً منطبق است.</strong>
                            <span class="fs-13">تمامی مؤلفه‌های تعرفه‌ای، عوارض، سوخت، مالیات و مابه‌التفاوت با ضریب خطای صفر ارزیابی شدند.</span>
                        </div>
                    </div>
                    <span class="badge bg-success fs-14 px-3 py-2 fw-bold">تطبیق ۱۰۰٪ (تأیید حسابرسی)</span>
                </div>
            @else
                <div class="alert bg-danger-subtle text-danger border-0 shadow-sm d-flex justify-content-between align-items-center p-3 mb-0 rounded-3">
                    <div class="d-flex align-items-center">
                        <i class="ri-error-warning-fill fs-28 me-2"></i>
                        <div>
                            <strong class="fs-16 d-block">مغایرت محاسباتی بین قبض رسمی و موتور سیستم شناسایی شد!</strong>
                            <span class="fs-13">مجموع اختلاف در رقم قابل پرداخت: {{ $toFa($audit->totalDiscrepancy) }} ریال است.</span>
                        </div>
                    </div>
                    <span class="badge bg-danger fs-14 px-3 py-2 fw-bold">نیاز به بازبینی</span>
                </div>
            @endif
        </div>
    </div>

    {{-- جدول مقایسه جزء به جزء --}}
    <div class="card custom-card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="card-title mb-0 fw-bold fs-16 text-custom-brown">
                <i class="ri-shield-check-line align-middle me-1 text-primary"></i> ممیزی و تطبیق اقلام صورتحساب
            </h6>
            <span class="badge bg-light text-muted border fs-12">
                سند مرجع: {{ $audit->billNumber ?? 'قبض برق منطقه‌ای / توزیع' }}
            </span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle text-center mb-0">
                    <thead class="table-custom-header fs-14 fw-bold">
                    <tr>
                        <th class="py-3 text-start ps-4">سرفصل صورتحساب</th>
                        <th class="py-3">رقم درج‌شده در قبض رسمی (ریال)</th>
                        <th class="py-3">رقم محاسبه‌شده توسط سیستم (ریال)</th>
                        <th class="py-3">میزان مغایرت (ریال)</th>
                        <th class="py-3">وضعیت انطباق</th>
                    </tr>
                    </thead>

                    <tbody class="table-custom-body fs-15">
                    @foreach($audit->items as $row)
                        @php
                            $rowClass = '';
                            if ($row['is_grand']) {
                                $rowClass = 'table-light border-top border-2 fw-bolder';
                            } elseif ($row['is_total']) {
                                $rowClass = 'bg-light-subtle border-top fw-bold';
                            }
                        @endphp

                        <tr class="{{ $rowClass }}">
                            <td class="text-start ps-4 py-3 {{ $row['is_grand'] ? 'fs-16 text-dark' : 'text-dark' }}">
                                @if(!$row['is_grand'] && !$row['is_total'])
                                    <i class="ri-checkbox-blank-circle-fill fs-9 me-2 {{ $row['is_matched'] ? 'text-success' : 'text-danger' }}"></i>
                                @endif
                                {{ $row['label'] }}
                            </td>

                            <td class="py-3 fs-16 text-muted">
                                {{ $toFa($row['official']) }}
                            </td>

                            <td class="py-3 fs-16 fw-bold text-dark">
                                {{ $toFa($row['calc']) }}
                            </td>

                            <td class="py-3 fs-16 fw-bolder {{ $row['is_matched'] ? 'text-success' : ($row['diff'] > 0 ? 'text-danger' : 'text-warning') }}">
                                @if($row['is_matched'])
                                    ۰
                                @else
                                    {{ $row['diff'] > 0 ? '+' : '' }}{{ $toFa($row['diff']) }}
                                @endif
                            </td>

                            <td class="py-3">
                                @if($row['is_matched'])
                                    <span class="badge bg-success-subtle text-success fs-13 px-2 py-1">
                                            <i class="ri-check-line align-middle me-1"></i> منطبق
                                        </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger fs-13 px-2 py-1">
                                            <i class="ri-close-line align-middle me-1"></i> مغایرت
                                        </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
