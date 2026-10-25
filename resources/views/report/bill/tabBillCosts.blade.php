@php
    // ۱. مقادیر اصلی صورتحساب رسمی
    $niabatPrice         = (float) $bill->niabatPrice;
    $diffPrice           = (float) $bill->differencePrice;
    $abonmanPrice        = (float) $bill->abonmanPrice;
    $chargePrice         = (float) $bill->chargePrice;
    $abusePrice          = (float) $bill->abuseOfPowerPrice;
    $renewablePrice      = (float) $bill->renewablePrice;
    $fuelPrice           = (float) $bill->powerPlantFuelPrice;
    $reactivePrice       = (float) $bill->reactivePrice;
    $taxPrice            = (float) $bill->taxPrice;
    $unUsedDeduction     = (float) $bill->unUsedPurchaseDeduction;
    $currentPeriodTotal  = (float) $bill->currentPeriodTotal();
    $debt                = (float) $bill->debt;
    $adjustment          = (float) $bill->adjustment;
    $totalPayable        = (float) $bill->totalPrice();

    // ۲. داده‌های ترانزیت انرژی
    $transitPriceBase    = (float) $bill->transitPrice;
    $transitTaxPercent   = (float) ($bill->rate?->rate['tax_percent'] ?? 10);
    $transitTax          = round($transitPriceBase * ($transitTaxPercent / 100));
    $transitTotalWithTax = (float) $bill->transitPriceWithTax();
    $transitRate         = (float) ($bill->rate?->rate['transit_rate'] ?? 841932);
    $transitKwh          = ($transitRate > 0) ? round($transitPriceBase / $transitRate) : 47017;

    // ۳. آماده‌سازی سطرهای تأمین به نیابت
    $rateData            = $bill->rate?->rate ?? [];
    $consumObj           = $bill->consum;

    $niabatRows = $bill->details['niabat_rows'] ?? [
        [
            'label'   => 'میان‌باری',
            'kwh'     => (float) ($bill->details['niabat_mid_kwh'] ?? 0),
            'rate'    => (float) ($rateData['mid_niabat_rate'] ?? $rateData['mid_niabat'] ?? 2450),
            'price'   => (float) ($bill->details['niabat_mid_price'] ?? 0),
        ],
        [
            'label'   => 'اوج‌بار',
            'kwh'     => (float) ($bill->details['niabat_peak_kwh'] ?? 0),
            'rate'    => (float) ($rateData['peak_niabat_rate'] ?? $rateData['peak_niabat'] ?? 4900),
            'price'   => (float) ($bill->details['niabat_peak_price'] ?? 0),
        ],
        [
            'label'   => 'کم‌باری',
            'kwh'     => (float) ($bill->details['niabat_low_kwh'] ?? ($niabatPrice > 0 ? round($niabatPrice / 1225) : 0)),
            'rate'    => (float) ($rateData['low_niabat_rate'] ?? $rateData['low_niabat'] ?? 1225),
            'price'   => $niabatPrice > 0 ? $niabatPrice : 0,
        ],
        [
            'label'   => 'اوج جمعه',
            'kwh'     => (float) ($bill->details['niabat_friday_kwh'] ?? 0),
            'rate'    => (float) ($rateData['friday_niabat_rate'] ?? $rateData['friday_niabat'] ?? 4900),
            'price'   => (float) ($bill->details['niabat_friday_price'] ?? 0),
        ],
    ];

    $totalNiabatKwh = array_sum(array_column($niabatRows, 'kwh'));

    // ۴. آماده‌سازی سطرهای مابه‌التفاوت اجرای مقررات
    $cMid    = (float) ($consumObj?->mid ?? 0);
    $cPeak   = (float) ($consumObj?->peak ?? 0);
    $cLow    = (float) ($consumObj?->low ?? 0);
    $cFriday = (float) ($consumObj?->friday ?? $consumObj?->peak_friday ?? 0);
    $cTotal  = $cMid + $cPeak + $cLow + $cFriday;

    $diffRows = $bill->details['diff_rows'] ?? [
        [
            'label' => 'میان‌باری',
            'kwh'   => $cMid,
            'rate'  => (float) ($rateData['mid_diff_rate'] ?? 5230),
            'price' => round($cMid * (float) ($rateData['mid_diff_rate'] ?? 5230)),
        ],
        [
            'label' => 'اوج‌بار',
            'kwh'   => $cPeak,
            'rate'  => (float) ($rateData['peak_diff_rate'] ?? 6840),
            'price' => round($cPeak * (float) ($rateData['peak_diff_rate'] ?? 6840)),
        ],
        [
            'label' => 'کم‌باری',
            'kwh'   => $cLow,
            'rate'  => (float) ($rateData['low_diff_rate'] ?? 3910),
            'price' => round($cLow * (float) ($rateData['low_diff_rate'] ?? 3910)),
        ],
        [
            'label' => 'اوج جمعه',
            'kwh'   => $cFriday,
            'rate'  => (float) ($rateData['friday_diff_rate'] ?? 6840),
            'price' => round($cFriday * (float) ($rateData['friday_diff_rate'] ?? 6840)),
        ],
    ];

    // تطبیق جمع مبالغ مابه‌التفاوت با رقم رسمی محاسبه‌شده در بیلینگ
    $calcDiffTotal = array_sum(array_column($diffRows, 'price'));
    if ($diffPrice > 0 && $calcDiffTotal > 0 && $calcDiffTotal != $diffPrice) {
        $ratio = $diffPrice / $calcDiffTotal;
        foreach ($diffRows as &$dRow) {
            $dRow['price'] = round($dRow['price'] * $ratio);
        }
        unset($dRow);
    }
