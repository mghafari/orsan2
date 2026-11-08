@php
    // تابع کمکی برای تبدیل مطمئن تمام ارقام به فارسی با تفکیک سه‌رقمی
    $toFa = function ($number, $decimals = 0) {
        if (!is_numeric($number)) return $number;
        $formatted = number_format((float)$number, $decimals, '.', ',');
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, $formatted);
    };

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

    // ۲. داده‌های ترانزیت انرژی با اولویت شیء TransitCalculator
    $transitObj          = $bill->transit ?? null;
    $transitPriceBase    = $transitObj ? (float) $transitObj->price() : (float) $bill->transitPrice;
    $transitTaxPercent   = $transitObj ? (float) $transitObj->taxPercent() : (float) ($bill->rate?->rate['tax_percent'] ?? 10);
    $transitTax          = $transitObj ? (float) $transitObj->tax() : (float) $bill->transitTax();
    $transitAdj          = $transitObj ? (float) $transitObj->adjustment() : (float) ($bill->consum?->transit_adjustment ?? 0);
    $transitTotalWithTax = $transitObj ? (float) $transitObj->totalPrice() : (float) $bill->transitTotalPrice();
    $transitRate         = $transitObj ? (float) $transitObj->rate() : (float) ($bill->rate?->rate['transit_rate'] ?? 841932);

    // محاسبه توان/انرژی مشمول ترانزیت
    $transitKwh = $transitObj
        ? $transitObj->amountCalculate()
        : (($transitRate > 0 && $transitPriceBase > 0) ? round($transitPriceBase / $transitRate) : 0);

    // ۳. آماده‌سازی سطرهای تأمین به نیابت و مابه‌التفاوت
    $rateData  = $bill->rate?->rate ?? [];
    $consumObj = $bill->consum;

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

    // تطبیق جمع مبالغ مابه‌التفاوت با رقم رسمی
    $calcDiffTotal = array_sum(array_column($diffRows, 'price'));
    if ($diffPrice > 0 && $calcDiffTotal > 0 && $calcDiffTotal != $diffPrice) {
        $ratio = $diffPrice / $calcDiffTotal;
        foreach ($diffRows as &$dRow) {
            $dRow['price'] = round($dRow['price'] * $ratio);
        }
        unset($dRow);
    }
@endphp

