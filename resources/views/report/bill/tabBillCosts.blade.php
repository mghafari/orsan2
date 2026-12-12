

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
        {{-- جدول ۳: هزینه ترانزیت برق (خوانده شده مستقیماً از شیء TransitCalculator) --}}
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
                                    {{ to_fa($bill->transit?->amountCalculate() ?? 0) }} <span class="fs-12 fw-normal text-muted">kW</span>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="py-2 text-muted fw-semibold">نرخ تعرفه ترانزیت دوره:</td>
                                <td class="py-2 text-end text-dark fs-15">
                                    {{ to_fa($bill->transit?->transitRate ?? 0) }} <span class="fs-12 fw-normal text-muted">ریال / kW</span>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="py-2 text-muted fw-semibold">هزینه ترانزیت پایه (خالص):</td>
                                <td class="py-2 text-end fw-bolder text-dark fs-16">
                                    {{ to_fa($bill->transit?->price() ?? $bill->transitPrice) }} <span class="fs-12 fw-normal text-muted">ریال</span>
                                </td>
                            </tr>
                            <tr class="border-bottom">
                                <td class="py-2 text-muted fw-semibold">مالیات بر ارزش افزوده و عوارض ({{ to_fa($bill->transit?->taxPercent() ?? 10) }}٪):</td>
                                <td class="py-2 text-end text-dark fs-15">
                                    {{ to_fa($bill->transit?->tax() ?? $bill->transitTax()) }} <span class="fs-12 fw-normal text-muted">ریال</span>
                                </td>
                            </tr>

                            @if($bill->transitDebt() != 0)
                                <tr class="border-bottom">
                                    <td class="py-2 text-muted fw-semibold">بدهی ترانزیت</td>
                                    <td class="py-2 text-end fw-bold" dir="ltr">{{ to_fa($bill->transitDebt()) }} <span class="fs-12 fw-normal text-muted">ریال</span></td>
                                </tr>
                            @endif

                            @php $transitAdj = (float) ($bill->transit?->adjustment() ?? 0); @endphp
                            @if($transitAdj != 0)
                                <tr class="border-bottom">
                                    <td class="py-2 text-muted fw-semibold">تعدیلات فاکتور ترانزیت:</td>
                                    <td class="py-2 text-end fw-bold fs-15 {{ $transitAdj < 0 ? 'text-success' : 'text-danger' }}" dir="ltr">
                                        {{ $transitAdj > 0 ? '+' : '' }}{{ to_fa($transitAdj) }} <span class="fs-12 fw-normal text-muted">ریال</span>
                                    </td>
                                </tr>
                            @endif

                            @foreach(collect($bill->consum->extra_items ?? [])->where('bill_type', 'transit') as $extra)
                                <tr><td>{{ $extra['title'] }}</td><td class="text-end" dir="ltr">{{ to_fa($extra['amount']) }} ریال</td></tr>
                            @endforeach
                            <tr class="bg-light rounded">
                                <td class="py-2 ps-2 fw-bolder text-dark fs-15">مجموع کل قابل پرداخت ترانزیت:</td>
                                <td class="py-2 pe-2 text-end fw-bolder text-primary fs-17">
                                    {{ to_fa($bill->transit?->totalPrice() ?? $bill->transitTotalPrice()) }} <span class="fs-12 fw-normal text-muted">ریال</span>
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

        {{-- جدول ۴: خلاصه و مجمع هزینه‌های صورتحساب برق (مستقیماً از پراپرتی‌های BillResult) --}}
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
                            <span class="fw-bolder text-dark fs-15">{{ to_fa($bill->niabatPrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۲. مابه‌التفاوت اجرای مقررات:</span>
                            <span class="fw-bolder text-dark fs-15">{{ to_fa($bill->differencePrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۳. آبونمان:</span>
                            <span class="fw-bolder text-dark fs-15">{{ to_fa($bill->abonmanPrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۴. عوارض برق (۱۰٪):</span>
                            <span class="fw-bolder text-dark fs-15">{{ to_fa($bill->chargePrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۵. تجاوز از قدرت (دیماند):</span>
                            <span class="fw-bolder fs-15 {{ $bill->abuseOfPowerPrice > 0 ? 'text-danger' : 'text-dark' }}">
                                {{ to_fa($bill->abuseOfPowerPrice) }}
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۶. ماده ۱۶ قانون جهش تولید (تجدیدپذیر):</span>
                            <span class="fw-bolder text-dark fs-15">{{ to_fa($bill->renewablePrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۷. سوخت نیروگاهی (تبصره ۱۴):</span>
                            <span class="fw-bolder text-dark fs-15">{{ to_fa($bill->powerPlantFuelPrice) }}</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۸. بهای توان راکتیو:</span>
                            <span class="fw-bolder fs-15 {{ $bill->reactivePrice > 0 ? 'text-danger' : 'text-dark' }}">
                                {{ to_fa($bill->reactivePrice) }}
                            </span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                            <span class="text-muted fw-semibold">۹. مالیات بر ارزش افزوده (۱۰٪):</span>
                            <span class="fw-bolder text-dark fs-15">{{ to_fa($bill->taxPrice) }}</span>
                        </li>

                        @php $unUsedDeduction = (float) $bill->unUsedPurchaseDeduction; @endphp
                        @if($unUsedDeduction > 0)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                                <span class="text-success fw-bold">۱۰. بستانکاری بازخرید عدم مصرف:</span>
                                <span class="fw-bolder text-success fs-15">-{{ to_fa($unUsedDeduction) }}</span>
                            </li>
                        @endif

                        <li class="list-group-item d-flex justify-content-between align-items-center px-2 py-2 border-0 border-top mt-1 pt-2 bg-light rounded">
                            <span class="fw-bolder text-dark fs-15">صورتحساب دوره جاری:</span>
                            <span class="fw-bolder fs-16 text-dark">{{ to_fa($bill->currentPeriodTotal()) }}</span>
                        </li>

                        @if($bill->debt != 0)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                                <span class="text-muted fw-semibold">مانده بدهی قبلی:</span>
                                <span class="fw-bolder fs-15 {{ $bill->debt > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ to_fa($bill->debt) }}
                                </span>
                            </li>
                        @endif

                        @if($bill->adjustment != 0)
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0">
                                <span class="text-muted fw-semibold">تعدیلات دوره:</span>
                                <span class="fw-bolder text-dark fs-15">{{ to_fa($bill->adjustment) }}</span>
                            </li>
                        @endif

                        @foreach(collect($bill->consum->extra_items ?? [])->where('bill_type', $bill->isUnifiedBill() ? 'unified' : 'energy') as $extra)
                            <li class="list-group-item d-flex justify-content-between"><span>{{ $extra['title'] }}</span><bdi>{{ to_fa($extra['amount']) }}</bdi></li>
                        @endforeach
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2 border-0 border-top mt-2 pt-2">
                            <span class="fw-bolder text-dark fs-16">مبلغ کل قابل پرداخت:</span>
                            <span class="fw-bolder fs-20 text-success">
                                {{ to_fa($bill->totalPrice()) }}
                                <span class="fs-13 fw-normal text-muted">ریال</span>
                            </span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

</div>
