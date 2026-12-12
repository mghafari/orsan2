@php


    // تشخیص ساختار قبض از رکورد مصرف یا نتیجه ممیزی
    $isUnifiedStructure = ($bill->consum?->billing_structure_type ?? $bill->customer?->billing_structure_type ?? 1) == 2
        || str_contains($audit->transitBillNumber ?? '', 'ادغام');
@endphp

<style>
    /* استایل اختصاصی جهت درشت‌نمایی ارقام ممیزی و راحتی پایش اپراتور */
    .audit-num-regular {
        font-size: 1rem !important; /* حدود ۲۲ پیکسل */
        letter-spacing: -0.5px;

    }
    .audit-num-grand {
        font-size: 1.4rem !important; /* حدود ۲۶ پیکسل */
        letter-spacing: -0.5px;
    }
    .audit-diff-pct {
        font-size: 0.6rem !important;
        font-weight: 500;
    }
    .table-custom-header th {
        font-size: 1rem !important;
        color: #495057;
    }
</style>

<div class="verification-tab-wrapper" dir="rtl">

    {{-- بنر وضعیت کلی اعتبارسنجی --}}
    <div class="row g-3 mb-4">
        <div class="col-12">
            @if(!$audit->hasOfficialBill && (!$isUnifiedStructure && !$audit->hasOfficialTransitBill))
                <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center p-3 mb-0 rounded-3">
                    <i class="ri-alert-line fs-28 me-2 text-warning"></i>
                    <div>
                        <strong class="fs-16 d-block">اسناد رسمی صورتحساب برای این دوره پیوست نشده است.</strong>
                        <span class="fs-13 text-muted">جهت ممیزی خودکار، تصویر یا فایل PDF قبض را از بخش ویرایش یا بارگذاری سند ثبت فرمایید.</span>
                    </div>
                </div>
            @elseif($audit->isAudited && ($isUnifiedStructure || !$audit->hasOfficialTransitBill || $audit->isTransitAudited))
                <div class="alert bg-success-subtle text-success border-0 shadow-sm d-flex justify-content-between align-items-center p-3 mb-0 rounded-3">
                    <div class="d-flex align-items-center">
                        <i class="ri-checkbox-circle-fill fs-32 me-2"></i>
                        <div>
                            <strong class="fs-16 d-block">
                                {{ $isUnifiedStructure ? 'تمامی محاسبات سیستم با صورتحساب واحد تجمیعی کاملاً منطبق است.' : 'تمامی محاسبات سیستم با صورتحساب‌های رسمی کاملاً منطبق است.' }}
                            </strong>
                            <span class="fs-13">
                                {{ $isUnifiedStructure ? 'مؤلفه‌های انرژی، ترانزیت، مالیات و عوارض در محدوده تلورانس قانونی (اختلاف کمتر از ۰.۰۱٪) تایید شدند.' : 'مؤلفه‌های انرژی و ترانزیت در محدوده تلورانس قانونی تایید شدند.' }}
                            </span>
                        </div>
                    </div>
                    <span class="badge bg-success fs-14 px-3 py-2 fw-bold shadow-sm">تأیید ممیزی جامع</span>
                </div>
            @else
                <div class="alert bg-danger-subtle text-danger border-0 shadow-sm d-flex justify-content-between align-items-center p-3 mb-0 rounded-3">
                    <div class="d-flex align-items-center">
                        <i class="ri-error-warning-fill fs-32 me-2"></i>
                        <div>
                            <strong class="fs-16 d-block">مغایرت در محاسبات اسناد رسمی شناسایی شد!</strong>
                            <span class="fs-13">اقلام با رنگ متمایز را به دقت بررسی فرمایید تا دلایل اختلاف ارقام مشخص گردد.</span>
                        </div>
                    </div>
                    <span class="badge bg-danger fs-14 px-3 py-2 fw-bold shadow-sm">نیاز به بازبینی</span>
                </div>
            @endif
        </div>
    </div>

    {{-- ۱. جدول ممیزی صورتحساب رسمی (انرژی یا قبض واحد) --}}
    <div class="card custom-card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="card-title mb-0 fw-bold fs-16 text-custom-brown">
                <i class="ri-shield-check-line align-middle me-1 text-success fs-18"></i>
                {{ $isUnifiedStructure ? '۱. ممیزی اقلام صورتحساب واحد تجمیعی (انرژی و ترانزیت ادغام‌شده)' : '۱. ممیزی اقلام صورتحساب رسمی انرژی (توانیر / برق منطقه‌ای)' }}
            </h6>
            <div class="d-flex gap-2 align-items-center">
                @if($isUnifiedStructure)
                    <span class="badge bg-info-subtle text-info border border-info-subtle fs-12">
                        ساختار: قبض واحد تجمیعی
                    </span>
                @endif
                <span class="badge bg-light text-muted border fs-13">
                    شماره سریال قبض: <strong class="text-dark ">{{ $audit->billNumber ?? 'ثبت‌نشده' }}</strong>
                </span>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle text-center mb-0">
                    <thead class="table-custom-header bg-light">
                    <tr>
                        <th class="py-3 text-start ps-4" style="width: 28%;">سرفصل صورتحساب</th>
                        <th class="py-3" style="width: 20%;">رقم مندرج در قبض رسمی (ریال)</th>
                        <th class="py-3" style="width: 20%;">رقم محاسبه‌شده سیستم (ریال)</th>
                        <th class="py-3" style="width: 18%;">میزان اختلاف رقمی (ریال)</th>
                        <th class="py-3" style="width: 14%;">وضعیت انطباق</th>
                    </tr>
                    </thead>
                    <tbody class="table-custom-body">
                    @forelse($audit->items as $row)
                        @if($row['status'] === 'manual')
                            @include('report.bill.manual-extra-audit-row')
                            @continue
                        @endif
                        @php
                            $diff = (float) $row['diff'];
                            $absDiff = abs($diff);
                            $status = $row['status'];
                            $isGrand = !empty($row['is_grand']);

                            $rowClass = $isGrand ? 'table-success bg-opacity-25 border-top border-2 border-success' : '';
                            $numClass = $isGrand ? 'audit-num-grand fw-bolder' : 'audit-num-regular fw-bold';
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td class="text-start ps-4 py-3 {{ $isGrand ? 'fs-16 text-dark fw-bolder' : 'fs-14 text-dark fw-semibold' }}">
                                @if(!$isGrand)
                                    <i class="ri-checkbox-blank-circle-fill fs-9 me-2 {{ $status === 'matched' ? 'text-success' : ($status === 'minor' ? 'text-info' : 'text-danger') }}"></i>
                                @else
                                    <i class="ri-arrow-left-s-fill text-success fs-16 me-1"></i>
                                @endif
                                {{ $row['label'] }}
                            </td>
                            <td class="py-3 {{ $numClass }} text-secondary " dir="ltr">
                                {{ $toFa($row['official']) }}
                            </td>
                            <td class="py-3 {{ $numClass }} text-dark " dir="ltr">
                                {{ $toFa($row['calc']) }}
                            </td>
                            <td class="py-3 {{ $numClass }} " dir="ltr">
                                @if($absDiff == 0)
                                    <span class="text-muted fw-normal">۰</span>
                                @else
                                    <span class="{{ $status === 'mismatch' ? ($diff > 0 ? 'text-danger' : 'text-warning') : 'text-dark' }} fw-bolder">
                                        {{ $diff > 0 ? '+' : '-' }}{{ $toFa($absDiff) }}
                                    </span>
                                    @if(!empty($row['percent_diff']) && $row['percent_diff'] > 0)
                                        <span class="audit-diff-pct text-muted fw-normal d-block ">({{ $toFa($row['percent_diff'], 2) }}٪)</span>
                                    @endif
                                @endif
                            </td>
                            <td class="py-3">
                                @if($status === 'matched')
                                    <span class="badge bg-success-subtle text-success fs-13 px-3 py-2 rounded-pill"><i class="ri-check-line align-middle me-1"></i> منطبق</span>
                                @elseif($status === 'minor')
                                    <span class="badge bg-info-subtle text-info fs-13 px-3 py-2 rounded-pill"><i class="ri-information-line align-middle me-1"></i> اختلاف جزئی</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger fs-13 px-3 py-2 rounded-pill"><i class="ri-close-line align-middle me-1"></i> مغایرت</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-4 text-muted fs-15">سند رسمی برای مقایسه یافت نشد.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ۲. جدول ممیزی فاکتور ترانزیت (فقط در ساختار دو قبض مجزا) --}}
    @if($isUnifiedStructure)
        {{-- در ساختار قبض واحد، ترانزیت در جدول شماره ۱ ادغام شده است --}}
        <div class="card border border-light-subtle shadow-sm mb-4 bg-light-subtle rounded-3">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <div class="p-2 bg-white rounded-circle shadow-xs text-primary">
                        <i class="ri-information-line fs-20"></i>
                    </div>
                    <div>
                        <strong class="fs-14 text-dark d-block">ممیزی ترانزیت شبکه در صورتحساب واحد تجمیع گردیده است.</strong>
                        <span class="fs-12 text-muted">به دلیل ساختار تک‌قبضه مشترک، هزینه‌ها و ممیزی خدمات ترانزیت در جدول شماره ۱ فوق درج گردیده و نیازی به بررسی فاکتور مجزا نیست.</span>
                    </div>
                </div>
                <span class="badge bg-white text-secondary border px-3 py-2 fs-12">فاقد قبض مجزا</span>
            </div>
        </div>
    @else
        <div class="card custom-card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 fw-bold fs-16 text-custom-brown">
                    <i class="ri-route-line align-middle me-1 text-info fs-18"></i> ۲. ممیزی اقلام فاکتور ترانزیت شبکه
                </h6>
                <span class="badge bg-light text-muted border fs-13">
                    شماره فاکتور ترانزیت: <strong class="text-dark ">{{ $audit->transitBillNumber ?? 'ثبت‌نشده' }}</strong>
                </span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle text-center mb-0">
                        <thead class="table-custom-header bg-light">
                        <tr>
                            <th class="py-3 text-start ps-4" style="width: 28%;">سرفصل فاکتور ترانزیت</th>
                            <th class="py-3" style="width: 20%;">رقم مندرج در فاکتور رسمی (ریال)</th>
                            <th class="py-3" style="width: 20%;">رقم محاسبه‌شده سیستم (ریال)</th>
                            <th class="py-3" style="width: 18%;">میزان اختلاف رقمی (ریال)</th>
                            <th class="py-3" style="width: 14%;">وضعیت انطباق</th>
                        </tr>
                        </thead>
                        <tbody class="table-custom-body">
                        @forelse($audit->transitItems as $row)
                            @if($row['status'] === 'manual')
                                @include('report.bill.manual-extra-audit-row')
                                @continue
                            @endif
                            @php
                                $diff = (float) $row['diff'];
                                $absDiff = abs($diff);
                                $status = $row['status'];
                                $isGrand = !empty($row['is_grand']);

                                $rowClass = $isGrand ? 'table-info bg-opacity-25 border-top border-2 border-info' : '';
                                $numClass = $isGrand ? 'audit-num-grand fw-bolder' : 'audit-num-regular fw-bold';
                                $unitLabel = ($row['unit'] ?? 'ریال') !== 'ریال' ? ' ' . $row['unit'] : '';
                            @endphp
                            <tr class="{{ $rowClass }}">
                                <td class="text-start ps-4 py-3 {{ $isGrand ? 'fs-16 text-dark fw-bolder' : 'fs-14 text-dark fw-semibold' }}">
                                    @if(!$isGrand)
                                        <i class="ri-checkbox-blank-circle-fill fs-9 me-2 {{ $status === 'matched' ? 'text-success' : ($status === 'minor' ? 'text-info' : 'text-danger') }}"></i>
                                    @else
                                        <i class="ri-arrow-left-s-fill text-info fs-16 me-1"></i>
                                    @endif
                                    {{ $row['label'] }}
                                </td>
                                <td class="py-3 {{ $numClass }} text-secondary " dir="ltr">
                                    {{ $toFa($row['official']) }}<span class="fs-12 text-muted fw-normal ms-1">{{ $unitLabel }}</span>
                                </td>
                                <td class="py-3 {{ $numClass }} text-dark " dir="ltr">
                                    {{ $toFa($row['calc']) }}<span class="fs-12 text-muted fw-normal ms-1">{{ $unitLabel }}</span>
                                </td>
                                <td class="py-3 {{ $numClass }} " dir="ltr">
                                    @if($absDiff == 0)
                                        <span class="text-muted fw-normal">۰</span>
                                    @else
                                        <span class="{{ $status === 'mismatch' ? ($diff > 0 ? 'text-danger' : 'text-warning') : 'text-dark' }} fw-bolder">
                                            {{ $diff > 0 ? '+' : '-' }}{{ $toFa($absDiff) }}
                                        </span>
                                        @if(!empty($row['percent_diff']) && $row['percent_diff'] > 0)
                                            <span class="audit-diff-pct text-muted fw-normal d-block ">({{ $toFa($row['percent_diff'], 2) }}٪)</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="py-3">
                                    @if($status === 'matched')
                                        <span class="badge bg-success-subtle text-success fs-13 px-3 py-2 rounded-pill"><i class="ri-check-line align-middle me-1"></i> منطبق</span>
                                    @elseif($status === 'minor')
                                        <span class="badge bg-info-subtle text-info fs-13 px-3 py-2 rounded-pill"><i class="ri-information-line align-middle me-1"></i> اختلاف جزئی</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger fs-13 px-3 py-2 rounded-pill"><i class="ri-close-line align-middle me-1"></i> مغایرت</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-4 text-muted fs-15">فاکتور رسمی ترانزیت برای مقایسه ثبت نشده است.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

</div>