<div class="bill-costs-tab-wrapper" dir="rtl">

    {{-- ردیف اول: ۱. جدول تأمین به نیابت انرژی  |  ۲. جدول مابه‌التفاوت مقررات --}}
    <div class="row g-3 mb-4">
        {{-- جدول ۱: تأمین به نیابت انرژی --}}
        <div class="col-xl-6 col-12">
            @include('report.bill.niabatTable')
        </div>

        {{-- جدول ۲: مابه‌التفاوت اجرای مقررات --}}
        <div class="col-xl-6 col-12">
            @include('report.bill.differenceTable')
        </div>
    </div>

    {{-- ردیف دوم: ۳. جدول هزینه ترانزیت  |  ۴. خلاصه و مجمع هزینه‌های صورتحساب --}}
    <div class="row g-3 mb-4">
        {{-- جدول ۳: هزینه ترانزیت برق --}}
        <div class="col-xl-6 col-12">
            <div class="card custom-card shadow-sm border-0 h-100">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-bold fs-15 text-dark">
                        <i class="ri-route-line align-middle me-1 text-info"></i>
                        ۳. هزینه ترانزیت انرژی (جابجایی توان در شبکه)
                    </h6>
                    <span class="badge bg-light text-muted border fs-12 fw-semibold">
                        فاکتور شرکت مدیریت شبکه / برق منطقه‌ای
                    </span>
                </div>
                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table table-sm table-borderless align-middle mb-0 fs-14">
                            <tbody>
                            <tr class="border-bottom">
                                <td class="py-2 text-muted fw-semibold">مبنای توان مشمول ترانزیت:</td>
                                <td class="py-2 text-end fw-bolder text-dark fs-15">
                                    {{ $toFa($transitKwh) }} <span class="fs-12 fw-normal text-muted">kW</span>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="py-2 text-muted fw-semibold">نرخ تعرفه ترانزیت دوره:</td>
                                <td class="py-2 text-end text-dark fs-15">
                                    {{ $toFa($transitRate) }} <span class="fs-12 fw-normal text-muted">ریال / kW</span>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="py-2 text-muted fw-semibold">هزینه ترانزیت پایه (خالص):</td>
                                <td class="py-2 text-end fw-bolder text-dark fs-16">
                                    {{ $toFa($transitPriceBase) }} <span class="fs-12 fw-normal text-muted">ریال</span>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="py-2 text-muted fw-semibold">مالیات بر ارزش افزوده و عوارض ({{ $toFa($transitTaxPercent) }}٪):</td>
                                <td class="py-2 text-end text-dark fs-15">
                                    {{ $toFa($transitTax) }} <span class="fs-12 fw-normal text-muted">ریال</span>
                                </td>
                            </tr>

                            @if($transitAdj != 0)
                                <tr class="border-bottom">
                                    <td class="py-2 text-muted fw-semibold">تعدیلات فاکتور ترانزیت:</td>
                                    <td class="py-2 text-end fw-bold fs-15 {{ $transitAdj < 0 ? 'text-success' : 'text-danger' }}" dir="ltr">
                                        {{ $transitAdj > 0 ? '+' : '' }}{{ $toFa($transitAdj) }} <span class="fs-12 fw-normal text-muted">ریال</span>
                                    </td>
                                </tr>
                            @endif

                            <tr class="bg-light rounded">
                                <td class="py-2 ps-2 fw-bolder text-dark fs-15">مجموع کل قابل پرداخت ترانزیت:</td>
                                <td class="py-2 pe-2 text-end fw-bolder text-primary fs-17">
                                    {{ $toFa($transitTotalWithTax) }} <span class="fs-12 fw-normal text-muted">ریال</span>
                                </td>
                            </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="p-3 bg-light rounded border mt-3 fs-13 text-muted">
                        <i class="ri-shield-check-line me-1 text-success"></i>
                        هزینه حق‌العمل عبور (ترانزیت) طبق ضوابط بازار برق و بر مبنای توان قراردادی یا مصرفی و به ازای ترانزیت قراردادهای خارج از بازار محاسبه می‌شود.
                    </div>
                </div>
            </div>
        </div>

        {{-- جدول ۴: خلاصه و مجمع هزینه‌های صورتحساب برق --}}
        <div class="col-xl-6 col-12">
            <div class="card custom-card shadow-sm border-0 h-100">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="card-title mb-0 fw-bold fs-15 text-dark">
                        <i class="ri-file-list-3-line align-middle me-1 text-success"></i>
                        ۴. خلاصه و مجمع هزینه‌های صورتحساب برق
                    </h6>
                    <span class="badge bg-light text-muted border fs-12 fw-semibold">
                        مبالغ رسمی به ریال
                    </span>
                </div>
                <div class="card-body p-3">
                    <ul class="list-group list-group-flush fs-14">
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۱. بهای انرژی شبکه (نیابت):</span>
                            <span class="fw-bolder text-dark fs-15">{{ $toFa($niabatPrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۲. مابه‌التفاوت اجرای مقررات:</span>
                            <span class="fw-bolder text-dark fs-15">{{ $toFa($diffPrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۳. آبونمان:</span>
                            <span class="fw-bolder text-dark fs-15">{{ $toFa($abonmanPrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۴. عوارض برق (۱۰٪):</span>
                            <span class="fw-bolder text-dark fs-15">{{ $toFa($chargePrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۵. تجاوز از قدرت (دیماند):</span>
                            <span class="fw-bolder fs-15 {{ $abusePrice > 0 ? 'text-danger' : 'text-dark' }}">
                                {{ $toFa($abusePrice) }}
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۶. ماده ۱۶ قانون جهش تولید (تجدیدپذیر):</span>
                            <span class="fw-bolder text-dark fs-15">{{ $toFa($renewablePrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۷. سوخت نیروگاهی (تبصره ۱۴):</span>
                            <span class="fw-bolder text-dark fs-15">{{ $toFa($fuelPrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۸. بهای توان راکتیو:</span>
                            <span class="fw-bolder fs-15 {{ $reactivePrice > 0 ? 'text-danger' : 'text-dark' }}">
                                {{ $toFa($reactivePrice) }}
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۹. مالیات بر ارزش افزوده (۱۰٪):</span>
                            <span class="fw-bolder text-dark fs-15">{{ $toFa($taxPrice) }}</span>
                        </li>

                        @if($unUsedDeduction > 0)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                                <span class="text-success fw-bold">۱۰. بستانکاری بازخرید عدم مصرف:</span>
                                <span class="fw-bolder text-success fs-15">-{{ $toFa($unUsedDeduction) }}</span>
                            </li>
                        @endif

                        <li class="list-group-item d-flex justify-content-between align-items-center px-2 py-2 border-0 border-top mt-1 pt-2 bg-light rounded">
                            <span class="fw-bolder text-dark fs-15">صورتحساب دوره جاری:</span>
                            <span class="fw-bolder fs-16 text-dark">{{ $toFa($currentPeriodTotal) }}</span>
                        </li>

                        @if($debt != 0)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                                <span class="text-muted fw-semibold">مانده بدهی قبلی:</span>
                                <span class="fw-bolder fs-15 {{ $debt > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $toFa($debt) }}
                                </span>
                            </li>
                        @endif

                        @if($adjustment != 0)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                                <span class="text-muted fw-semibold">تعدیلات دوره:</span>
                                <span class="fw-bolder text-dark fs-15">{{ $toFa($adjustment) }}</span>
                            </li>
                        @endif

                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0 border-top mt-2 pt-2">
                            <span class="fw-bolder text-dark fs-16">مبلغ کل قابل پرداخت:</span>
                            <span class="fw-bolder fs-20 text-success">
                                {{ $toFa($totalPayable) }}
                                <span class="fs-13 fw-normal text-muted">ریال</span>
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

</div>
