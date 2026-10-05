<div class="card custom-card shadow-sm border-0 h-100">
    <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="card-title mb-0 fw-bold text-custom-brown">
            <i class="ri-file-list-3-line align-middle me-1"></i> خلاصه و مجمع هزینه‌های صورتحساب
        </h6>
        <span class="badge bg-light text-muted border font-monospace fs-12">
            مبالغ به ریال
        </span>
    </div>

    <div class="card-body p-3">
        <ul class="list-group list-group-flush fs-13">
            {{-- ۱. بهای انرژی (نیابت) --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">بهای انرژی شبکه (نیابت):</span>
                <span class="fw-bold font-monospace text-dark">{{ number_format($bill->niabatPrice) }}</span>
            </li>

            {{-- ۲. مابه‌التفاوت اجرای مقررات --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">مابه‌التفاوت اجرای مقررات:</span>
                <span class="fw-bold font-monospace text-dark">{{ number_format($bill->differencePrice) }}</span>
            </li>

            {{-- ۳. آبونمان --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">آبونمان:</span>
                <span class="fw-bold font-monospace text-dark">{{ number_format($bill->abonmanPrice) }}</span>
            </li>

            {{-- ۴. عوارض برق --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">عوارض برق (۱۰٪):</span>
                <span class="fw-bold font-monospace text-dark">{{ number_format($bill->chargePrice) }}</span>
            </li>

            {{-- ۵. تجاوز از قدرت --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">تجاوز از قدرت (دیماند):</span>
                <span class="fw-bold font-monospace {{ $bill->abuseOfPowerPrice > 0 ? 'text-danger' : 'text-dark' }}">
                    {{ number_format($bill->abuseOfPowerPrice) }}
                </span>
            </li>

            {{-- ۶. ماده ۱۶ قانون جهش تولید (تجدیدپذیر) --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">ماده ۱۶ قانون جهش تولید (تجدیدپذیر):</span>
                <span class="fw-bold font-monospace text-dark">{{ number_format($bill->renewablePrice) }}</span>
            </li>

            {{-- ۷. سوخت نیروگاهی (تبصره ۱۴) --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">سوخت نیروگاهی (تبصره ۱۴):</span>
                <span class="fw-bold font-monospace text-dark">{{ number_format($bill->powerPlantFuelPrice) }}</span>
            </li>

            {{-- ۸. بهای توان راکتیو --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">بهای توان راکتیو:</span>
                <span class="fw-bold font-monospace {{ $bill->reactivePrice > 0 ? 'text-danger' : 'text-dark' }}">
                    {{ number_format($bill->reactivePrice) }}
                </span>
            </li>

            {{-- ۹. مالیات بر ارزش افزوده --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">مالیات بر ارزش افزوده (۱۰٪):</span>
                <span class="fw-bold font-monospace text-dark">{{ number_format($bill->taxPrice) }}</span>
            </li>

            {{-- ۱۰. بستانکاری خرید عدم مصرف خارج از شبکه --}}
            @if($bill->unUsedPurchaseDeduction > 0)
                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                    <span class="text-success fw-medium">بستانکاری بازخرید عدم مصرف:</span>
                    <span class="fw-bold font-monospace text-success">-{{ number_format($bill->unUsedPurchaseDeduction) }}</span>
                </li>
            @endif

            {{-- ۱۱. جمع صورتحساب دوره جاری --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0 border-top mt-1 pt-2 bg-light rounded px-2">
                <span class="fw-bold text-dark">صورتحساب دوره جاری:</span>
                <span class="fw-bold font-monospace fs-14 text-dark">{{ number_format($bill->currentPeriodTotal()) }}</span>
            </li>

            {{-- ۱۲. بدهکاری / بستانکاری قبلی --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">مانده بدهی قبلی:</span>
                <span class="fw-bold font-monospace {{ $bill->debt > 0 ? 'text-danger' : 'text-muted' }}">
                    {{ number_format($bill->debt) }}
                </span>
            </li>

            {{-- ۱۳. تعدیل بهای برق --}}
            @if($bill->adjustment != 0)
                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                    <span class="text-muted">تعدیلات دوره:</span>
                    <span class="fw-bold font-monospace text-dark">{{ number_format($bill->adjustment) }}</span>
                </li>
            @endif

            {{-- ۱۴. مبلغ نهایی قابل پرداخت --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-3 border-0 border-top mt-2 pt-2">
                <span class="fw-bold text-dark fs-14">مبلغ کل قابل پرداخت:</span>
                <span class="fw-bold font-monospace fs-18 text-custom-green">
                    {{ number_format($bill->totalPrice()) }}
                    <span class="fs-12 fw-normal text-muted">ریال</span>
                </span>
            </li>
        </ul>
    </div>
</div>
