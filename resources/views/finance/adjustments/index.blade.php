@extends('layouts.master')

@php
    $selectedCustomerId = request('customer_id', $selectedCustomer->id ?? null);
    $selectedAccount    = $accountType ?? request('account_type', 'energy');

    // تابع کمکی تبدیل ارقام به فارسی با جداکننده سه‌رقمی (مطابق استاندارد ارسان)
    $toFa = function ($number, $decimals = 0) {
        if ($number === null || $number === '') return '—';
        if (!is_numeric($number)) {
            $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
            $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
            return str_replace($en, $fa, (string) $number);
        }
        $formatted = number_format((float) $number, $decimals, '.', ',');
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, $formatted);
    };

    // تابع کمکی نمایش تاریخ به شمسی با ارقام فارسی
    $toJalali = function ($date) use ($toFa) {
        if (!$date) return '—';
        try {
            $carbon = $date instanceof \Carbon\Carbon ? $date : \Carbon\Carbon::parse($date);
            if (class_exists(\Morilog\Jalali\Jalalian::class)) {
                return $toFa(\Morilog\Jalali\Jalalian::fromCarbon($carbon)->format('Y/m/d'));
            }
            if (class_exists(\Hekmatinasser\Verta\Verta::class)) {
                return $toFa(\Hekmatinasser\Verta\Verta::instance($carbon)->format('Y/m/d'));
            }
            return $toFa($carbon->format('Y-m-d'));
        } catch (\Throwable $e) {
            return $toFa((string) $date);
        }
    };

    // تابع کمکی تاریخ شمسی با ارقام انگلیسی جهت پر کردن فرم‌ها و مودال‌های ویرایش
    $toJalaliInput = function ($date) {
        if (!$date) return '';
        try {
            $carbon = $date instanceof \Carbon\Carbon ? $date : \Carbon\Carbon::parse($date);
            if (class_exists(\Morilog\Jalali\Jalalian::class)) {
                return \Morilog\Jalali\Jalalian::fromCarbon($carbon)->format('Y/m/d');
            }
            if (class_exists(\Hekmatinasser\Verta\Verta::class)) {
                return \Hekmatinasser\Verta\Verta::instance($carbon)->format('Y/m/d');
            }
            return $carbon->format('Y-m-d');
        } catch (\Throwable $e) {
            return '';
        }
    };

    $openEntriesCount  = $ledgerEntries->whereIn('status', ['open', 'partially_paid', 'credit'])->count();
    $latestDiscrepancy = $latestCalculation?->discrepancy_amount;
    $netDebtVal        = (float) $kpi['total_open_debt'];
    $nextBillVal       = (float) $kpi['next_bill_projected'];
@endphp

@section('title', 'مدیریت پرداخت‌ها و محاسبه تعدیل بهای برق')

