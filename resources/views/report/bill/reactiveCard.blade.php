<div class="card custom-card shadow-sm border-0 h-100">
    <div class="card-header bg-transparent border-bottom py-3">
        <h6 class="card-title fw-bold text-custom-brown mb-0">
            <i class="ri-pulse-line align-middle me-1"></i> محاسبه بهای توان راکتیو
        </h6>
    </div>
    <div class="card-body p-3">
        <ul class="list-group list-group-flush fs-13">
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">مصرف راکتیو ثبت‌شده:</span>
                <span class="fw-bold font-monospace">{{ number_format($consumption->reactive_use ?? 0) }} kVARh</span>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">ضریب قدرت محاسبه‌شده (PF):</span>
                <span class="fw-bold font-monospace badge {{ ($bill->details['power_factor'] ?? 0.9) < 0.9 ? 'bg-danger' : 'bg-success' }}">
                    {{ $bill->details['power_factor'] ?? '-' }}
                </span>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                <span class="text-muted">ضریب زیان بدی مصرف:</span>
                <span class="fw-bold font-monospace text-danger">
                    {{ number_format($bill->details['loss_factor'] ?? 0, 5) }}
                </span>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0 border-top mt-2 pt-2">
                <span class="fw-bold text-dark">هزینه نهایی راکتیو:</span>
                <span class="fw-bold font-monospace fs-16 text-custom-green">
                    {{ number_format($bill->reactivePrice) }} <span class="fs-11 fw-normal text-muted">ریال</span>
                </span>
            </li>
        </ul>
    </div>
</div>
