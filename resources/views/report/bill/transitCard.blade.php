@php
    $rate = $bill->rate;
    $transitRate = $rate ? $rate->transitRate() : 0;
    $transitPrice = (float) $bill->transitPrice;

    // نرخ مالیات بر ارزش افزوده (پیش‌فرض ۱۰٪)
    $taxPercent = (float) ($rate?->rate['tax_percent'] ?? 10);
    $transitPriceWithTax = round($transitPrice * (1 + ($taxPercent / 100)));

    // محاسبه حجم انرژی مشمول ترانزیت (کیلووات‌ساعت)
    $transitAmount = ($transitRate > 0)
        ? round($transitPrice / $transitRate)
        : (float) ($bill->details['transit_amount'] ?? ($bill->purchases ? $bill->purchases->totalKWh() : 0));
@endphp

<div class="card custom-card shadow-sm border-0 h-100">
    <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
        <h6 class="card-title mb-0 fw-bold text-custom-brown">
            <i class="ri-route-line align-middle me-1"></i> هزینه ترانزیت انرژی
        </h6>
        <span class="badge bg-light text-muted border font-monospace fs-12">
            قراردادهای بورس و دوجانبه
        </span>
    </div>

    <div class="card-body p-3">
        <ul class="list-group list-group-flush fs-13">
            {{-- ۱. میزان ترانزیت محاسبه‌شده --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">میزان انرژی مشمول ترانزیت:</span>
                <span class="fw-bold font-monospace text-dark">
                    {{ number_format($transitAmount) }} <span class="fs-11 fw-normal text-muted">kWh</span>
                </span>
            </li>

            {{-- ۲. نرخ پایه ترانزیت --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">نرخ تعرفه ترانزیت:</span>
                <span class="fw-bold font-monospace text-muted">
                    {{ number_format($transitRate) }} <span class="fs-11 fw-normal text-muted">ریال</span>
                </span>
            </li>

            {{-- ۳. هزینه ترانزیت بدون مالیات --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">هزینه ترانزیت (پایه):</span>
                <span class="fw-bold font-monospace text-dark">
                    {{ number_format($transitPrice) }} <span class="fs-11 fw-normal text-muted">ریال</span>
                </span>
            </li>

            {{-- ۴. مالیات بر ارزش افزوده ترانزیت --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">مالیات بر ارزش افزوده ({{ $taxPercent }}%):</span>
                <span class="fw-bold font-monospace text-muted">
                    {{ number_format($transitPriceWithTax - $transitPrice) }} <span class="fs-11 fw-normal text-muted">ریال</span>
                </span>
            </li>

            {{-- ۵. هزینه نهایی ترانزیت با مالیات --}}
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0 border-top mt-2 pt-2">
                <span class="fw-bold text-dark fs-14">مجموع هزینه ترانزیت (با مالیات):</span>
                <span class="fw-bold font-monospace fs-16 text-custom-green">
                    {{ number_format($transitPriceWithTax) }}
                    <span class="fs-11 fw-normal text-muted">ریال</span>
                </span>
            </li>
        </ul>
    </div>
</div>