@section('content')

    <div class="container-fluid py-4" dir="rtl">

        {{-- ۱. نوار فیلتر و ابزارها --}}
        <div class="card custom-card border-0 shadow-sm mb-4" style="border-right: 4px solid #143d2b !important;">
            <div class="card-body p-3">
                <form method="GET" action="{{ url()->current() }}" class="row g-2 align-items-end">
                    <div class="col-xl-3 col-md-4 col-12">
                        <label class="form-label fs-13 fw-semibold text-muted mb-1">انتخاب مشترک:</label>
                        <select name="customer_id" class="form-select form-select-sm searchable-select" onchange="this.form.submit()">
                            <option value="">-- انتخاب کنید --</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ (string)$selectedCustomerId === (string)$c->id ? 'selected' : '' }}>
                                    {{ $c->name }} (شناسه: {{ $toFa($c->bill_identifier ?? $c->code ?? $c->id) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-xl-3 col-md-4 col-12">
                        <label class="form-label fs-13 fw-semibold text-muted mb-1">سرفصل حساب (تفکیک دفتر کل):</label>
                        <select name="account_type" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="energy" {{ $selectedAccount === 'energy' ? 'selected' : '' }}>
                                حساب بهای انرژی مصرفی
                            </option>
                            <option value="transit" {{ $selectedAccount === 'transit' ? 'selected' : '' }}>
                                حساب هزینه ترانزیت (انتقال و توزیع)
                            </option>
                        </select>
                    </div>

                    <div class="col-xl-6 col-md-4 col-12">
                        @if($selectedCustomer)
                            <div class="d-flex flex-wrap justify-content-md-end justify-content-start align-items-center gap-2">
                                <button type="button"
                                        class="btn btn-sm text-white d-inline-flex align-items-center gap-1 shadow-sm"
                                        style="background-color: #143d2b;"
                                        onclick="switchToTab('#tab-payments')">
                                    <i class="ri-add-circle-line fs-15"></i>
                                    <span>ثبت پرداخت</span>
                                </button>

                                <button type="button"
                                        class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 shadow-sm"
                                        onclick="switchToTab('#tab-calculator')">
                                    <i class="ri-calculator-line fs-15"></i>
                                    <span>محاسبه تعدیل</span>
                                </button>

                                <button type="button"
                                        class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-sm"
                                        onclick="switchToTab('#tab-rules')">
                                    <i class="ri-settings-4-line fs-15"></i>
                                    <span>ضرایب ({{ $toFa($periodRules->count()) }})</span>
                                </button>

                                <a href="{{ route('finance.adjustments.print', ['customer_id' => $selectedCustomer->id, 'account_type' => $selectedAccount, 'period_code' => $latestCalculation?->period_code]) }}"
                                   target="_blank"
                                   class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1 shadow-sm">
                                    <i class="ri-printer-line fs-15"></i>
                                    <span>نسخه چاپی</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        {{-- پیام‌های وضعیت و خطاهای اعتبارسنجی --}}
        @if(session('success'))
            <div class="alert alert-success border-0 shadow-sm mb-4">
                <i class="ri-checkbox-circle-line me-2 align-middle"></i> {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger border-0 shadow-sm mb-4">
                <i class="ri-error-warning-line me-2 align-middle"></i> {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger border-0 shadow-sm mb-4">
                <strong class="d-block mb-1 fs-13"><i class="ri-error-warning-line me-1 align-middle"></i> خطا در اطلاعات ورودی:</strong>
                <ul class="mb-0 ps-3 fs-12">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($selectedCustomer)
            {{-- ۲. کارت‌های خلاصه مدیریتی (KPIs با ارقام درشت و فارسی) --}}
            <div class="row g-3 mb-4">
                {{-- مانده مشمول تعدیل --}}
                <div class="col-xl-3 col-md-6 col-12">
                    <div class="card custom-card border-0 shadow-sm h-100 border-start border-4 border-danger">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fs-13 fw-semibold d-block mb-1">
                                    مانده مشمول تعدیل ({{ $selectedAccount === 'energy' ? 'انرژی' : 'ترانزیت' }})
                                </span>
                                <h3 class="fw-bolder text-danger mb-0 fs-24">
                                    {{ $toFa($kpi['remaining_eligible']) }} <span class="fs-12 fw-normal text-muted">ریال</span>
                                </h3>
                            </div>
                            <div class="avatar avatar-md bg-danger-subtle text-danger rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                <i class="ri-scales-3-line fs-24"></i>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- مانده غیرمشمول --}}
                <div class="col-xl-3 col-md-6 col-12">
                    <div class="card custom-card border-0 shadow-sm h-100 border-start border-4 border-secondary">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fs-13 fw-semibold d-block mb-1">مانده غیرمشمول (مالیات، عوارض و جرائم)</span>
                                <h3 class="fw-bolder text-dark mb-0 fs-24">
                                    {{ $toFa($kpi['remaining_non_eligible']) }} <span class="fs-12 fw-normal text-muted">ریال</span>
                                </h3>
                            </div>
                            <div class="avatar avatar-md bg-secondary-subtle text-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                <i class="ri-shield-check-line fs-24"></i>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- کل تراز باز دفتر کل --}}
                <div class="col-xl-3 col-md-6 col-12">
                    <div class="card custom-card border-0 shadow-sm h-100 border-start border-4 {{ $netDebtVal < 0 ? 'border-success' : 'border-primary' }}">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fs-13 fw-semibold d-block mb-1">تراز کل باز فعلی در دفتر کل</span>
                                <h3 class="fw-bolder {{ $netDebtVal < 0 ? 'text-success' : 'text-primary' }} mb-0 fs-24">
                                    {{ $toFa(abs($netDebtVal)) }}
                                    <span class="fs-12 fw-normal {{ $netDebtVal < 0 ? 'text-success' : 'text-muted' }}">
                                        ریال {{ $netDebtVal < 0 ? '(بستانکار)' : '' }}
                                    </span>
                                </h3>
                            </div>
                            <div class="avatar avatar-md {{ $netDebtVal < 0 ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' }} rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                <i class="ri-wallet-3-line fs-24"></i>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- تراز انتقالی به صورتحساب بعدی --}}
                <div class="col-xl-3 col-md-6 col-12">
                    <div class="card custom-card border-0 shadow-sm h-100 border-start border-4 {{ $nextBillVal < 0 ? 'border-success' : 'border-warning' }}">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted fs-13 fw-semibold d-block mb-1">تراز انتقالی به صورتحساب بعدی</span>
                                <h3 class="fw-bolder {{ $nextBillVal < 0 ? 'text-success' : 'text-dark' }} mb-0 fs-24">
                                    {{ $toFa(abs($nextBillVal)) }}
                                    <span class="fs-12 fw-normal {{ $nextBillVal < 0 ? 'text-success' : 'text-muted' }}">
                                        ریال {{ $nextBillVal < 0 ? '(بستانکار)' : '' }}
                                    </span>
                                </h3>
                            </div>
                            <div class="avatar avatar-md {{ $nextBillVal < 0 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }} rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                <i class="ri-file-list-3-line fs-24"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ۳. تب‌های ناوبری ماژول --}}
            <div class="card custom-card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-bottom p-2">
                    <ul class="nav nav-pills nav-fill gap-1 flex-wrap" id="adjustmentTab" role="tablist">
                        {{-- تب ۱: دفتر کل بدهی‌ها و ثبت صورتحساب --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active py-2 px-2 fs-13 fw-bold text-nowrap" id="tab-ledger-btn" data-bs-toggle="tab" data-bs-target="#tab-ledger" type="button" role="tab">
                                <i class="ri-book-open-line me-1 align-middle"></i> ۱. دفتر کل بدهی‌ها و صورتحساب‌ها
                                <span class="badge bg-primary-subtle text-primary fs-10 ms-1">{{ $toFa($openEntriesCount) }} باز</span>
                            </button>
                        </li>

                        {{-- تب ۲: ثبت و مدیریت پرداخت‌ها --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 px-2 fs-13 fw-bold text-nowrap" id="tab-payments-btn" data-bs-toggle="tab" data-bs-target="#tab-payments" type="button" role="tab">
                                <i class="ri-bank-card-line me-1 align-middle"></i> ۲. ثبت و مدیریت پرداخت‌ها
                                <span class="badge bg-success-subtle text-success fs-10 ms-1">{{ $toFa($payments->count()) }} فقره</span>
                            </button>
                        </li>

                        {{-- تب ۳: محاسبه‌گر تعدیل، مغایرت‌گیری و قبض بعدی --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 px-2 fs-13 fw-bold text-nowrap" id="tab-calculator-btn" data-bs-toggle="tab" data-bs-target="#tab-calculator" type="button" role="tab">
                                <i class="ri-calculator-line me-1 align-middle"></i> ۳. محاسبه تعدیل و بدهی قبض بعدی
                                @if($latestCalculation && $latestDiscrepancy !== null)
                                    <span class="badge {{ abs((float)$latestDiscrepancy) <= 10000 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} fs-10 ms-1">
                                        {{ abs((float)$latestDiscrepancy) <= 10000 ? 'منطبق' : 'مغایرت' }}
                                    </span>
                                @endif
                            </button>
                        </li>

                        {{-- تب ۴: تنظیمات ضرایب تعدیل به تفکیک دوره --}}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link py-2 px-2 fs-13 fw-bold text-nowrap" id="tab-rules-btn" data-bs-toggle="tab" data-bs-target="#tab-rules" type="button" role="tab">
                                <i class="ri-settings-4-line me-1 align-middle"></i> ۴. قوانین و ضرایب دوره‌ای
                                <span class="badge bg-secondary-subtle text-dark fs-10 ms-1">{{ $toFa($periodRules->count()) }} دوره</span>
                            </button>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- ۴. محتوای تب‌ها --}}
            <div class="tab-content" id="adjustmentTabContent">

                {{-- ========================================================================= --}}
                {{-- تب ۱: دفتر کل بدهی‌ها، اصلاحیه بستانکار و ثبت صورتحساب --}}
                {{-- ========================================================================= --}}
                <div class="tab-pane fade show active" id="tab-ledger" role="tabpanel">
                    <div class="row g-3 mb-4">
                        {{-- فرم ثبت صورتحساب، مانده افتتاحیه یا اصلاحیه بستانکار --}}
                        <div class="col-xl-5 col-12">
                            <div class="card custom-card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3">
                                    <h6 class="card-title mb-0 fw-bold fs-15" style="color: #4e342e;">
                                        <i class="ri-file-add-line align-middle me-1" style="color: #143d2b;"></i>
                                        ثبت سند در دفتر کل (صورتحساب / افتتاحیه / بستانکاری)
                                    </h6>
                                    <span class="text-muted fs-12">تفکیک خودکار پایه مشمول تعدیل از اقلام غیرمشمول یا ثبت اصلاحیه بستانکار ادوار</span>
                                </div>

                                <div class="card-body p-3">
                                    <form id="ledgerEntryForm"
                                          method="POST"
                                          action="{{ route('finance.adjustments.ledger.store', $selectedCustomer->id) }}"
                                          data-ledger-url="{{ route('finance.adjustments.ledger.store', $selectedCustomer->id) }}"
                                          data-credit-url="{{ route('finance.adjustments.credits.store', $selectedCustomer->id) }}">
                                        @csrf
                                        <input type="hidden" name="account_type" value="{{ $selectedAccount }}">

                                        <div class="row g-2">
                                            <div class="col-md-5">
                                                <label class="form-label fs-12 fw-semibold">کد دوره / سال <span class="text-danger">*</span></label>
                                                <input type="text" name="period_code" class="form-control form-control-sm" placeholder="مثال: 1405/08" required>
                                            </div>

                                            <div class="col-md-7">
                                                <label class="form-label fs-12 fw-semibold">نوع سند دفتر کل</label>
                                                <select id="entry-mode-select" class="form-select form-select-sm" onchange="toggleEntryMode(this.value)">
                                                    <option value="components">صورتحساب جدید (استخراج از اقلام قبض)</option>
                                                    <option value="direct">مانده افتتاحیه (ورود مستقیم مانده‌ها)</option>
                                                    <option value="credit">اصلاحیه بستانکار / کسر بدهی ادوار قبل</option>
                                                </select>
                                            </div>
                                        </div>

                                        {{-- تاریخ‌های مشترک برای صورتحساب و افتتاحیه --}}
                                        <div id="common-date-fields" class="row g-2 mt-1">
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">تاریخ شروع دوره <span class="text-danger">*</span></label>
                                                <input type="text" name="period_start_date" class="form-control form-control-sm jalali-datepicker date-req" placeholder="1405/03/01" required>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">تاریخ پایان دوره <span class="text-danger">*</span></label>
                                                <input type="text" name="period_end_date" class="form-control form-control-sm jalali-datepicker date-req" placeholder="1405/04/01" required>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">تاریخ صدور صورتحساب <span class="text-danger">*</span></label>
                                                <input type="text" name="issue_date" class="form-control form-control-sm jalali-datepicker date-req" placeholder="1405/04/13" required>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">مهلت پرداخت <span class="text-danger">*</span></label>
                                                <input type="text" name="due_date" class="form-control form-control-sm jalali-datepicker date-req" placeholder="1405/04/28" required>
                                            </div>
                                        </div>

                                        {{-- حالت الف: ورود اقلام قبض --}}
                                        <div id="mode-components-fields" class="row g-2 mt-1">
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">بهای برق دوره (P) <span class="text-danger">*</span></label>
                                                <input type="number" step="0.0001" name="period_power_cost" id="inp_power_cost" class="form-control form-control-sm ledger-calc-input" placeholder="ریال">
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">اصل معوقات ماده ۳ مانع‌زدایی</label>
                                                <input type="number" step="0.0001" name="article_3_principal" id="inp_art3_principal" class="form-control form-control-sm ledger-calc-input" value="0">
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">بهای صورتحساب دوره جاری <span class="text-danger">*</span></label>
                                                <input type="number" step="0.0001" name="current_invoice_total" id="inp_invoice_total" class="form-control form-control-sm ledger-calc-input" placeholder="شامل مالیات، تعدیل و ماده ۲۶">
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">مالیات و عوارض ماده ۳</label>
                                                <input type="number" step="0.0001" name="article_3_tax_duties" id="inp_art3_tax" class="form-control form-control-sm ledger-calc-input" value="0">
                                            </div>

                                            {{-- پیش‌نمایش زنده تفکیک مشمول و غیرمشمول --}}
                                            <div class="col-12 mt-2">
                                                <div class="p-2 rounded-3 fs-12" style="background: #f8fafc; border: 1px solid #e2e8f0; border-right: 3px solid #143d2b;">
                                                    <div class="d-flex justify-content-between mb-1">
                                                        <span class="text-muted">سهم مشمول تعدیل (بهای برق + اصل ماده ۳):</span>
                                                        <strong class="text-danger" id="preview-eligible">۰ ریال</strong>
                                                    </div>
                                                    <div class="d-flex justify-content-between">
                                                        <span class="text-muted">سهم غیرمشمول (مالیات، عوارض، تعدیل و جرایم):</span>
                                                        <strong class="text-dark" id="preview-non-eligible">۰ ریال</strong>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- حالت ب: ورود مستقیم مانده افتتاحیه --}}
                                        <div id="mode-direct-fields" class="row g-2 mt-1 d-none">
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">مانده افتتاحیه مشمول تعدیل <span class="text-danger">*</span></label>
                                                <input type="number" step="0.0001" name="eligible_amount" class="form-control form-control-sm" placeholder="ریال" disabled>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">مانده افتتاحیه غیرمشمول <span class="text-danger">*</span></label>
                                                <input type="number" step="0.0001" name="non_eligible_amount" class="form-control form-control-sm" placeholder="ریال" disabled>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fs-12 fw-semibold">تاریخ شروع شمول تعدیل (اختیاری)</label>
                                                <input type="text" name="eligible_from_date" class="form-control form-control-sm jalali-datepicker" placeholder="پیش‌فرض: فردای مهلت پرداخت" disabled>
                                            </div>
                                        </div>

                                        {{-- حالت ج: ثبت اصلاحیه بستانکار / کسر بدهی ادوار قبل --}}
                                        <div id="mode-credit-fields" class="row g-2 mt-1 d-none">
                                            <div class="col-12">
                                                <div class="alert alert-success border-0 fs-11 py-2 mb-1">
                                                    <i class="ri-refund-2-line me-1 align-middle"></i>
                                                    مبالغ واردشده به عنوان <strong>بستانکاری (منفی)</strong> از بدهی‌های باز ادوار قبل کسر و در تراز قبض بعدی لحاظ می‌شوند.
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">مبلغ بستانکاری مشمول (ریال)</label>
                                                <input type="number" step="0.0001" name="credit_eligible_amount" class="form-control form-control-sm" value="0" disabled>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">مبلغ بستانکاری غیرمشمول (ریال)</label>
                                                <input type="number" step="0.0001" name="credit_non_eligible_amount" class="form-control form-control-sm" value="0" disabled>
                                            </div>
                                            <div class="col-md-5">
                                                <label class="form-label fs-12 fw-semibold">تاریخ اعمال اصلاحیه <span class="text-danger">*</span></label>
                                                <input type="text" name="effective_date" class="form-control form-control-sm jalali-datepicker" placeholder="1405/09/10" disabled>
                                            </div>
                                            <div class="col-md-7">
                                                <label class="form-label fs-12 fw-semibold">شرح سند اصلاحیه</label>
                                                <input type="text" name="description" class="form-control form-control-sm" placeholder="مثال: اصلاحیه ادوار ۳ تا ۶" disabled>
                                            </div>
                                        </div>

                                        <div class="mt-3 d-grid">
                                            <button type="submit" id="ledgerSubmitBtn" class="btn btn-sm text-white fw-bold py-2" style="background-color: #143d2b;">
                                                <i class="ri-save-3-line me-1 align-middle"></i> ثبت در دفتر کل {{ $selectedAccount === 'energy' ? 'انرژی' : 'ترانزیت' }}
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        {{-- جدول ردیف‌های دفتر کل بدهی‌ها و بستانکاری‌ها --}}
                        <div class="col-xl-7 col-12">
                            <div class="card custom-card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-0 fw-bold fs-15" style="color: #4e342e;">
                                            <i class="ri-table-line align-middle me-1" style="color: #143d2b;"></i>
                                            دفتر کل صورتحساب‌ها و مانده‌های باز ({{ $selectedAccount === 'energy' ? 'حساب انرژی' : 'حساب ترانزیت' }})
                                        </h6>
                                        <span class="text-muted fs-12">با ویرایش یا حذف هر ردیف، تخصیص پرداخت‌ها و تعدیل ادوار به‌صورت خودکار بازمحاسبه می‌شود</span>
                                    </div>
                                </div>

                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0 fs-12 text-center">
                                            <thead class="table-light">
                                            <tr>
                                                <th>دوره</th>
                                                <th>تاریخ‌های مبنا</th>
                                                <th>مبلغ اولیه مشمول</th>
                                                <th>مانده مشمول فعلی</th>
                                                <th>مانده غیرمشمول فعلی</th>
                                                <th>وضعیت</th>
                                                <th>عملیات</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @forelse($ledgerEntries as $entry)
                                                @php
                                                    $isOpeningRow = $entry->entry_type === 'opening_balance' || str_contains((string) $entry->period_code, '-op');
                                                    $isCreditRow  = $entry->entry_type === 'credit_adjustment';
                                                    $resolvedType = $isCreditRow ? 'credit_adjustment' : ($isOpeningRow ? 'opening_balance' : 'invoice');
                                                    $cleanRowCode = str_replace(['-op', '-adj'], '', (string) $entry->period_code);
                                                    $initElig     = (float) $entry->initial_eligible_amount;
                                                    $remElig      = (float) $entry->remaining_eligible_amount;
                                                    $remNonElig   = (float) $entry->remaining_non_eligible_amount;
                                                @endphp
                                                <tr>
                                                    <td class="fw-bold text-dark">
                                                        {{ $toFa($cleanRowCode) }}
                                                        @if($isCreditRow)
                                                            <div><span class="badge bg-success-subtle text-success fs-10">اصلاحیه بستانکار</span></div>
                                                        @elseif($isOpeningRow)
                                                            <div><span class="badge bg-warning-subtle text-warning fs-10">افتتاحیه</span></div>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($isCreditRow)
                                                            <div class="text-success fw-semibold">اعمال: {{ $toJalali($entry->issue_date) }}</div>
                                                            @if($entry->description)
                                                                <div class="text-muted fs-10">{{ \Illuminate\Support\Str::limit($entry->description, 26) }}</div>
                                                            @endif
                                                        @else
                                                            <div class="text-muted">مهلت: {{ $toJalali($entry->due_date) }}</div>
                                                            <div class="text-danger fw-semibold">شمول: {{ $toJalali($entry->eligible_from_date) }}</div>
                                                        @endif
                                                    </td>
                                                    <td class="{{ $initElig < 0 ? 'text-success fw-semibold' : '' }}">
                                                        {{ $toFa(abs($initElig)) }}
                                                        @if($initElig < 0) <span class="fs-10 text-success">(بستانکار)</span> @endif
                                                    </td>
                                                    <td class="fw-bold {{ $remElig < 0 ? 'text-success' : 'text-danger' }}">
                                                        {{ $toFa(abs($remElig), abs($remElig - round($remElig)) > 0.0001 ? 2 : 0) }}
                                                        @if($remElig < 0) <span class="fs-10">(بستانکار)</span> @endif
                                                    </td>
                                                    <td class="{{ $remNonElig < 0 ? 'text-success fw-semibold' : 'text-dark' }}">
                                                        {{ $toFa(abs($remNonElig), abs($remNonElig - round($remNonElig)) > 0.0001 ? 2 : 0) }}
                                                        @if($remNonElig < 0) <span class="fs-10">(بستانکار)</span> @endif
                                                    </td>
                                                    <td>
                                                        @if($entry->status === 'credit')
                                                            <span class="badge bg-success-subtle text-success">بستانکار باز</span>
                                                        @elseif($entry->status === 'settled')
                                                            <span class="badge bg-secondary-subtle text-secondary">تسویه‌شده</span>
                                                        @elseif($entry->status === 'partially_paid')
                                                            <span class="badge bg-warning-subtle text-warning">تسویه جزئی</span>
                                                        @else
                                                            <span class="badge bg-danger-subtle text-danger">باز</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="d-inline-flex gap-1">
                                                            {{-- دکمه ویرایش ردیف دفتر کل --}}
                                                            <button type="button"
                                                                    class="btn btn-outline-warning btn-xs py-1 px-2"
                                                                    onclick="openEditLedgerModal(this)"
                                                                    data-update-url="{{ route('finance.adjustments.ledger.update', $entry->id) }}"
                                                                    data-entry-type="{{ $resolvedType }}"
                                                                    data-period-code="{{ $entry->period_code }}"
                                                                    data-period-start="{{ $toJalaliInput($entry->period_start_date) }}"
                                                                    data-period-end="{{ $toJalaliInput($entry->period_end_date) }}"
                                                                    data-issue-date="{{ $toJalaliInput($entry->issue_date) }}"
                                                                    data-due-date="{{ $toJalaliInput($entry->due_date) }}"
                                                                    data-eligible-from="{{ $toJalaliInput($entry->eligible_from_date) }}"
                                                                    data-initial-eligible="{{ abs((float) $entry->initial_eligible_amount) }}"
                                                                    data-initial-non-eligible="{{ abs((float) $entry->initial_non_eligible_amount) }}"
                                                                    data-description="{{ $entry->description ?? '' }}"
                                                                    title="ویرایش ردیف دفتر کل">
                                                                <i class="ri-edit-line"></i>
                                                            </button>

                                                            {{-- دکمه حذف ردیف دفتر کل --}}
                                                            <form method="POST"
                                                                  action="{{ route('finance.adjustments.ledger.destroy', $entry->id) }}"
                                                                  onsubmit="return confirm('آیا از حذف این سند از دفتر کل و بازمحاسبه زنجیره اطمینان دارید؟');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-outline-danger btn-xs py-1 px-2" title="حذف ردیف دفتر کل">
                                                                    <i class="ri-delete-bin-line"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="7" class="py-4 text-muted">
                                                        هنوز بدهی یا صورتحسابی در دفتر کل این سرفصل ثبت نشده است.
                                                    </td>
                                                </tr>
                                            @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ========================================================================= --}}
                {{-- تب ۲: ثبت و مدیریت پرداخت‌ها (تسهیم نسبی، کسر مستقیم و ویرایش) --}}
                {{-- ========================================================================= --}}
                <div class="tab-pane fade" id="tab-payments" role="tabpanel">
                    <div class="row g-3 mb-4">
                        {{-- فرم ثبت واریزی --}}
                        <div class="col-xl-4 col-12">
                            <div class="card custom-card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3">
                                    <h6 class="card-title mb-0 fw-bold fs-15" style="color: #4e342e;">
                                        <i class="ri-secure-payment-line align-middle me-1" style="color: #143d2b;"></i>
                                        ثبت فیش پرداختی / تهاتر
                                    </h6>
                                    <span class="text-muted fs-12">پشتیبانی از تسهیم نسبی (Pro-Rata) و کسر مستقیم از اصل بدهی مشمول</span>
                                </div>

                                <div class="card-body p-3">
                                    <form method="POST" action="{{ route('finance.adjustments.payments.store', $selectedCustomer->id) }}">
                                        @csrf

                                        <div class="mb-2">
                                            <label class="form-label fs-12 fw-semibold">سرفصل واریز <span class="text-danger">*</span></label>
                                            <select name="account_type" class="form-select form-select-sm" required>
                                                <option value="energy" {{ $selectedAccount === 'energy' ? 'selected' : '' }}>حساب بهای انرژی</option>
                                                <option value="transit" {{ $selectedAccount === 'transit' ? 'selected' : '' }}>حساب هزینه ترانزیت</option>
                                                <option value="combined">قبض واحد (تسهیم مشترک بین انرژی و ترانزیت)</option>
                                            </select>
                                        </div>

                                        <div class="mb-2">
                                            <label class="form-label fs-12 fw-semibold">روش تسویه <span class="text-danger">*</span></label>
                                            <select name="payment_method" class="form-select form-select-sm" required>
                                                <option value="cash_bank">واریز نقدی / بانکی</option>
                                                <option value="commodity_offset">تهاتر با کالای تولیدی (تبصره ۶)</option>
                                                <option value="tax_office_collection">وصول از طریق سازمان امور مالیاتی (تبصره ۷)</option>
                                            </select>
                                        </div>

                                        <div class="mb-2">
                                            <label class="form-label fs-12 fw-semibold">نحوه تخصیص مبلغ به بدهی‌ها <span class="text-danger">*</span></label>
                                            <select name="allocation_mode" class="form-select form-select-sm" required>
                                                <option value="pro_rata">تسهیم نسبی (Pro-Rata) بین مشمول و غیرمشمول</option>
                                                <option value="direct_eligible">کسر مستقیم از اصل بدهی مشمول (تهاتر مالیاتی / اجراییه)</option>
                                            </select>
                                        </div>

                                        <div class="row g-2 mb-2">
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">تاریخ فیش / احراز <span class="text-danger">*</span></label>
                                                <input type="text" name="payment_date" class="form-control form-control-sm jalali-datepicker" placeholder="1405/03/09" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">تاریخ مؤثر در تعدیل</label>
                                                <input type="text" name="effective_date" class="form-control form-control-sm jalali-datepicker" placeholder="پیش‌فرض: همان تاریخ">
                                            </div>
                                        </div>

                                        <div class="mb-2">
                                            <label class="form-label fs-12 fw-semibold">مبلغ واریزی (ریال) <span class="text-danger">*</span></label>
                                            <input type="number" step="0.0001" name="amount" class="form-control form-control-sm" placeholder="مثال: 867637000000" required>
                                        </div>

                                        <div class="mb-2">
                                            <label class="form-label fs-12 fw-semibold">شماره پیگیری / سند تهاتر</label>
                                            <input type="text" name="tracking_code" class="form-control form-control-sm" placeholder="اختیاری">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fs-12 fw-semibold">توضیحات</label>
                                            <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="شرح سند واریزی یا نامه احراز..."></textarea>
                                        </div>

                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-sm text-white fw-bold py-2" style="background-color: #143d2b;">
                                                <i class="ri-check-double-line me-1 align-middle"></i> ثبت پرداخت و اعمال روی بدهی‌ها
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        {{-- جدول تاریخچه پرداخت‌ها و ریز تسهیم --}}
                        <div class="col-xl-8 col-12">
                            <div class="card custom-card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3">
                                    <h6 class="card-title mb-0 fw-bold fs-15" style="color: #4e342e;">
                                        <i class="ri-history-line align-middle me-1" style="color: #143d2b;"></i>
                                        سوابق پرداخت‌ها و نحوه تخصیص روی بدهی‌ها
                                    </h6>
                                    <span class="text-muted fs-12">با ویرایش یا حذف هر پرداخت، مانده تمام صورتحساب‌های دفتر کل و تعدیل‌ها به‌صورت خودکار بازمحاسبه می‌شوند</span>
                                </div>

                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0 fs-12 text-center">
                                            <thead class="table-light">
                                            <tr>
                                                <th>تاریخ مؤثر</th>
                                                <th>نوع تسویه و تخصیص</th>
                                                <th>مبلغ کل واریزی (ریال)</th>
                                                <th>کسر از اصل مشمول</th>
                                                <th>کسر از غیرمشمول</th>
                                                <th>عملیات</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @forelse($payments as $pay)
                                                @php
                                                    $sumAllocEligible = $pay->allocations->sum('allocated_to_eligible');
                                                    $sumAllocNonEligible = $pay->allocations->sum('allocated_to_non_eligible');
                                                    $methodLabel = match($pay->payment_method) {
                                                        'commodity_offset' => 'تهاتر کالا',
                                                        'tax_office_collection' => 'وصول مالیاتی',
                                                        default => 'نقدی / بانکی',
                                                    };
                                                    $isDirect = ($pay->allocation_mode ?? 'pro_rata') === 'direct_eligible';
                                                @endphp
                                                <tr>
                                                    <td class="fw-bold">{{ $toJalali($pay->effective_date) }}</td>
                                                    <td>
                                                        <span class="badge bg-info-subtle text-info">{{ $methodLabel }}</span>
                                                        @if($isDirect)
                                                            <span class="badge bg-warning-subtle text-warning">کسر مستقیم مشمول</span>
                                                        @endif
                                                        @if($pay->tracking_code)
                                                            <div class="text-muted fs-10 mt-1">{{ $pay->tracking_code }}</div>
                                                        @endif
                                                    </td>
                                                    <td class="fw-bold text-success">{{ $toFa($pay->amount) }}</td>
                                                    <td class="text-primary fw-semibold">{{ $toFa($sumAllocEligible, 2) }}</td>
                                                    <td class="text-muted">{{ $toFa($sumAllocNonEligible, 2) }}</td>
                                                    <td>
                                                        <div class="d-inline-flex gap-1">
                                                            {{-- دکمه مشاهده ریز تسهیم --}}
                                                            <button type="button"
                                                                    class="btn btn-outline-primary btn-xs py-1 px-2"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#allocModal-{{ $pay->id }}"
                                                                    title="مشاهده ریز تخصیص روی قبوض">
                                                                <i class="ri-eye-line"></i>
                                                            </button>

                                                            {{-- دکمه ویرایش پرداخت --}}
                                                            <button type="button"
                                                                    class="btn btn-outline-warning btn-xs py-1 px-2"
                                                                    onclick="openEditPaymentModal(this)"
                                                                    data-update-url="{{ route('finance.adjustments.payments.update', $pay->id) }}"
                                                                    data-account-type="{{ $pay->account_type }}"
                                                                    data-payment-method="{{ $pay->payment_method }}"
                                                                    data-allocation-mode="{{ $pay->allocation_mode ?? 'pro_rata' }}"
                                                                    data-payment-date="{{ $toJalaliInput($pay->payment_date) }}"
                                                                    data-effective-date="{{ $toJalaliInput($pay->effective_date) }}"
                                                                    data-amount="{{ (float) $pay->amount }}"
                                                                    data-tracking-code="{{ $pay->tracking_code ?? '' }}"
                                                                    data-description="{{ $pay->description ?? '' }}"
                                                                    title="ویرایش پرداخت">
                                                                <i class="ri-edit-line"></i>
                                                            </button>

                                                            {{-- دکمه حذف پرداخت --}}
                                                            <form method="POST"
                                                                  action="{{ route('finance.adjustments.payments.destroy', $pay->id) }}"
                                                                  onsubmit="return confirm('آیا از حذف این پرداخت و بازمحاسبه مانده بدهی‌ها اطمینان دارید؟');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-outline-danger btn-xs py-1 px-2" title="حذف و بازمحاسبه">
                                                                    <i class="ri-delete-bin-line"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="py-4 text-muted">
                                                        هنوز پرداختی برای این مشترک در این سرفصل ثبت نشده است.
                                                    </td>
                                                </tr>
                                            @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ========================================================================= --}}
                {{-- تب ۳: محاسبه‌گر تعدیل دوره، مغایرت‌گیری و بدهی صورتحساب بعدی --}}
                {{-- ========================================================================= --}}
                <div class="tab-pane fade" id="tab-calculator" role="tabpanel">
                    <div class="row g-3 mb-4">
                        {{-- فرم اجرای محاسبه دوره --}}
                        <div class="col-xl-4 col-12">
                            <div class="card custom-card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3">
                                    <h6 class="card-title mb-0 fw-bold fs-15" style="color: #4e342e;">
                                        <i class="ri-calculator-line align-middle me-1" style="color: #143d2b;"></i>
                                        محاسبه تعدیل و پیش‌بینی قبض بعدی
                                    </h6>
                                    <span class="text-muted fs-12">محاسبه روز-ریال با شکست بازه در تاریخ واریزی‌ها و ضریب اختصاصی دوره</span>
                                </div>

                                <div class="card-body p-3">
                                    <form method="POST" action="{{ route('finance.adjustments.calculate', $selectedCustomer->id) }}">
                                        @csrf
                                        <input type="hidden" name="account_type" value="{{ $selectedAccount }}">

                                        <div class="row g-2 mb-2">
                                            <div class="col-md-7">
                                                <label class="form-label fs-12 fw-semibold">کد دوره صورتحساب <span class="text-danger">*</span></label>
                                                <input type="text" name="period_code" id="calc_period_code" class="form-control form-control-sm"
                                                       placeholder="مثال: 1405/08" oninput="syncDivisorForPeriod(this.value)" required>
                                            </div>
                                            <div class="col-md-5">
                                                <label class="form-label fs-12 fw-semibold">ضریب تعدیل دوره <span class="text-danger">*</span></label>
                                                <input type="number" name="divisor" id="calc_divisor" class="form-control form-control-sm fw-bold text-primary"
                                                       value="{{ $activeRule->divisor ?? 800 }}" min="1" required>
                                            </div>
                                        </div>

                                        <div class="row g-2 mb-2">
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">شروع بازه محاسبه <span class="text-danger">*</span></label>
                                                <input type="text" name="period_start_date" class="form-control form-control-sm jalali-datepicker" placeholder="1405/08/01" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-semibold">پایان بازه محاسبه <span class="text-danger">*</span></label>
                                                <input type="text" name="period_end_date" class="form-control form-control-sm jalali-datepicker" placeholder="1405/09/01" required>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fs-12 fw-semibold">مبلغ تعدیل دیرکرد قبض رسمی (اختیاری - جهت مغایرت‌گیری)</label>
                                            <input type="number" step="1" name="official_bill_adjustment" class="form-control form-control-sm" placeholder="فقط عدد ردیف تعدیل بهای برق">
                                        </div>

                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-sm text-white fw-bold py-2" style="background-color: #143d2b;">
                                                <i class="ri-play-circle-line me-1 align-middle"></i> اجرای محاسبه تعدیل و بدهی قبض بعدی
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        {{-- کارت صورت‌وضعیت بدهی انتقالی، ریز محاسبات و تحلیل علت مغایرت --}}
                        <div class="col-xl-8 col-12">
                            @if($latestCalculation)
                                @php
                                    $calcNextTotal    = (float) $latestCalculation->next_bill_total_carried_forward;
                                    $calcNextEligible = (float) bcadd((string)$latestCalculation->next_bill_overdue_eligible, (string)$latestCalculation->next_bill_unmatured_eligible, 0);
                                    $narrative        = $latestExplanation['narrative'] ?? [];
                                    $analysis         = $latestExplanation['discrepancy_analysis'] ?? [];
                                @endphp
                                <div class="card custom-card border-0 shadow-sm h-100">
                                    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div>
                                            <h6 class="card-title mb-0 fw-bold fs-15" style="color: #4e342e;">
                                                <i class="ri-file-chart-line align-middle me-1 text-primary"></i>
                                                نتیجه آخرین محاسبه (دوره {{ $toFa($latestCalculation->period_code) }}) و تراز صورتحساب بعدی
                                            </h6>
                                            <span class="text-muted fs-12">مبنای محاسبه: تقسیم روز-ریال بر ضریب {{ $toFa($latestCalculation->divisor_used) }}</span>
                                        </div>

                                        @if($latestCalculation->discrepancy_amount !== null)
                                            @if(abs((float) $latestCalculation->discrepancy_amount) <= 10000)
                                                <span class="badge bg-success-subtle text-success fs-12 px-3 py-2">
                                                    <i class="ri-checkbox-circle-line me-1"></i> تطابق کامل با قبض (مغایرت: {{ $toFa($latestCalculation->discrepancy_amount) }} ریال)
                                                </span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger fs-12 px-3 py-2">
                                                    <i class="ri-error-warning-line me-1"></i> مغایرت: {{ $toFa($latestCalculation->discrepancy_amount) }} ریال
                                                </span>
                                            @endif
                                        @endif
                                    </div>

                                    <div class="card-body p-3">
                                        <div class="row g-3 mb-3">
                                            <div class="col-md-4">
                                                <div class="p-3 rounded-3 h-100" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                                                    <span class="text-muted fs-12 d-block mb-1">تعدیل محاسبه‌شده دوره (Q):</span>
                                                    <strong class="fs-18 text-success">{{ $toFa($latestCalculation->calculated_adjustment) }} ریال</strong>
                                                    <div class="fs-11 text-muted mt-1">
                                                        عوارض ۱۰٪: {{ $toFa($latestCalculation->adjustment_duties) }} | مالیات ۱۰٪: {{ $toFa($latestCalculation->adjustment_vat) }}
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-4">
                                                <div class="p-3 rounded-3 h-100" style="background: #fffbeb; border: 1px solid #fde68a;">
                                                    <span class="text-muted fs-12 d-block mb-1">پایه مشمول انتقالی به دوره بعد:</span>
                                                    <strong class="fs-16 text-dark d-block">
                                                        {{ $toFa(abs($calcNextEligible)) }} ریال {{ $calcNextEligible < 0 ? '(بستانکار)' : '' }}
                                                    </strong>
                                                    <div class="fs-11 text-muted mt-1">
                                                        سررسیدگذشته (L): {{ $toFa($latestCalculation->next_bill_overdue_eligible) }}
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-4">
                                                <div class="p-3 rounded-3 h-100" style="background: {{ $calcNextTotal < 0 ? '#f0fdf4' : '#fef2f2' }}; border: 1px solid {{ $calcNextTotal < 0 ? '#bbf7d0' : '#fecaca' }};">
                                                    <span class="text-muted fs-12 d-block mb-1">تراز انتقالی به صورتحساب بعدی:</span>
                                                    <strong class="fs-18 {{ $calcNextTotal < 0 ? 'text-success' : 'text-danger' }}">
                                                        {{ $toFa(abs($calcNextTotal)) }} ریال {{ $calcNextTotal < 0 ? '(بستانکار)' : '' }}
                                                    </strong>
                                                    <div class="fs-11 text-muted mt-1">
                                                        شامل اصل مانده + تعدیل دوره و مالیاتش
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- ریز گام‌به‌گام فرمول --}}
                                        <div class="rounded-3 overflow-hidden" style="border: 1px solid #d1fae5; background: #ffffff;">
                                            <div class="px-3 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2"
                                                 style="background: linear-gradient(90deg, #f0fdf4 0%, #ecfdf5 100%); border-bottom: 1px solid #d1fae5; border-right: 4px solid #143d2b;">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white"
                                                          style="width: 28px; height: 28px; background-color: #143d2b;">
                                                        <i class="ri-calculator-line fs-15"></i>
                                                    </span>
                                                    <div>
                                                        <strong class="fs-13 d-block" style="color: #143d2b;">
                                                            ریز محاسبات بازه‌های زمانی دوره {{ $toFa($latestCalculation->period_code) }}
                                                        </strong>
                                                        <span class="text-muted fs-11">
                                                            فرمول محاسبه: مجموع (مانده مشمول × تعداد روز) تقسیم بر ضریب {{ $toFa($latestCalculation->divisor_used) }}
                                                        </span>
                                                    </div>
                                                </div>

                                                <span class="badge bg-white text-dark border px-2 py-1 fs-11 shadow-xs">
                                                    تعداد بازه‌های محاسباتی: {{ $toFa(count($latestCalculation->calculation_steps ?? [])) }} بازه
                                                </span>
                                            </div>

                                            <div class="p-3">
                                                @foreach($latestCalculation->calculation_steps ?? [] as $step)
                                                    <div class="rounded-3 border {{ !$loop->last ? 'mb-3' : '' }} overflow-hidden" style="border-color: #e2e8f0 !important;">
                                                        <div class="px-3 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2"
                                                             style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                                            <div class="d-flex align-items-center gap-2 fs-12">
                                                                <span class="badge text-white px-2 py-1" style="background-color: #4e342e;">
                                                                    بازه {{ $toFa($step['interval_index']) }}
                                                                </span>
                                                                <span class="fw-bold text-dark">
                                                                    از تاریخ <span class="text-primary">{{ $toJalali($step['from']) }}</span>
                                                                    تا <span class="text-primary">{{ $toJalali($step['to']) }}</span>
                                                                </span>
                                                            </div>

                                                            <div class="d-flex align-items-center gap-2">
                                                                <span class="text-muted fs-11">تعدیل گرد شده این بازه:</span>
                                                                <span class="badge bg-primary-subtle text-primary fs-12 fw-bold px-3 py-1">
                                                                    {{ $toFa($step['adjustment']) }} ریال
                                                                </span>
                                                            </div>
                                                        </div>

                                                        <div class="table-responsive">
                                                            <table class="table table-sm table-hover align-middle mb-0 fs-12 text-center">
                                                                <thead style="background-color: #fcfcfd; color: #64748b;">
                                                                <tr>
                                                                    <th class="py-2 text-start ps-3" style="width: 24%;">دوره بدهی</th>
                                                                    <th class="py-2" style="width: 26%;">مانده مشمول (ریال)</th>
                                                                    <th class="py-2" style="width: 12%;">مدت شمول</th>
                                                                    <th class="py-2" style="width: 22%;">حاصل‌ضرب (روز-ریال)</th>
                                                                    <th class="py-2 text-end pe-3" style="width: 16%;">سهم تعدیل (÷ {{ $toFa($latestCalculation->divisor_used) }})</th>
                                                                </tr>
                                                                </thead>
                                                                <tbody>
                                                                @forelse($step['layers'] ?? [] as $layer)
                                                                    @php
                                                                        $rawBalance  = (float) $layer['eligible_balance'];
                                                                        $hasDecimals = abs($rawBalance - round($rawBalance)) > 0.00001;
                                                                        $isOpening   = str_contains((string) $layer['period_code'], '-op');
                                                                        $cleanPeriod = str_replace('-op', '', (string) $layer['period_code']);
                                                                        $layerShare  = bcdiv((string) $layer['day_rial'], (string) $latestCalculation->divisor_used, 0);
                                                                    @endphp
                                                                    <tr>
                                                                        <td class="text-start ps-3 fw-semibold text-dark">
                                                                            @if($isOpening)
                                                                                <span>دوره {{ $toFa($cleanPeriod) }}</span>
                                                                                <span class="badge bg-warning-subtle text-warning fs-10 ms-1">مانده افتتاحیه</span>
                                                                            @else
                                                                                <span>بدهی دوره {{ $toFa($cleanPeriod) }}</span>
                                                                            @endif
                                                                        </td>
                                                                        <td class="fw-bold text-dark" dir="ltr">
                                                                            {{ $toFa($rawBalance, $hasDecimals ? 4 : 0) }}
                                                                        </td>
                                                                        <td>
                                                                            <span class="badge bg-secondary-subtle text-dark fw-semibold px-2">
                                                                                {{ $toFa($layer['days']) }} روز
                                                                            </span>
                                                                        </td>
                                                                        <td class="text-muted" dir="ltr">
                                                                            {{ $toFa($layer['day_rial'], 0) }}
                                                                        </td>
                                                                        <td class="text-end pe-3 fw-semibold text-primary" dir="ltr">
                                                                            {{ $toFa($layerShare) }}
                                                                        </td>
                                                                    </tr>
                                                                @empty
                                                                    <tr>
                                                                        <td colspan="5" class="py-3 text-muted">
                                                                            بدهی سررسیدگذشته مشمول تعدیل در این بازه وجود نداشته است (تعدیل صفر).
                                                                        </td>
                                                                    </tr>
                                                                @endforelse
                                                                </tbody>
                                                                @if(!empty($step['layers']))
                                                                    @php
                                                                        $sumLayerBalance = collect($step['layers'])->reduce(
                                                                            fn($carry, $item) => bcadd($carry, (string) $item['eligible_balance'], 4),
                                                                            '0.0000'
                                                                        );
                                                                        $sumLayerDayRial = collect($step['layers'])->reduce(
                                                                            fn($carry, $item) => bcadd($carry, (string) $item['day_rial'], 4),
                                                                            '0.0000'
                                                                        );
                                                                        $sumBalFloat  = (float) $sumLayerBalance;
                                                                        $sumHasDec    = abs($sumBalFloat - round($sumBalFloat)) > 0.00001;
                                                                        $intervalDays = (\Carbon\Carbon::parse($step['from'])->diffInDays(\Carbon\Carbon::parse($step['to']))) + 1;
                                                                    @endphp
                                                                    <tfoot style="background-color: #f0fdf4; border-top: 2px solid #bbf7d0;">
                                                                    <tr class="fw-bold">
                                                                        <td class="text-start ps-3" style="color: #143d2b;">جمع کل بازه {{ $toFa($step['interval_index']) }}</td>
                                                                        <td style="color: #143d2b;" dir="ltr">{{ $toFa($sumBalFloat, $sumHasDec ? 4 : 0) }}</td>
                                                                        <td><span class="badge bg-success-subtle text-success fw-bold px-2">{{ $toFa($intervalDays) }} روز</span></td>
                                                                        <td class="text-dark" dir="ltr">{{ $toFa($sumLayerDayRial, 0) }}</td>
                                                                        <td class="text-end pe-3 text-success" dir="ltr">{{ $toFa($step['adjustment']) }}</td>
                                                                    </tr>
                                                                    </tfoot>
                                                                @endif
                                                            </table>
                                                        </div>
                                                    </div>
                                                @endforeach

                                                <div class="mt-3 px-3 py-2 rounded-3 d-flex flex-wrap justify-content-between align-items-center"
                                                     style="background-color: #143d2b; color: #ffffff;">
                                                    <span class="fs-12 fw-semibold">
                                                        <i class="ri-checkbox-circle-line me-1 align-middle text-warning"></i>
                                                        جمع کل تعدیل محاسبه‌شده دوره {{ $toFa($latestCalculation->period_code) }}:
                                                    </span>
                                                    <span class="fs-15 fw-bolder text-warning">
                                                        {{ $toFa($latestCalculation->calculated_adjustment) }} ریال
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- بخش روایت متنی نحوه محاسبه (مشابه برگ راهنمای صورتحساب) --}}
                                        @if(!empty($narrative['narrative_lines']))
                                            <div class="mt-3 p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-right: 4px solid #4e342e;">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <strong class="fs-13" style="color: #4e342e;">
                                                        <i class="ri-file-text-line me-1 align-middle" style="color: #143d2b;"></i>
                                                        شرح تحلیلی نحوه محاسبه تعدیل دوره {{ $toFa($latestCalculation->period_code) }}
                                                    </strong>
                                                    <span class="badge bg-secondary-subtle text-dark fs-11">
                                                        ضریب دوره: {{ $toFa($latestCalculation->divisor_used) }}
                                                    </span>
                                                </div>

                                                <ul class="mb-2 pe-3 fs-12 text-dark">
                                                    @foreach($narrative['narrative_lines'] as $line)
                                                        <li class="mb-1">{{ $toFa($line) }}</li>
                                                    @endforeach
                                                </ul>

                                                @if(!empty($narrative['summary_formula']))
                                                    <div class="px-3 py-2 rounded-2 text-center fw-bold fs-12"
                                                         style="background-color: #ffffff; border: 1px dashed #cbd5e1; color: #143d2b;"
                                                         dir="ltr">
                                                        {{ $toFa($narrative['summary_formula']) }}
                                                    </div>
                                                @endif
                                            </div>
                                        @endif

                                        {{-- بخش تحلیل سیستمی علت مغایرت با قبض رسمی --}}
                                        @if(!empty($analysis['reasons']))
                                            <div class="mt-3 p-3 rounded-3" style="background: #fffbeb; border: 1px solid #fde68a; border-right: 4px solid #d97706;">
                                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                                    <strong class="fs-13 text-dark">
                                                        <i class="ri-search-eye-line me-1 align-middle text-warning"></i>
                                                        تشخیص سیستمی علت مغایرت با صورتحساب رسمی
                                                    </strong>
                                                    <span class="badge bg-{{ $analysis['color'] ?? 'warning' }}-subtle text-{{ $analysis['color'] ?? 'warning' }} fs-11">
                                                        {{ $analysis['badge'] ?? 'بررسی مغایرت' }}
                                                    </span>
                                                </div>

                                                @foreach($analysis['reasons'] as $reason)
                                                    @php
                                                        $sev = $reason['severity'] ?? 'warning';
                                                        $iconClass = match($sev) {
                                                            'success' => 'ri-checkbox-circle-line',
                                                            'info'    => 'ri-information-line',
                                                            'danger'  => 'ri-error-warning-line',
                                                            default   => 'ri-alert-line',
                                                        };
                                                    @endphp
                                                    <div class="alert alert-{{ $sev }} border-0 py-2 px-3 {{ !$loop->last ? 'mb-2' : 'mb-0' }}">
                                                        <div class="fw-bold fs-12 mb-1">
                                                            <i class="{{ $iconClass }} me-1 align-middle"></i>
                                                            {{ $toFa($reason['title']) }}
                                                        </div>
                                                        <div class="fs-11 mb-0">{{ $toFa($reason['description']) }}</div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="card custom-card border-0 shadow-sm h-100">
                                    <div class="card-body text-center py-5 d-flex flex-column justify-content-center">
                                        <i class="ri-calculator-line fs-36 text-muted d-block mb-2"></i>
                                        <h6 class="fw-bold text-dark">هنوز محاسبه تعدیلی برای این سرفصل اجرا نشده است</h6>
                                        <p class="text-muted fs-13 mb-0">پس از ثبت بدهی و پرداخت‌ها، بازه دوره و ضریب همان دوره را در فرم سمت راست وارد کنید تا تعدیل و تراز قبض بعدی محاسبه شود.</p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- جدول تاریخچه محاسبات و مغایرت‌گیری ادوار --}}
                    @if($calculations->isNotEmpty())
                        <div class="card custom-card border-0 shadow-sm">
                            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                                <h6 class="card-title mb-0 fw-bold fs-15" style="color: #4e342e;">
                                    <i class="ri-file-list-2-line align-middle me-1" style="color: #143d2b;"></i>
                                    تاریخچه محاسبات تعدیل و وضعیت مغایرت‌گیری ادوار
                                </h6>
                                <span class="text-muted fs-12">برای مشاهده شرح متنی و علت دقیق مغایرت هر ماه، روی آیکون چشم همان ردیف کلیک کنید</span>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0 fs-12 text-center">
                                        <thead class="table-light">
                                        <tr>
                                            <th>دوره</th>
                                            <th>بازه زمانی</th>
                                            <th>ضریب دوره</th>
                                            <th>تعدیل محاسبه‌شده (Q)</th>
                                            <th>تعدیل قبض رسمی</th>
                                            <th>مغایرت</th>
                                            <th>تشخیص سیستمی علت مغایرت</th>
                                            <th>تراز انتقالی به قبض بعد</th>
                                            <th>جزئیات</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($calculations as $calc)
                                            @php
                                                $rowNextVal  = (float) $calc->next_bill_total_carried_forward;
                                                $rowAnalysis = $explanationsById[$calc->id]['discrepancy_analysis'] ?? null;
                                            @endphp
                                            <tr>
                                                <td class="fw-bold">{{ $toFa($calc->period_code) }}</td>
                                                <td>{{ $toJalali($calc->period_start_date) }} تا {{ $toJalali($calc->period_end_date) }}</td>
                                                <td><span class="badge bg-secondary-subtle text-dark">{{ $toFa($calc->divisor_used) }}</span></td>
                                                <td class="fw-bold text-primary">{{ $toFa($calc->calculated_adjustment) }}</td>
                                                <td>{{ $calc->official_bill_adjustment !== null ? $toFa($calc->official_bill_adjustment) : '—' }}</td>
                                                <td>
                                                    @if($calc->discrepancy_amount === null)
                                                        <span class="text-muted">—</span>
                                                    @elseif(abs((float)$calc->discrepancy_amount) <= 10000)
                                                        <span class="badge bg-success-subtle text-success">{{ $toFa($calc->discrepancy_amount) }} (منطبق)</span>
                                                    @else
                                                        <span class="badge bg-danger-subtle text-danger">{{ $toFa($calc->discrepancy_amount) }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($rowAnalysis)
                                                        <span class="badge bg-{{ $rowAnalysis['color'] ?? 'secondary' }}-subtle text-{{ $rowAnalysis['color'] ?? 'secondary' }} text-wrap" style="max-width: 210px; line-height: 1.5;">
                                                            {{ $rowAnalysis['badge'] }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td class="fw-bold {{ $rowNextVal < 0 ? 'text-success' : 'text-dark' }}">
                                                    {{ $toFa(abs($rowNextVal)) }} {{ $rowNextVal < 0 ? '(بستانکار)' : '' }}
                                                </td>
                                                <td>
                                                    <button type="button"
                                                            class="btn btn-outline-primary btn-xs py-1 px-2"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#calcDetailModal-{{ $calc->id }}"
                                                            title="مشاهده شرح محاسبه و علت مغایرت دوره {{ $toFa($calc->period_code) }}">
                                                        <i class="ri-eye-line"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- ========================================================================= --}}
                {{-- تب ۴: تنظیمات ضرایب تعدیل به تفکیک دوره (قابل ثبت، ویرایش و حذف) --}}
                {{-- ========================================================================= --}}
                <div class="tab-pane fade" id="tab-rules" role="tabpanel">
                    <div class="row g-3 mb-4">
                        {{-- فرم تعریف ضریب برای یک دوره --}}
                        <div class="col-xl-5 col-12">
                            <div class="card custom-card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3">
                                    <h6 class="card-title mb-0 fw-bold fs-15" style="color: #4e342e;">
                                        <i class="ri-settings-4-line align-middle me-1" style="color: #143d2b;"></i>
                                        ثبت ضریب و قانون تعدیل به ازای دوره
                                    </h6>
                                    <span class="text-muted fs-12">ضریب تعدیل برای هر دوره صورتحساب به‌صورت مستقل قابل تعریف است (مثال: ۹۰۰ در ۱۴۰۴ و ۸۰۰ در ۱۴۰۵)</span>
                                </div>

                                <div class="card-body p-3">
                                    <form method="POST" action="{{ route('finance.adjustments.rules.store', $selectedCustomer->id) }}" class="row g-2">
                                        @csrf

                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold">کد دوره صورتحساب <span class="text-danger">*</span></label>
                                            <input type="text" name="period_code" class="form-control form-control-sm" placeholder="مثال: 1405/08" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold">ضریب مخرج فرمول دوره <span class="text-danger">*</span></label>
                                            <input type="number" name="divisor" id="rule_divisor" class="form-control form-control-sm fw-bold" value="800" min="1" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold">دامنه اعمال ضریب</label>
                                            <select name="scope" class="form-select form-select-sm">
                                                <option value="global_period">پایه دوره (برای کل مشترکین این دوره)</option>
                                                <option value="customer_period">اختصاصی فقط برای {{ $selectedCustomer->name }}</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold">رژیم حقوقی دوره</label>
                                            <select name="regime_type" class="form-select form-select-sm" onchange="applyRegimePreset(this.value)">
                                                <option value="clause_9">تعدیل بهای برق (بند ۹ تعرفه‌ها)</option>
                                                <option value="budget_penalty">وجه التزام قانون بودجه (بند ژ)</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold">شمول مالیات و عوارض (۱۰٪+۱۰٪)</label>
                                            <select name="is_taxable" id="rule_is_taxable" class="form-select form-select-sm">
                                                <option value="1">بله (مشمول)</option>
                                                <option value="0">خیر (معاف)</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold">مهلت تنفس (ماه)</label>
                                            <input type="number" name="grace_months" id="rule_grace_months" class="form-control form-control-sm" value="0">
                                        </div>

                                        <div class="col-12 mt-3 d-grid">
                                            <button type="submit" class="btn btn-sm text-white fw-bold py-2" style="background-color: #143d2b;">
                                                <i class="ri-save-line me-1 align-middle"></i> ذخیره ضریب این دوره
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        {{-- جدول ضرایب تعریف‌شده برای ادوار (با دکمه‌های ویرایش و حذف) --}}
                        <div class="col-xl-7 col-12">
                            <div class="card custom-card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom py-3">
                                    <h6 class="card-title mb-0 fw-bold fs-15" style="color: #4e342e;">
                                        <i class="ri-list-check-2 align-middle me-1" style="color: #143d2b;"></i>
                                        لیست ضرایب تعدیل تعریف‌شده به تفکیک دوره
                                    </h6>
                                    <span class="text-muted fs-12">با ویرایش ضریب هر دوره، محاسبات تعدیل ثبت‌شده برای آن دوره به‌صورت خودکار به‌روز می‌شود</span>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0 fs-12 text-center">
                                            <thead class="table-light">
                                            <tr>
                                                <th>کد دوره</th>
                                                <th>ضریب تعدیل</th>
                                                <th>رژیم محاسباتی</th>
                                                <th>مالیات و عوارض</th>
                                                <th>سطح اعمال</th>
                                                <th>عملیات</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @forelse($periodRules as $pr)
                                                <tr>
                                                    <td class="fw-bold text-dark">{{ $toFa($pr->period_code ?? '—') }}</td>
                                                    <td><span class="badge bg-primary-subtle text-primary fs-12 fw-bold">{{ $toFa($pr->divisor) }}</span></td>
                                                    <td>{{ $pr->regime_type === 'budget_penalty' ? 'وجه التزام بودجه' : 'تعدیل بند ۹' }}</td>
                                                    <td>{{ $pr->is_taxable ? 'مشمول (۱۰٪+۱۰٪)' : 'معاف' }}</td>
                                                    <td>
                                                        @if($pr->customer_id)
                                                            <span class="badge bg-warning-subtle text-warning">اختصاصی مشترک</span>
                                                        @else
                                                            <span class="badge bg-success-subtle text-success">پایه دوره (همه مشترکین)</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="d-inline-flex gap-1">
                                                            {{-- دکمه ویرایش ضریب دوره --}}
                                                            <button type="button"
                                                                    class="btn btn-outline-warning btn-xs py-1 px-2"
                                                                    onclick="openEditRuleModal(this)"
                                                                    data-update-url="{{ route('finance.adjustments.rules.update', $pr->id) }}"
                                                                    data-period-code="{{ $pr->period_code ?? '' }}"
                                                                    data-divisor="{{ $pr->divisor }}"
                                                                    data-scope="{{ $pr->customer_id ? 'customer_period' : 'global_period' }}"
                                                                    data-regime-type="{{ $pr->regime_type ?? 'clause_9' }}"
                                                                    data-is-taxable="{{ $pr->is_taxable ? '1' : '0' }}"
                                                                    data-grace-months="{{ $pr->grace_months ?? 0 }}"
                                                                    title="ویرایش ضریب و قانون دوره">
                                                                <i class="ri-edit-line"></i>
                                                            </button>

                                                            {{-- دکمه حذف ضریب دوره --}}
                                                            <form method="POST"
                                                                  action="{{ route('finance.adjustments.rules.destroy', $pr->id) }}"
                                                                  onsubmit="return confirm('آیا از حذف ضریب این دوره اطمینان دارید؟');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-outline-danger btn-xs py-1 px-2" title="حذف ضریب دوره">
                                                                    <i class="ri-delete-bin-line"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="py-4 text-muted">هنوز ضریبی به تفکیک دوره ثبت نشده است.</td>
                                                </tr>
                                            @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- مودال‌های نمایش ریز تسهیم نسبی برای هر پرداخت --}}
            @foreach($payments as $pay)
                <div class="modal fade" id="allocModal-{{ $pay->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content border-0 shadow">
                            <div class="modal-header bg-light">
                                <h6 class="modal-title fw-bold fs-14" style="color: #4e342e;">
                                    ریز تخصیص پرداخت مورخ {{ $toJalali($pay->effective_date) }}
                                </h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-3">
                                <div class="table-responsive">
                                    <table class="table table-bordered align-middle mb-0 fs-12 text-center">
                                        <thead class="table-light">
                                        <tr>
                                            <th>دوره صورتحساب</th>
                                            <th>نسبت تخصیص (α)</th>
                                            <th>کسر از اصل مشمول (ریال)</th>
                                            <th>کسر از غیرمشمول (ریال)</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @forelse($pay->allocations as $alloc)
                                            @php
                                                $allocPeriodClean = str_replace(['-op', '-adj'], '', (string) ($alloc->ledgerEntry?->period_code ?? '—'));
                                            @endphp
                                            <tr>
                                                <td class="fw-bold">{{ $toFa($allocPeriodClean) }}</td>
                                                <td>{{ $toFa((float)$alloc->allocation_ratio * 100, 4) }}٪</td>
                                                <td class="text-primary fw-bold">{{ $toFa($alloc->allocated_to_eligible, 4) }}</td>
                                                <td class="text-muted">{{ $toFa($alloc->allocated_to_non_eligible, 4) }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-muted py-3">تخصیصی برای این پرداخت ثبت نشده است.</td>
                                            </tr>
                                        @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            {{-- مودال‌های نمایش شرح متنی محاسبه و تحلیل علت مغایرت هر دوره در جدول تاریخچه --}}
            @foreach($calculations as $calc)
                @php
                    $mExp       = $explanationsById[$calc->id] ?? [];
                    $mNarrative = $mExp['narrative'] ?? [];
                    $mAnalysis  = $mExp['discrepancy_analysis'] ?? [];
                @endphp
                <div class="modal fade" id="calcDetailModal-{{ $calc->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content border-0 shadow">
                            <div class="modal-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                <h6 class="modal-title fw-bold fs-14" style="color: #4e342e;">
                                    <i class="ri-file-search-line align-middle me-1" style="color: #143d2b;"></i>
                                    گزارش تحلیلی محاسبه و مغایرت دوره {{ $toFa($calc->period_code) }}
                                </h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-3">
                                <div class="row g-2 mb-3 text-center">
                                    <div class="col-md-4">
                                        <div class="p-2 rounded-2 bg-light border">
                                            <span class="text-muted fs-11 d-block">تعدیل نرم‌افزار (Q):</span>
                                            <strong class="fs-13 text-primary">{{ $toFa($calc->calculated_adjustment) }} ریال</strong>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="p-2 rounded-2 bg-light border">
                                            <span class="text-muted fs-11 d-block">تعدیل قبض رسمی:</span>
                                            <strong class="fs-13 text-dark">{{ $calc->official_bill_adjustment !== null ? $toFa($calc->official_bill_adjustment) . ' ریال' : '—' }}</strong>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="p-2 rounded-2 bg-light border">
                                            <span class="text-muted fs-11 d-block">مغایرت:</span>
                                            <strong class="fs-13 {{ $calc->discrepancy_amount !== null && abs((float)$calc->discrepancy_amount) > 10000 ? 'text-danger' : 'text-success' }}">
                                                {{ $calc->discrepancy_amount !== null ? $toFa($calc->discrepancy_amount) . ' ریال' : '—' }}
                                            </strong>
                                        </div>
                                    </div>
                                </div>

                                @if(!empty($mNarrative['narrative_lines']))
                                    <div class="p-3 rounded-3 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0; border-right: 4px solid #143d2b;">
                                        <div class="fw-bold fs-13 mb-2" style="color: #143d2b;">
                                            <i class="ri-file-text-line me-1 align-middle"></i>
                                            شرح گام‌به‌گام محاسبه دوره {{ $toFa($calc->period_code) }}:
                                        </div>
                                        <ul class="mb-2 pe-3 fs-12 text-dark">
                                            @foreach($mNarrative['narrative_lines'] as $line)
                                                <li class="mb-1">{{ $toFa($line) }}</li>
                                            @endforeach
                                        </ul>
                                        @if(!empty($mNarrative['summary_formula']))
                                            <div class="px-3 py-2 rounded-2 text-center fw-bold fs-12 bg-white border" dir="ltr">
                                                {{ $toFa($mNarrative['summary_formula']) }}
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                @if(!empty($mAnalysis['reasons']))
                                    <div class="p-3 rounded-3" style="background: #fffbeb; border: 1px solid #fde68a;">
                                        <div class="fw-bold fs-13 text-dark mb-2">
                                            <i class="ri-search-eye-line me-1 align-middle text-warning"></i>
                                            نتیجه تحلیل مغایرت با صورتحساب رسمی:
                                        </div>
                                        @foreach($mAnalysis['reasons'] as $reason)
                                            <div class="alert alert-{{ $reason['severity'] ?? 'warning' }} border-0 py-2 px-3 {{ !$loop->last ? 'mb-2' : 'mb-0' }}">
                                                <div class="fw-bold fs-12 mb-1">{{ $toFa($reason['title']) }}</div>
                                                <div class="fs-11 mb-0">{{ $toFa($reason['description']) }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="modal-footer bg-light py-2">
                                <a href="{{ route('finance.adjustments.print', ['customer_id' => $selectedCustomer->id, 'account_type' => $selectedAccount, 'period_code' => $calc->period_code]) }}"
                                   target="_blank"
                                   class="btn btn-outline-danger btn-sm">
                                    <i class="ri-printer-line me-1"></i> چاپ گزارش این دوره
                                </a>
                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">بستن</button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach

            {{-- مودال ویرایش ردیف دفتر کل (صورتحساب / افتتاحیه / اصلاحیه بستانکار) --}}
            <div class="modal fade" id="editLedgerModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                            <h6 class="modal-title fw-bold fs-14" style="color: #4e342e;">
                                <i class="ri-edit-box-line align-middle me-1" style="color: #143d2b;"></i>
                                ویرایش سند دفتر کل و بازمحاسبه زنجیره مالی
                            </h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <form id="editLedgerForm" method="POST" action="">
                            @csrf
                            @method('PUT')
                            <div class="modal-body p-3">
                                <div class="alert alert-warning border-0 fs-11 py-2 mb-3">
                                    <i class="ri-information-line me-1 align-middle"></i>
                                    پس از ذخیره تغییرات، تمام تخصیص‌های پرداخت و محاسبات تعدیل ادوار به‌صورت خودکار بازمحاسبه می‌شوند.
                                </div>

                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">کد دوره / سال <span class="text-danger">*</span></label>
                                        <input type="text" name="period_code" id="edit_led_period_code" class="form-control form-control-sm fw-bold" required>
                                    </div>
                                    <div class="col-md-6" id="edit_led_type_wrap">
                                        <label class="form-label fs-12 fw-semibold">نوع سند</label>
                                        <select name="entry_type" id="edit_led_entry_type" class="form-select form-select-sm">
                                            <option value="invoice">صورتحساب دوره</option>
                                            <option value="opening_balance">مانده افتتاحیه</option>
                                        </select>
                                    </div>
                                </div>

                                {{-- بخش مربوط به صورتحساب و مانده افتتاحیه --}}
                                <div id="edit_led_invoice_section">
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-4">
                                            <label class="form-label fs-12 fw-semibold">شروع دوره <span class="text-danger">*</span></label>
                                            <input type="text" name="period_start_date" id="edit_led_period_start" class="form-control form-control-sm jalali-datepicker">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fs-12 fw-semibold">پایان دوره <span class="text-danger">*</span></label>
                                            <input type="text" name="period_end_date" id="edit_led_period_end" class="form-control form-control-sm jalali-datepicker">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fs-12 fw-semibold">تاریخ صدور <span class="text-danger">*</span></label>
                                            <input type="text" name="issue_date" id="edit_led_issue_date" class="form-control form-control-sm jalali-datepicker">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold">مهلت پرداخت <span class="text-danger">*</span></label>
                                            <input type="text" name="due_date" id="edit_led_due_date" class="form-control form-control-sm jalali-datepicker">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold">شروع شمول تعدیل</label>
                                            <input type="text" name="eligible_from_date" id="edit_led_eligible_from" class="form-control form-control-sm jalali-datepicker" placeholder="پیش‌فرض: فردای مهلت پرداخت">
                                        </div>
                                    </div>

                                    <div class="row g-2 mb-2">
                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold text-danger">مبلغ اولیه مشمول تعدیل (ریال) <span class="text-danger">*</span></label>
                                            <input type="number" step="0.0001" name="eligible_amount" id="edit_led_eligible_amount" class="form-control form-control-sm fw-bold">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold">مبلغ اولیه غیرمشمول (ریال) <span class="text-danger">*</span></label>
                                            <input type="number" step="0.0001" name="non_eligible_amount" id="edit_led_non_eligible_amount" class="form-control form-control-sm fw-bold">
                                        </div>
                                    </div>

                                    {{-- ماشین‌حساب کمکی استخراج از اقلام قبض --}}
                                    <div class="p-2 rounded-3 mb-2" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fs-11 fw-bold text-muted">
                                                <i class="ri-calculator-line me-1"></i> محاسبه کمکی از اقلام قبض (اختیاری):
                                            </span>
                                            <button type="button" class="btn btn-outline-primary btn-xs py-0 px-2 fs-11" onclick="applyModalBillComponents()">
                                                محاسبه و جایگذاری در مبالغ بالا
                                            </button>
                                        </div>
                                        <div class="row g-2">
                                            <div class="col-md-3 col-6">
                                                <input type="number" step="0.0001" id="mod_comp_power" class="form-control form-control-sm" placeholder="بهای برق (P)">
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <input type="number" step="0.0001" id="mod_comp_art3" class="form-control form-control-sm" placeholder="اصل ماده ۳">
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <input type="number" step="0.0001" id="mod_comp_total" class="form-control form-control-sm" placeholder="صورتحساب جاری">
                                            </div>
                                            <div class="col-md-3 col-6">
                                                <input type="number" step="0.0001" id="mod_comp_art3_tax" class="form-control form-control-sm" placeholder="مالیات ماده ۳">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- بخش مربوط به اصلاحیه بستانکار --}}
                                <div id="edit_led_credit_section" class="d-none">
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-4">
                                            <label class="form-label fs-12 fw-semibold">تاریخ اعمال اصلاحیه <span class="text-danger">*</span></label>
                                            <input type="text" name="effective_date" id="edit_led_credit_date" class="form-control form-control-sm jalali-datepicker" disabled>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fs-12 fw-semibold text-success">بستانکاری مشمول (ریال)</label>
                                            <input type="number" step="0.0001" name="credit_eligible_amount" id="edit_led_credit_elig" class="form-control form-control-sm fw-bold" disabled>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fs-12 fw-semibold text-success">بستانکاری غیرمشمول (ریال)</label>
                                            <input type="number" step="0.0001" name="credit_non_eligible_amount" id="edit_led_credit_non_elig" class="form-control form-control-sm fw-bold" disabled>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="form-label fs-12 fw-semibold">توضیحات</label>
                                    <input type="text" name="description" id="edit_led_description" class="form-control form-control-sm" placeholder="توضیحات سند...">
                                </div>
                            </div>

                            <div class="modal-footer bg-light py-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">انصراف</button>
                                <button type="submit" class="btn btn-sm text-white fw-bold px-3" style="background-color: #143d2b;">
                                    <i class="ri-save-line me-1 align-middle"></i> ذخیره تغییرات و بازمحاسبه
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- مودال ویرایش قانون و ضریب دوره‌ای --}}
            <div class="modal fade" id="editRuleModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                            <h6 class="modal-title fw-bold fs-14" style="color: #4e342e;">
                                <i class="ri-settings-4-line align-middle me-1" style="color: #143d2b;"></i>
                                ویرایش قانون و ضریب تعدیل دوره
                            </h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <form id="editRuleForm" method="POST" action="">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="customer_id" value="{{ $selectedCustomer->id }}">

                            <div class="modal-body p-3">
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">کد دوره صورتحساب <span class="text-danger">*</span></label>
                                        <input type="text" name="period_code" id="edit_rule_period_code" class="form-control form-control-sm fw-bold" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">ضریب مخرج فرمول دوره <span class="text-danger">*</span></label>
                                        <input type="number" name="divisor" id="edit_rule_divisor" class="form-control form-control-sm fw-bold text-primary" min="1" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">دامنه اعمال ضریب</label>
                                        <select name="scope" id="edit_rule_scope" class="form-select form-select-sm">
                                            <option value="global_period">پایه دوره (برای کل مشترکین این دوره)</option>
                                            <option value="customer_period">اختصاصی فقط برای {{ $selectedCustomer->name }}</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">رژیم حقوقی دوره</label>
                                        <select name="regime_type" id="edit_rule_regime" class="form-select form-select-sm" onchange="applyEditRulePreset(this.value)">
                                            <option value="clause_9">تعدیل بهای برق (بند ۹ تعرفه‌ها)</option>
                                            <option value="budget_penalty">وجه التزام قانون بودجه (بند ژ)</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">شمول مالیات و عوارض (۱۰٪+۱۰٪)</label>
                                        <select name="is_taxable" id="edit_rule_is_taxable" class="form-select form-select-sm">
                                            <option value="1">بله (مشمول)</option>
                                            <option value="0">خیر (معاف)</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">مهلت تنفس (ماه)</label>
                                        <input type="number" name="grace_months" id="edit_rule_grace_months" class="form-control form-control-sm" min="0" max="12">
                                    </div>
                                </div>
                            </div>

                            <div class="modal-footer bg-light py-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">انصراف</button>
                                <button type="submit" class="btn btn-sm text-white fw-bold px-3" style="background-color: #143d2b;">
                                    <i class="ri-save-line me-1 align-middle"></i> ذخیره تغییرات ضریب دوره
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- مودال ویرایش پرداخت --}}
            <div class="modal fade" id="editPaymentModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                            <h6 class="modal-title fw-bold fs-14" style="color: #4e342e;">
                                <i class="ri-edit-box-line align-middle me-1" style="color: #143d2b;"></i>
                                ویرایش اطلاعات پرداخت و بازمحاسبه دفتر کل
                            </h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <form id="editPaymentForm" method="POST" action="">
                            @csrf
                            @method('PUT')
                            <div class="modal-body p-3">
                                <div class="alert alert-warning border-0 fs-11 py-2 mb-3">
                                    <i class="ri-information-line me-1 align-middle"></i>
                                    پس از ثبت تغییرات، تخصیص تمام بدهی‌ها و محاسبات تعدیل مرتبط به‌صورت خودکار بازمحاسبه می‌شوند.
                                </div>

                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">سرفصل واریز <span class="text-danger">*</span></label>
                                        <select name="account_type" id="edit_pay_account_type" class="form-select form-select-sm" required>
                                            <option value="energy">حساب بهای انرژی</option>
                                            <option value="transit">حساب هزینه ترانزیت</option>
                                            <option value="combined">قبض واحد (تسهیم مشترک)</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">روش تسویه <span class="text-danger">*</span></label>
                                        <select name="payment_method" id="edit_pay_payment_method" class="form-select form-select-sm" required>
                                            <option value="cash_bank">واریز نقدی / بانکی</option>
                                            <option value="commodity_offset">تهاتر با کالای تولیدی (تبصره ۶)</option>
                                            <option value="tax_office_collection">وصول از سازمان امور مالیاتی (تبصره ۷)</option>
                                        </select>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label fs-12 fw-semibold">نحوه تخصیص مبلغ به بدهی‌ها <span class="text-danger">*</span></label>
                                        <select name="allocation_mode" id="edit_pay_allocation_mode" class="form-select form-select-sm" required>
                                            <option value="pro_rata">تسهیم نسبی (Pro-Rata) بین مشمول و غیرمشمول</option>
                                            <option value="direct_eligible">کسر مستقیم از اصل بدهی مشمول (تهاتر مالیاتی / اجراییه)</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">تاریخ فیش / احراز <span class="text-danger">*</span></label>
                                        <input type="text" name="payment_date" id="edit_pay_payment_date" class="form-control form-control-sm jalali-datepicker" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-semibold">تاریخ مؤثر در تعدیل <span class="text-danger">*</span></label>
                                        <input type="text" name="effective_date" id="edit_pay_effective_date" class="form-control form-control-sm jalali-datepicker" required>
                                    </div>

                                    <div class="col-md-7">
                                        <label class="form-label fs-12 fw-semibold">مبلغ واریزی (ریال) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.0001" name="amount" id="edit_pay_amount" class="form-control form-control-sm fw-bold" required>
                                    </div>

                                    <div class="col-md-5">
                                        <label class="form-label fs-12 fw-semibold">شماره پیگیری / سند</label>
                                        <input type="text" name="tracking_code" id="edit_pay_tracking_code" class="form-control form-control-sm">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label fs-12 fw-semibold">توضیحات</label>
                                        <textarea name="description" id="edit_pay_description" rows="2" class="form-control form-control-sm"></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="modal-footer bg-light py-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">انصراف</button>
                                <button type="submit" class="btn btn-sm text-white fw-bold px-3" style="background-color: #143d2b;">
                                    <i class="ri-save-line me-1 align-middle"></i> ذخیره تغییرات و بازمحاسبه
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- ۵. اسکریپت‌های مدیریت تب‌ها، مودال‌های ویرایش و پیش‌نمایش زنده فرم‌ها --}}
    <script>
        const savedPeriodDivisors = @json(
            isset($periodRules)
                ? $periodRules->whereNotNull('period_code')->mapWithKeys(fn($r) => [$r->period_code => $r->divisor])
                : []
        );

        function syncDivisorForPeriod(periodCode) {
            const clean = periodCode.trim();
            const divisorInput = document.getElementById('calc_divisor');
            if (divisorInput && savedPeriodDivisors[clean]) {
                divisorInput.value = savedPeriodDivisors[clean];
            }
        }

        function switchToTab(targetSelector) {
            const btn = document.querySelector(`button[data-bs-target="${targetSelector}"]`);
            if (btn && typeof bootstrap !== 'undefined') {
                new bootstrap.Tab(btn).show();
            }
        }

        function setSectionState(sectionEl, enabled) {
            if (!sectionEl) return;
            sectionEl.classList.toggle('d-none', !enabled);
            sectionEl.querySelectorAll('input, select, textarea').forEach(el => {
                el.disabled = !enabled;
            });
        }

        function toggleEntryMode(mode) {
            const form        = document.getElementById('ledgerEntryForm');
            const commonDates = document.getElementById('common-date-fields');
            const compFields  = document.getElementById('mode-components-fields');
            const dirFields   = document.getElementById('mode-direct-fields');
            const credFields  = document.getElementById('mode-credit-fields');
            const submitBtn   = document.getElementById('ledgerSubmitBtn');

            if (!form) return;

            if (mode === 'credit') {
                form.action = form.dataset.creditUrl;
                setSectionState(commonDates, false);
                setSectionState(compFields, false);
                setSectionState(dirFields, false);
                setSectionState(credFields, true);
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="ri-refund-2-line me-1 align-middle"></i> ثبت اصلاحیه بستانکار در دفتر کل';
                }
            } else if (mode === 'direct') {
                form.action = form.dataset.ledgerUrl;
                setSectionState(commonDates, true);
                setSectionState(compFields, false);
                setSectionState(dirFields, true);
                setSectionState(credFields, false);
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="ri-save-3-line me-1 align-middle"></i> ثبت مانده افتتاحیه در دفتر کل';
                }
            } else {
                form.action = form.dataset.ledgerUrl;
                setSectionState(commonDates, true);
                setSectionState(compFields, true);
                setSectionState(dirFields, false);
                setSectionState(credFields, false);
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="ri-save-3-line me-1 align-middle"></i> ثبت صورتحساب در دفتر کل';
                }
            }
        }

        function applyRegimePreset(regime) {
            const divisorInp = document.getElementById('rule_divisor');
            const taxSel     = document.getElementById('rule_is_taxable');
            const graceInp   = document.getElementById('rule_grace_months');
            if (!divisorInp || !taxSel || !graceInp) return;

            if (regime === 'budget_penalty') {
                divisorInp.value = 1622;
                taxSel.value     = '0';
                graceInp.value   = 2;
            } else {
                divisorInp.value = 800;
                taxSel.value     = '1';
                graceInp.value   = 0;
            }
        }

        function applyEditRulePreset(regime) {
            const divisorInp = document.getElementById('edit_rule_divisor');
            const taxSel     = document.getElementById('edit_rule_is_taxable');
            const graceInp   = document.getElementById('edit_rule_grace_months');
            if (!divisorInp || !taxSel || !graceInp) return;

            if (regime === 'budget_penalty') {
                divisorInp.value = 1622;
                taxSel.value     = '0';
                graceInp.value   = 2;
            } else {
                divisorInp.value = 800;
                taxSel.value     = '1';
                graceInp.value   = 0;
            }
        }

        function openEditRuleModal(btn) {
            const form = document.getElementById('editRuleForm');
            if (!form) return;

            form.action = btn.dataset.updateUrl;
            document.getElementById('edit_rule_period_code').value  = btn.dataset.periodCode;
            document.getElementById('edit_rule_divisor').value      = btn.dataset.divisor;
            document.getElementById('edit_rule_scope').value        = btn.dataset.scope;
            document.getElementById('edit_rule_regime').value       = btn.dataset.regimeType;
            document.getElementById('edit_rule_is_taxable').value   = btn.dataset.isTaxable;
            document.getElementById('edit_rule_grace_months').value = btn.dataset.graceMonths;

            const modalEl = document.getElementById('editRuleModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                new bootstrap.Modal(modalEl).show();
            }
        }

        function openEditLedgerModal(btn) {
            const form = document.getElementById('editLedgerForm');
            if (!form) return;

            form.action = btn.dataset.updateUrl;
            const entryType = btn.dataset.entryType;

            document.getElementById('edit_led_period_code').value = btn.dataset.periodCode;
            document.getElementById('edit_led_description').value = btn.dataset.description;

            const invSection  = document.getElementById('edit_led_invoice_section');
            const credSection = document.getElementById('edit_led_credit_section');
            const typeWrap    = document.getElementById('edit_led_type_wrap');

            if (entryType === 'credit_adjustment') {
                typeWrap.classList.add('d-none');
                setSectionState(invSection, false);
                setSectionState(credSection, true);

                document.getElementById('edit_led_credit_date').value     = btn.dataset.issueDate;
                document.getElementById('edit_led_credit_elig').value     = btn.dataset.initialEligible;
                document.getElementById('edit_led_credit_non_elig').value = btn.dataset.initialNonEligible;
            } else {
                typeWrap.classList.remove('d-none');
                setSectionState(invSection, true);
                setSectionState(credSection, false);

                document.getElementById('edit_led_entry_type').value          = entryType;
                document.getElementById('edit_led_period_start').value        = btn.dataset.periodStart;
                document.getElementById('edit_led_period_end').value          = btn.dataset.periodEnd;
                document.getElementById('edit_led_issue_date').value          = btn.dataset.issueDate;
                document.getElementById('edit_led_due_date').value            = btn.dataset.dueDate;
                document.getElementById('edit_led_eligible_from').value       = btn.dataset.eligibleFrom;
                document.getElementById('edit_led_eligible_amount').value     = btn.dataset.initialEligible;
                document.getElementById('edit_led_non_eligible_amount').value = btn.dataset.initialNonEligible;
            }

            const modalEl = document.getElementById('editLedgerModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                new bootstrap.Modal(modalEl).show();
            }
        }

        function applyModalBillComponents() {
            const p   = parseFloat(document.getElementById('mod_comp_power')?.value || 0);
            const a3  = parseFloat(document.getElementById('mod_comp_art3')?.value || 0);
            const tot = parseFloat(document.getElementById('mod_comp_total')?.value || 0);
            const a3t = parseFloat(document.getElementById('mod_comp_art3_tax')?.value || 0);

            const elig    = p + a3;
            const nonElig = Math.max(0, (tot - p) + a3t);

            document.getElementById('edit_led_eligible_amount').value     = elig;
            document.getElementById('edit_led_non_eligible_amount').value = nonElig;
        }

        function openEditPaymentModal(btn) {
            const form = document.getElementById('editPaymentForm');
            if (!form) return;

            form.action = btn.dataset.updateUrl;
            document.getElementById('edit_pay_account_type').value    = btn.dataset.accountType;
            document.getElementById('edit_pay_payment_method').value  = btn.dataset.paymentMethod;
            document.getElementById('edit_pay_allocation_mode').value = btn.dataset.allocationMode || 'pro_rata';
            document.getElementById('edit_pay_payment_date').value    = btn.dataset.paymentDate;
            document.getElementById('edit_pay_effective_date').value  = btn.dataset.effectiveDate;
            document.getElementById('edit_pay_amount').value          = btn.dataset.amount;
            document.getElementById('edit_pay_tracking_code').value   = btn.dataset.trackingCode;
            document.getElementById('edit_pay_description').value     = btn.dataset.description;

            const modalEl = document.getElementById('editPaymentModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                new bootstrap.Modal(modalEl).show();
            }
        }

        document.addEventListener("DOMContentLoaded", function () {
            const hash = window.location.hash;
            if (hash) {
                const targetButton = document.querySelector(`button[data-bs-target="${hash}"]`);
                if (targetButton && typeof bootstrap !== 'undefined') {
                    new bootstrap.Tab(targetButton).show();
                }
            }

            const tabButtons = document.querySelectorAll('button[data-bs-toggle="tab"]');
            tabButtons.forEach(button => {
                button.addEventListener('shown.bs.tab', function (e) {
                    const targetHash = e.target.getAttribute('data-bs-target');
                    history.replaceState(null, null, targetHash);
                });
            });

            const calcInputs = document.querySelectorAll('.ledger-calc-input');
            const updatePreview = () => {
                const powerCost    = parseFloat(document.getElementById('inp_power_cost')?.value || 0);
                const art3Prin     = parseFloat(document.getElementById('inp_art3_principal')?.value || 0);
                const invoiceTotal = parseFloat(document.getElementById('inp_invoice_total')?.value || 0);
                const art3Tax      = parseFloat(document.getElementById('inp_art3_tax')?.value || 0);

                const eligible    = powerCost + art3Prin;
                const nonEligible = Math.max(0, (invoiceTotal - powerCost) + art3Tax);

                const elEligible    = document.getElementById('preview-eligible');
                const elNonEligible = document.getElementById('preview-non-eligible');
                if (elEligible) elEligible.textContent = Math.round(eligible).toLocaleString('fa-IR') + ' ریال';
                if (elNonEligible) elNonEligible.textContent = Math.round(nonEligible).toLocaleString('fa-IR') + ' ریال';
            };

            calcInputs.forEach(inp => inp.addEventListener('input', updatePreview));
        });
    </script>
@endsection