@endphp

<div class="bill-costs-tab-wrapper">

    {{-- ========================================================================= --}}
    {{-- ردیف اول: ۱. جدول تأمین به نیابت انرژی  |  ۲. جدول مابه‌التفاوت مقررات --}}
    {{-- ========================================================================= --}}
    <div class="row g-3 mb-4">
        {{-- جدول ۱: تأمین به نیابت انرژی --}}
        <div class="col-xl-6 col-12">
            <div class="card custom-card shadow-sm border-0 h-100">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-bold text-dark fs-13">
                        <i class="ri-flashlight-line align-middle me-1 text-primary"></i>
                        ۱. بهای تأمین به نیابت انرژی (شبکه سراسری)
                    </h6>
                    <span class="badge bg-primary-subtle text-primary border border-primary fs-11 font-monospace">
                        سهم کسری خرید از بورس
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle text-center mb-0">
                            <thead class="table-light fs-12">
                            <tr>
                                <th class="py-2 text-start ps-3">بازه زمانی</th>
                                <th class="py-2">مصرف مشمول (kWh)</th>
                                <th class="py-2">نرخ پایه (ریال)</th>
                                <th class="py-2 text-end pe-3">مبلغ کل (ریال)</th>
                            </tr>
                            </thead>
                            <tbody class="fs-12">
                            @foreach($niabatRows as $row)
                                <tr>
                                    <td class="text-start ps-3 fw-bold text-dark">{{ $row['label'] }}</td>
                                    <td class="font-monospace text-muted">{{ number_format($row['kwh']) }}</td>
                                    <td class="font-monospace text-muted">{{ number_format($row['rate']) }}</td>
                                    <td class="font-monospace text-end pe-3 fw-bold {{ $row['price'] > 0 ? 'text-dark' : 'text-muted' }}">
                                        {{ number_format($row['price']) }}
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot class="table-light border-top border-2 fw-bold text-dark fs-12">
                            <tr>
                                <td class="text-start ps-3">مجموع نیابت دوره</td>
                                <td class="font-monospace">{{ number_format($totalNiabatKwh) }}</td>
                                <td class="text-muted">-</td>
                                <td class="font-monospace text-end pe-3 text-primary fs-13">
                                    {{ number_format($niabatPrice) }}
                                </td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-transparent border-top py-2 px-3">
                    <span class="fs-11 text-muted">
                        <i class="ri-information-line me-1 text-primary"></i>
                        بهای نیابت صرفاً به آن بخش از مصرف تعلق می‌گیرد که خارج از پوشش قراردادهای بورس یا دوجانبه بوده است.
                    </span>
                </div>
            </div>
        </div>

        {{-- جدول ۲: مابه‌التفاوت اجرای مقررات --}}
        <div class="col-xl-6 col-12">
            <div class="card custom-card shadow-sm border-0 h-100">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-bold text-dark fs-13">
                        <i class="ri-scales-line align-middle me-1 text-warning"></i>
                        ۲. مابه‌التفاوت اجرای مقررات (دستورالعمل تنظیم بازار)
                    </h6>
                    <span class="badge bg-warning-subtle text-warning border border-warning fs-11 font-monospace">
                        مصرف کل دوره
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle text-center mb-0">
                            <thead class="table-light fs-12">
                            <tr>
                                <th class="py-2 text-start ps-3">بازه زمانی</th>
                                <th class="py-2">مصرف مشمول (kWh)</th>
                                <th class="py-2">نرخ تعرفه (ریال)</th>
                                <th class="py-2 text-end pe-3">مبلغ کل (ریال)</th>
                            </tr>
                            </thead>
                            <tbody class="fs-12">
                            @foreach($diffRows as $row)
                                <tr>
                                    <td class="text-start ps-3 fw-bold text-dark">{{ $row['label'] }}</td>
                                    <td class="font-monospace text-muted">{{ number_format($row['kwh']) }}</td>
                                    <td class="font-monospace text-muted">{{ number_format($row['rate']) }}</td>
                                    <td class="font-monospace text-end pe-3 fw-bold text-dark">
                                        {{ number_format($row['price']) }}
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot class="table-light border-top border-2 fw-bold text-dark fs-12">
                            <tr>
                                <td class="text-start ps-3">مجموع مابه‌التفاوت</td>
                                <td class="font-monospace">{{ number_format($cTotal) }}</td>
                                <td class="text-muted">-</td>
                                <td class="font-monospace text-end pe-3 text-warning fs-13">
                                    {{ number_format($diffPrice) }}
                                </td>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-transparent border-top py-2 px-3">
                    <span class="fs-11 text-muted">
                        <i class="ri-information-line me-1 text-warning"></i>
                        مابه‌التفاوت اجرای مقررات بر اساس آیین‌نامه اجرایی وزارت نیرو و مابه‌التفاوت قیمت تمام‌شده و تکلیفی محاسبه می‌شود.
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- ردیف دوم: ۳. جدول هزینه ترانزیت  |  ۴. خلاصه و مجمع هزینه‌های صورتحساب --}}
    {{-- ========================================================================= --}}
    <div class="row g-3 mb-4">
        {{-- جدول ۳: هزینه ترانزیت برق --}}
        <div class="col-xl-6 col-12">
            <div class="card custom-card shadow-sm border-0 h-100">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-bold text-dark fs-13">
                        <i class="ri-route-line align-middle me-1 text-info"></i>
                        ۳. هزینه ترانزیت انرژی (جابجایی توان در شبکه)
                    </h6>
                    <span class="badge bg-light text-muted border font-monospace fs-11">
                        قراردادهای بورس و دوجانبه
                    </span>
                </div>
                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table table-sm table-borderless align-middle mb-0 fs-13">
                            <tbody>
                            <tr class="border-bottom">
                                <td class="py-2 text-muted">میزان انرژی مشمول ترانزیت:</td>
                                <td class="py-2 text-end font-monospace fw-bold text-dark">
                                    {{ number_format($transitKwh) }} <span class="fs-11 fw-normal text-muted">kWh</span>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="py-2 text-muted">نرخ تعرفه ترانزیت مصوب:</td>
                                <td class="py-2 text-end font-monospace text-dark">
                                    {{ number_format($transitRate) }} <span class="fs-11 fw-normal text-muted">ریال / kWh</span>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="py-2 text-muted">هزینه ترانزیت پایه (خالص):</td>
                                <td class="py-2 text-end font-monospace fw-bold text-dark">
                                    {{ number_format($transitPriceBase) }} <span class="fs-11 fw-normal text-muted">ریال</span>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="py-2 text-muted">مالیات بر ارزش افزوده ترانزیت ({{ $transitTaxPercent }}٪):</td>
                                <td class="py-2 text-end font-monospace text-dark">
                                    {{ number_format($transitTax) }} <span class="fs-11 fw-normal text-muted">ریال</span>
                                </td>
                            </tr>
                            <tr class="bg-light rounded">
                                <td class="py-2 ps-2 fw-bold text-dark">مجموع هزینه ترانزیت با مالیات:</td>
                                <td class="py-2 pe-2 text-end font-monospace fw-bold text-primary fs-15">
                                    {{ number_format($transitTotalWithTax) }} <span class="fs-11 fw-normal text-muted">ریال</span>
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="p-3 bg-light rounded border mt-3 fs-12 text-muted">
                        <i class="ri-shield-check-line me-1 text-success"></i>
                        هزینه ترانزیت مطابق آیین‌نامه دسترسی به شبکه و به ازای عبور برق خریداری‌شده از بورس و قراردادهای دوجانبه از خطوط شبکه انتقال و فوق‌توزیع تعیین و واریز می‌گردد.
                    </div>
                </div>
            </div>
        </div>

        {{-- جدول ۴: خلاصه و مجمع هزینه‌های صورتحساب برق --}}
        <div class="col-xl-6 col-12">
            <div class="card custom-card shadow-sm border-0 h-100">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-bold text-dark fs-13">
                        <i class="ri-file-list-3-line align-middle me-1 text-success"></i>
                        ۴. خلاصه و مجمع هزینه‌های صورتحساب برق
                    </h6>
                    <span class="badge bg-light text-muted border font-monospace fs-11">
                        مبالغ رسمی به ریال
                    </span>
                </div>
                <div class="card-body p-3">
                    <ul class="list-group list-group-flush fs-12">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-1 border-0">
                            <span class="text-muted">۱. بهای انرژی شبکه (نیابت):</span>
                            <span class="fw-bold font-monospace text-dark">{{ number_format($niabatPrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-1 border-0">
                            <span class="text-muted">۲. مابه‌التفاوت اجرای مقررات:</span>
                            <span class="fw-bold font-monospace text-dark">{{ number_format($diffPrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-1 border-0">
                            <span class="text-muted">۳. آبونمان:</span>
                            <span class="fw-bold font-monospace text-dark">{{ number_format($abonmanPrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-1 border-0">
                            <span class="text-muted">۴. عوارض برق (۱۰٪):</span>
                            <span class="fw-bold font-monospace text-dark">{{ number_format($chargePrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-1 border-0">
                            <span class="text-muted">۵. تجاوز از قدرت (دیماند):</span>
                            <span class="fw-bold font-monospace {{ $abusePrice > 0 ? 'text-danger' : 'text-dark' }}">
                                {{ number_format($abusePrice) }}
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-1 border-0">
                            <span class="text-muted">۶. ماده ۱۶ قانون جهش تولید (تجدیدپذیر):</span>
                            <span class="fw-bold font-monospace text-dark">{{ number_format($renewablePrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-1 border-0">
                            <span class="text-muted">۷. سوخت نیروگاهی (تبصره ۱۴):</span>
                            <span class="fw-bold font-monospace text-dark">{{ number_format($fuelPrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-1 border-0">
                            <span class="text-muted">۸. بهای توان راکتیو:</span>
                            <span class="fw-bold font-monospace {{ $reactivePrice > 0 ? 'text-danger' : 'text-dark' }}">
                                {{ number_format($reactivePrice) }}
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-1 border-0">
                            <span class="text-muted">۹. مالیات بر ارزش افزوده (۱۰٪):</span>
                            <span class="fw-bold font-monospace text-dark">{{ number_format($taxPrice) }}</span>
                        </li>

                        @if($unUsedDeduction > 0)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-1 border-0">
                                <span class="text-success fw-medium">۱۰. بستانکاری بازخرید عدم مصرف:</span>
                                <span class="fw-bold font-monospace text-success">-{{ number_format($unUsedDeduction) }}</span>
                            </li>
                        @endif

                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0 border-top mt-1 pt-2 bg-light rounded px-2">
                            <span class="fw-bold text-dark">صورتحساب دوره جاری:</span>
                            <span class="fw-bold font-monospace fs-13 text-dark">{{ number_format($currentPeriodTotal) }}</span>
                        </li>

                        @if($debt != 0)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-1 border-0">
                                <span class="text-muted">مانده بدهی قبلی:</span>
                                <span class="fw-bold font-monospace {{ $debt > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ number_format($debt) }}
                                </span>
                            </li>
                        @endif

                        @if($adjustment != 0)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-1 border-0">
                                <span class="text-muted">تعدیلات دوره:</span>
                                <span class="fw-bold font-monospace text-dark">{{ number_format($adjustment) }}</span>
                            </li>
                        @endif

                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0 border-top mt-2 pt-2">
                            <span class="fw-bold text-dark fs-14">مبلغ کل قابل پرداخت:</span>
                            <span class="fw-bold font-monospace fs-18 text-success">
                                {{ number_format($totalPayable) }}
                                <span class="fs-11 fw-normal text-muted">ریال</span>
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

</div>
