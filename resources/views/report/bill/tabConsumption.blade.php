@php
    $totalActiveKwh = $bill->totalActiveConsumption($rows);
    $reactiveKvarh  = $bill->reactiveKvarh();
    $reactivePrice  = (float) ($bill->reactivePrice ?? 0);
    $cosPhi         = $bill->cosPhi($rows);
    $isReactiveOk   = $bill->isReactiveHealthy($rows);
@endphp

<div class="consumption-tab-wrapper">

    {{-- کارت‌های شاخص فیزیکی انرژی و راکتیو --}}
    <div class="row g-3 mb-4">
        <div class="col-xl-4 col-md-6 col-12">
            <div class="card custom-card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted fs-12 fw-medium">مجموع مصرف اکتیو دوره</span>
                        <div class="avatar avatar-sm bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="ri-flashlight-line fs-18"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold font-monospace text-dark mb-1 fs-20">
                        {{ number_format($totalActiveKwh) }}
                        <span class="fs-12 fw-normal text-muted">kWh</span>
                    </h4>
                    <span class="fs-11 text-muted">انرژی کل ثبت‌شده در کنتور</span>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 col-12">
            <div class="card custom-card border-0 shadow-sm h-100 {{ !$isReactiveOk ? 'border-start border-4 border-danger' : '' }}">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted fs-12 fw-medium">ضریب توان (Cos &Phi;)</span>
                        <div class="avatar avatar-sm {{ $isReactiveOk ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="ri-pulse-line fs-18"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold font-monospace {{ $cosPhi >= 0.90 ? 'text-success' : 'text-danger' }} mb-1 fs-20" dir="ltr">
                        {{ number_format($cosPhi, 2) }}
                    </h4>
                    <span class="fs-11 text-muted">حد استاندارد توانیر: حداقل ۰.۹۰</span>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-12 col-12">
            <div class="card custom-card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted fs-12 fw-medium">مصرف راکتیو کنتور</span>
                        <div class="avatar avatar-sm bg-info-subtle text-info rounded-circle d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                            <i class="ri-bubble-chart-line fs-18"></i>
                        </div>
                    </div>
                    <h4 class="fw-bold font-monospace text-dark mb-1 fs-20">
                        {{ number_format($reactiveKvarh) }}
                        <span class="fs-12 fw-normal text-muted">kVARh</span>
                    </h4>
                    <span class="fs-11 {{ $reactivePrice > 0 ? 'text-danger fw-bold' : 'text-success' }}">
                        {{ $reactivePrice > 0 ? 'جریمه راکتیو: ' . number_format($reactivePrice) . ' ریال' : 'فاقد جریمه توان راکتیو' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- جدول و چارت‌های سهم مصرف کنتور --}}
    @if(view()->exists('report.bill.consum'))
        <div class="mb-4">
            @include('report.bill.consum', ['bill' => $bill, 'change' => $change, 'rows' => $rows])
        </div>
    @endif

    {{-- کارت تحلیل بانک خازنی --}}
    <div class="card custom-card shadow-sm border-0 mb-4 border-start border-4 {{ $isReactiveOk ? 'border-success' : 'border-danger' }}">
        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="card-title mb-0 fw-bold text-dark fs-13">
                <i class="ri-pulse-line align-middle me-1 {{ $isReactiveOk ? 'text-success' : 'text-danger' }}"></i>
                پایش سلامت بانک خازنی و انرژی راکتیو
            </h6>
            <span class="badge {{ $isReactiveOk ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} fs-11">
                {{ $isReactiveOk ? 'بانک خازنی سالم (بدون جریمه)' : 'مشمول بهای توان راکتیو' }}
            </span>
        </div>
        <div class="card-body p-3">
            <div class="p-2 rounded bg-light border fs-12">
                @if($isReactiveOk)
                    <div class="text-success d-flex align-items-center">
                        <i class="ri-checkbox-circle-fill fs-16 me-2"></i>
                        <span><strong>وضعیت مطلوب است:</strong> به دلیل جبران‌سازی مناسب بانک‌های خازنی کارخانه، ضریب توان در سطح {{ number_format($cosPhi, 2) }} حفظ شده و هیچ جریمه‌ای از سوی شرکت توزیع/برق منطقه‌ای منظور نگردیده است.</span>
                    </div>
                @else
                    <div class="text-danger d-flex align-items-start">
                        <i class="ri-alert-fill fs-16 me-2 mt-1"></i>
                        <div>
                            <strong>هشدار افت ضریب توان:</strong> ضریب توان به {{ number_format($cosPhi, 2) }} کاهش یافته و مبلغ {{ number_format($reactivePrice) }} ریال جریمه به دوره تحمیل شده است. بازرسی رگولاتور و خازن‌ها ضروری است.
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

</div>
