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

    {{-- بنر وضعیت کلی اعتبارسنجی --}}
    <div class="row g-3 mb-4">
        <div class="col-12">
            @if(!$audit->hasOfficialBill && !$audit->hasOfficialTransitBill)
                <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center p-3 mb-0 rounded-3">
                    <i class="ri-alert-line fs-24 me-2"></i>
                    <div>
                        <strong class="fs-15 d-block">اسناد رسمی (انرژی و ترانزیت) برای این دوره پیوست نشده است.</strong>
                        <span class="fs-13 text-muted">برای صحت‌سنجی کامل، قبوض رسمی را از طریق فرم ثبت یا ویرایش بارگذاری نمایید.</span>
                    </div>
                </div>
            @elseif($audit->isAudited && (!$audit->hasOfficialTransitBill || $audit->isTransitAudited))
                <div class="alert bg-success-subtle text-success border-0 shadow-sm d-flex justify-content-between align-items-center p-3 mb-0 rounded-3">
                    <div class="d-flex align-items-center">
                        <i class="ri-checkbox-circle-fill fs-28 me-2"></i>
                        <div>
                            <strong class="fs-16 d-block">تمامی محاسبات سیستم با صورتحساب‌های رسمی کاملاً منطبق است.</strong>
                            <span class="fs-13">مؤلفه‌های انرژی و ترانزیت در محدوده تلورانس قانونی (خطای کمتر از ۰.۰۱٪) تأیید شدند.</span>
                        </div>
                    </div>
                    <span class="badge bg-success fs-14 px-3 py-2 fw-bold">تأیید ممیزی جامع</span>
                </div>
            @else
                <div class="alert bg-danger-subtle text-danger border-0 shadow-sm d-flex justify-content-between align-items-center p-3 mb-0 rounded-3">
                    <div class="d-flex align-items-center">
                        <i class="ri-error-warning-fill fs-28 me-2"></i>
                        <div>
                            <strong class="fs-16 d-block">مغایرت در محاسبات اسناد رسمی شناسایی شد!</strong>
                            <span class="fs-13">اقلام با رنگ متمایز در جداول زیر را جهت بازبینی بررسی فرمایید.</span>
                        </div>
                    </div>
                    <span class="badge bg-danger fs-14 px-3 py-2 fw-bold">نیاز به بازبینی</span>
                </div>
            @endif
        </div>
    </div>

    {{-- ۱. جدول ممیزی صورتحساب انرژی شبکه --}}
    <div class="card custom-card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="card-title mb-0 fw-bold fs-16 text-custom-brown">
                <i class="ri-shield-check-line align-middle me-1 text-primary"></i> ۱. ممیزی اقلام صورتحساب انرژی (توانیر)
            </h6>
            <span class="badge bg-light text-muted border fs-13">
                شماره سریال قبض: {{ $audit->billNumber ?? 'ثبت‌نشده' }}
            </span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle text-center mb-0">
                    <thead class="table-custom-header fs-14 fw-bold">
                    <tr>
                        <th class="py-3 text-start ps-4">سرفصل صورتحساب</th>
                        <th class="py-3">رقم درج‌شده در قبض رسمی (ریال)</th>
                        <th class="py-3">رقم محاسبه‌شده سیستم (ریال)</th>
                        <th class="py-3">میزان اختلاف رقمی (ریال)</th>
                        <th class="py-3">وضعیت انطباق</th>
                    </tr>
                    </thead>
                    <tbody class="table-custom-body">
                    @forelse($audit->items as $row)
                        @php
                            $diff = (float) $row['diff'];
                            $absDiff = abs($diff);
                            $status = $row['status'];
                            $isGrand = !empty($row['is_grand']);

                            $rowClass = $isGrand ? 'table-light border-top border-2' : '';
                            $numSizeClass = $isGrand ? 'fs-22 fw-bolder' : 'fs-19 fw-bold';
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td class="text-start ps-4 py-4 {{ $isGrand ? 'fs-18 text-dark fw-bolder' : 'fs-15 text-dark fw-semibold' }}">
                                @if(!$isGrand)
                                    <i class="ri-checkbox-blank-circle-fill fs-9 me-2 {{ $status === 'matched' ? 'text-success' : ($status === 'minor' ? 'text-info' : 'text-danger') }}"></i>
                                @endif
                                {{ $row['label'] }}
                            </td>
                            <td class="py-4 {{ $numSizeClass }} text-secondary font-monospace">
                                {{ $toFa($row['official']) }}
                            </td>
                            <td class="py-4 {{ $numSizeClass }} text-dark font-monospace">
                                {{ $toFa($row['calc']) }}
                            </td>
                            <td class="py-4 {{ $numSizeClass }} font-monospace" dir="ltr">
                                @if($absDiff == 0)
                                    <span class="text-muted fw-normal">۰</span>
                                @else
                                    <span class="{{ $status === 'mismatch' ? ($diff > 0 ? 'text-danger' : 'text-warning') : 'text-dark' }} fw-bold">
                                        {{ $diff > 0 ? '+' : '-' }}{{ $toFa($absDiff) }}
                                    </span>
                                    @if($row['percent_diff'] > 0)
                                        <span class="fs-12 text-muted fw-normal d-block font-monospace">({{ $toFa($row['percent_diff'], 3) }}٪)</span>
                                    @endif
                                @endif
                            </td>
                            <td class="py-4">
                                @if($status === 'matched')
                                    <span class="badge bg-success-subtle text-success fs-14 px-3 py-1.5"><i class="ri-check-line align-middle me-1"></i> منطبق</span>
                                @elseif($status === 'minor')
                                    <span class="badge bg-info-subtle text-info fs-14 px-3 py-1.5"><i class="ri-information-line align-middle me-1"></i> اختلاف جزئی</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger fs-14 px-3 py-1.5"><i class="ri-close-line align-middle me-1"></i> مغایرت</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-4 text-muted fs-15">سند رسمی انرژی برای مقایسه یافت نشد.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ۲. جدول ممیزی فاکتور ترانزیت انرژی --}}
    <div class="card custom-card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="card-title mb-0 fw-bold fs-16 text-custom-brown">
                <i class="ri-route-line align-middle me-1 text-info"></i> ۲. ممیزی اقلام فاکتور ترانزیت برق
            </h6>
            <span class="badge bg-light text-muted border fs-13">
                شماره سریال فاکتور: {{ $audit->transitBillNumber ?? 'ثبت‌نشده' }}
            </span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle text-center mb-0">
                    <thead class="table-custom-header fs-14 fw-bold">
                    <tr>
                        <th class="py-3 text-start ps-4">سرفصل فاکتور ترانزیت</th>
                        <th class="py-3">رقم مندرج در فاکتور رسمی (ریال)</th>
                        <th class="py-3">رقم محاسبه‌شده سیستم (ریال)</th>
                        <th class="py-3">میزان اختلاف رقمی (ریال)</th>
                        <th class="py-3">وضعیت انطباق</th>
                    </tr>
                    </thead>
                    <tbody class="table-custom-body">
                    @forelse($audit->transitItems as $row)
                        @php
                            $diff = (float) $row['diff'];
                            $absDiff = abs($diff);
                            $status = $row['status'];
                            $isGrand = !empty($row['is_grand']);

                            $rowClass = $isGrand ? 'table-light border-top border-2' : '';
                            $numSizeClass = $isGrand ? 'fs-22 fw-bolder' : 'fs-19 fw-bold';
                            $unitLabel = ($row['unit'] ?? 'ریال') !== 'ریال' ? ' ' . $row['unit'] : '';
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td class="text-start ps-4 py-4 {{ $isGrand ? 'fs-18 text-dark fw-bolder' : 'fs-15 text-dark fw-semibold' }}">
                                @if(!$isGrand)
                                    <i class="ri-checkbox-blank-circle-fill fs-9 me-2 {{ $status === 'matched' ? 'text-success' : ($status === 'minor' ? 'text-info' : 'text-danger') }}"></i>
                                @endif
                                {{ $row['label'] }}
                            </td>
                            <td class="py-4 {{ $numSizeClass }} text-secondary font-monospace">
                                {{ $toFa($row['official']) }}<span class="fs-12 text-muted fw-normal">{{ $unitLabel }}</span>
                            </td>
                            <td class="py-4 {{ $numSizeClass }} text-dark font-monospace">
                                {{ $toFa($row['calc']) }}<span class="fs-12 text-muted fw-normal">{{ $unitLabel }}</span>
                            </td>
                            <td class="py-4 {{ $numSizeClass }} font-monospace" dir="ltr">
                                @if($absDiff == 0)
                                    <span class="text-muted fw-normal">۰</span>
                                @else
                                    <span class="{{ $status === 'mismatch' ? ($diff > 0 ? 'text-danger' : 'text-warning') : 'text-dark' }} fw-bold">
                                        {{ $diff > 0 ? '+' : '-' }}{{ $toFa($absDiff) }}
                                    </span>
                                    @if($row['percent_diff'] > 0)
                                        <span class="fs-12 text-muted fw-normal d-block font-monospace">({{ $toFa($row['percent_diff'], 3) }}٪)</span>
                                    @endif
                                @endif
                            </td>
                            <td class="py-4">
                                @if($status === 'matched')
                                    <span class="badge bg-success-subtle text-success fs-14 px-3 py-1.5"><i class="ri-check-line align-middle me-1"></i> منطبق</span>
                                @elseif($status === 'minor')
                                    <span class="badge bg-info-subtle text-info fs-14 px-3 py-1.5"><i class="ri-information-line align-middle me-1"></i> اختلاف جزئی</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger fs-14 px-3 py-1.5"><i class="ri-close-line align-middle me-1"></i> مغایرت</span>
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

</div>
