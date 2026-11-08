@extends('layouts.master')

@section('title', 'ثبت کارکرد مصرف و صورتحساب‌ها')

@push('styles')
    <style>
        .wizard-steps .nav-link {
            border-radius: 8px;
            padding: 0.75rem 1rem;
            color: #6c757d;
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            font-weight: 600;
            transition: all 0.2s ease-in-out;
        }
        .wizard-steps .nav-link.active {
            background-color: #143d2b;
            color: #ffffff !important;
            border-color: #143d2b;
            box-shadow: 0 4px 10px rgba(20, 61, 43, 0.15);
        }
        .wizard-steps .nav-link .step-num {
            display: inline-flex;
            width: 24px;
            height: 24px;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(0, 0, 0, 0.08);
            margin-left: 8px;
            font-size: 12px;
        }
        .wizard-steps .nav-link.active .step-num {
            background: rgba(255, 255, 255, 0.25);
            color: #ffffff;
        }
        .ai-glow-active {
            box-shadow: 0 0 0 0.25rem rgba(25, 135, 84, 0.4) !important;
            border-color: #198754 !important;
            transition: all 0.2s ease-in-out;
        }
        .ai-glow-fade {
            transition: all 1.2s ease;
        }
        .fs-10 { font-size: 10px !important; }
        .fs-11 { font-size: 11px !important; }
        .fs-12 { font-size: 12px !important; }
        .fs-13 { font-size: 13px !important; }
        .fs-14 { font-size: 14px !important; }

        /* کارت‌های تعاملی استخراج اسناد */
        .extractor-card {
            position: relative;
            border-radius: 14px;
            background: #ffffff;
            border: 1.5px dashed #cbd5e1;
            padding: 1.25rem;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            overflow: hidden;
        }
        .extractor-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.06), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
        }

        .extractor-card-energy {
            border-color: rgba(20, 61, 43, 0.25);
            background: linear-gradient(180deg, #ffffff 0%, #f4f8f5 100%);
        }
        .extractor-card-energy:hover {
            border-color: #143d2b;
            box-shadow: 0 12px 24px -6px rgba(20, 61, 43, 0.15);
        }

        .extractor-card-transit {
            border-color: rgba(133, 77, 14, 0.25);
            background: linear-gradient(180deg, #ffffff 0%, #fcf9f2 100%);
        }
        .extractor-card-transit:hover {
            border-color: #854d0e;
            box-shadow: 0 12px 24px -6px rgba(133, 77, 14, 0.15);
        }

        .btn-extractor-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            font-weight: 700;
            font-size: 13px;
            border: none;
            color: #ffffff !important;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        .btn-energy-gradient {
            background: linear-gradient(135deg, #143d2b 0%, #1f5940 100%);
        }
        .btn-energy-gradient:hover {
            background: linear-gradient(135deg, #0e2b1e 0%, #174531 100%);
            box-shadow: 0 6px 18px rgba(20, 61, 43, 0.3);
        }

        .btn-transit-gradient {
            background: linear-gradient(135deg, #854d0e 0%, #b45309 100%);
        }
        .btn-transit-gradient:hover {
            background: linear-gradient(135deg, #663a0a 0%, #92400e 100%);
            box-shadow: 0 6px 18px rgba(133, 77, 14, 0.3);
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 11px;
            font-weight: 600;
            padding: 0.25rem 0.65rem;
            border-radius: 30px;
        }
        .pulse-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            display: inline-block;
        }
        .pulse-dot.idle { background-color: #94a3b8; }
        .pulse-dot.success {
            background-color: #10b981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: pulseGlow 1.8s infinite;
        }
        .pulse-dot.processing {
            background-color: #3b82f6;
            animation: pulseGlow 1.2s infinite;
        }

        @keyframes pulseGlow {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { transform: scale(1.1); box-shadow: 0 0 0 6px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        .ai-loading-skeleton {
            background: linear-gradient(90deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.3) 50%, rgba(255,255,255,0.1) 100%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
        }
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid py-4">

        {{-- هدر صفحه --}}
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h4 class="fw-bold mb-1 text-dark">ثبت کارکرد دوره، مصارف و صورتحساب‌ها</h4>
                <span class="text-muted fs-13">فرآیند ۳ مرحله‌ای ثبت اطلاعات پایه، ارقام مصرفی کنتور، قراردادهای خرید و ممیزی مالی</span>
            </div>
            <a href="{{ route('consumptions.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="ri-arrow-right-line me-1"></i> بازگشت به لیست
            </a>
        </div>

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="ri-error-warning-line me-1"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- اینپوت‌های مخفی فایل هوش مصنوعی --}}
        <input type="file" id="ai-energy-file" class="d-none" accept=".pdf,.png,.jpg,.jpeg">
        <input type="file" id="ai-transit-file" class="d-none" accept=".pdf,.png,.jpg,.jpeg">

        {{-- تب‌بندی سه‌مرحله‌ای (Wizard Nav) --}}
        <ul class="nav nav-pills nav-justified wizard-steps gap-2 mb-4" id="wizardTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="step1-tab" data-bs-toggle="pill" data-bs-target="#step1-content" type="button" role="tab">
                    <span class="step-num">۱</span>
                    <span>اسناد، استخراج هوشمند و انتخاب مشترک</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="step2-tab" data-bs-toggle="pill" data-bs-target="#step2-content" type="button" role="tab">
                    <span class="step-num">۲</span>
                    <span>مصارف کنتور و ردیف‌های خرید انرژی</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="step3-tab" data-bs-toggle="pill" data-bs-target="#step3-content" type="button" role="tab">
                    <span class="step-num">۳</span>
                    <span>ممیزی و ارقام رسمی صورتحساب‌ها</span>
                </button>
            </li>
        </ul>

        {{-- فرم اصلی --}}
        <form action="{{ route('consumptions.store') }}" method="POST" id="consumption-form" enctype="multipart/form-data" novalidate>
            @csrf

            {{-- فیلدهای مخفی برای اسناد و رشته‌های JSON --}}
            <input type="hidden" name="temp_energy_bill_file" id="temp_energy_bill_file">
            <input type="hidden" name="temp_transit_bill_file" id="temp_transit_bill_file">
            <input type="hidden" name="official_energy_data" id="official_energy_data">
            <input type="hidden" name="official_transit_data" id="official_transit_data">

            <div class="tab-content" id="wizardTabContent">

                {{-- مرحله ۱: اسناد، دستیار استخراج و اطلاعات پایه --}}
                <div class="tab-pane fade show active" id="step1-content" role="tabpanel">

                    {{-- کارت پردازشگر و اسناد هوشمند --}}
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3 border-0 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-sm rounded-3 bg-dark text-white d-inline-flex align-items-center justify-content-center" style="background: #143d2b !important;">
                                    <i class="ri-sparkling-fill fs-14 text-warning"></i>
                                </span>
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark fs-13">موتور پردازش و هوش مصنوعی اسناد برق</h6>
                                    <span class="text-muted fs-11">صورتحساب‌ها را رها کنید یا با یک کلیک استخراج و تطبیق دهید</span>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-success" id="btn-manual-energy">
                                    <i class="ri-edit-line me-1"></i> فعال‌سازی دستی اقلام انرژی
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-warning" id="btn-manual-transit">
                                    <i class="ri-edit-line me-1"></i> فعال‌سازی دستی اقلام ترانزیت
                                </button>
                            </div>
                        </div>

                        <div class="card-body p-4">
                            <div class="row g-4">
                                {{-- کارت استخراج انرژی --}}
                                <div class="col-lg-6">
                                    <div class="extractor-card extractor-card-energy" id="drop-zone-energy">
                                        <div class="d-flex align-items-start justify-content-between mb-3">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="p-2 rounded-3 bg-success-subtle text-success">
                                                    <i class="ri-file-chart-line fs-20"></i>
                                                </div>
                                                <div>
                                                    <h6 class="fw-bold text-dark fs-13 mb-0">صورتحساب رسمی انرژی</h6>
                                                    <span class="fs-11 text-muted">قبض شرکت توزیع / برق منطقه‌ای</span>
                                                </div>
                                            </div>
                                            <span class="status-pill bg-light text-secondary border" id="energy-status-badge">
                                                <span class="pulse-dot idle" id="energy-dot"></span>
                                                <span id="energy-status-text">آماده بارگذاری</span>
                                            </span>
                                        </div>

                                        <p class="fs-12 text-muted mb-3" style="line-height: 1.7;">
                                            استخراج مصارف ۴ گانه کنتور، دیماند مصرفی، بهای نیابت، مابه‌التفاوت مقررات و تفکیک خریدهای بورس و تجدیدپذیر
                                        </p>

                                        <button type="button" class="btn-extractor-action btn-energy-gradient" id="btn-trigger-energy">
                                            <i class="ri-cpu-line fs-16"></i>
                                            <span id="energy-btn-text">بارگذاری و استخراج هوشمند قبض انرژی</span>
                                        </button>

                                        <div class="progress mt-2 d-none" id="ai-energy-prog-bar" style="height: 4px;">
                                            <div class="progress-bar bg-success ai-loading-skeleton" style="width: 100%"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- کارت استخراج ترانزیت --}}
                                <div class="col-lg-6">
                                    <div class="extractor-card extractor-card-transit" id="drop-zone-transit">
                                        <div class="d-flex align-items-start justify-content-between mb-3">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="p-2 rounded-3 bg-warning-subtle text-warning-emphasis">
                                                    <i class="ri-route-line fs-20"></i>
                                                </div>
                                                <div>
                                                    <h6 class="fw-bold text-dark fs-13 mb-0">صورتحساب ترانزیت شبکه</h6>
                                                    <span class="fs-11 text-muted">حق‌العمل عبور برق شبکه انتقال/توزیع</span>
                                                </div>
                                            </div>
                                            <span class="status-pill bg-light text-secondary border" id="transit-status-badge">
                                                <span class="pulse-dot idle" id="transit-dot"></span>
                                                <span id="transit-status-text">آماده بارگذاری</span>
                                            </span>
                                        </div>

                                        <p class="fs-12 text-muted mb-3" style="line-height: 1.7;">
                                            استخراج کیلووات مشمول ترانزیت، نرخ مصوب، خالص هزینه عبور، مالیات و تفکیک بدهی و تعدیلات مستقل ترانزیت
                                        </p>

                                        <button type="button" class="btn-extractor-action btn-transit-gradient" id="btn-trigger-transit">
                                            <i class="ri-cpu-line fs-16"></i>
                                            <span id="transit-btn-text">بارگذاری و استخراج هوشمند ترانزیت</span>
                                        </button>

                                        <div class="progress mt-2 d-none" id="ai-transit-prog-bar" style="height: 4px;">
                                            <div class="progress-bar bg-warning ai-loading-skeleton" style="width: 100%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- کارت انتخاب مشترک، دوره و پیوست‌های فایل دستی --}}
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="ri-user-settings-line me-1 text-primary"></i> اطلاعات پایه دوره و مشترک
                            </h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fs-13 fw-semibold">انتخاب مشترک <span class="text-danger">*</span></label>
                                    <select name="customer_id" id="customer_id" class="form-select select2" required>
                                        <option value="">جستجو و انتخاب مشترک...</option>
                                        @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}"
                                                    data-contract-power="{{ $customer->contracted_demand }}"
                                                {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                                {{ $customer->name }} (شناسه قبض: {{ $customer->bill_identifier ?? 'ندارد' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fs-13 fw-semibold">انتخاب دوره مصرف <span class="text-danger">*</span></label>
                                    <select name="period_id" id="period_id" class="form-select select2" required>
                                        <option value="">انتخاب دوره...</option>
                                        @foreach($activePeriods as $period)
                                            <option value="{{ $period->id }}" {{ old('period_id') == $period->id ? 'selected' : '' }}>
                                                دوره {{ $period->name ?? ($period->year . '/' . str_pad($period->month, 2, '0', STR_PAD_LEFT)) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- کادر هشدار مشترک و دوره تکراری --}}
                                <div class="col-12">
                                    <div id="duplicate-consumption-alert" class="alert alert-danger d-none my-1 d-flex align-items-center justify-content-between shadow-sm" role="alert">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="ri-error-warning-fill fs-18"></i>
                                            <div>
                                                <span class="fw-bold">توجه:</span>
                                                <span id="duplicate-alert-text">برای این مشترک در این دوره قبلاً اطلاعات مصرف ثبت شده است!</span>
                                            </div>
                                        </div>
                                        <a href="#" id="duplicate-edit-link" class="btn btn-sm btn-danger px-3">
                                            <i class="ri-edit-box-line me-1"></i> مشاهده و ویرایش رکورد موجود
                                        </a>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fs-12 text-muted">فایل پیوست دستی قبض انرژی (اختیاری):</label>
                                    <input type="file" name="manual_energy_file" class="form-control form-control-sm" accept=".pdf,.png,.jpg,.jpeg">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fs-12 text-muted">فایل پیوست دستی فاکتور ترانزیت (اختیاری):</label>
                                    <input type="file" name="manual_transit_file" class="form-control form-control-sm" accept=".pdf,.png,.jpg,.jpeg">
                                </div>
                            </div>

                    <div class="col-md-12 mt-3 pt-3 border-top">
                        <div class="form-check form-switch d-flex align-items-center gap-2">
                            <input class="form-check-input ms-0" type="checkbox" role="switch"
                                   name="adjustment_type" id="adjustment_type" value="1"
                                   {{ old('adjustment_type', '1') == '1' ? 'checked' : '' }}
                                   style="cursor: pointer; width: 2.5em; height: 1.3em;">
                            <label class="form-check-label fs-13 fw-semibold text-dark me-2" for="adjustment_type" style="cursor: pointer;">
                                محاسبه تعدیل بهای برق در عوارض و مالیات ارزش افزوده
                            </label>
                            <span class="badge bg-light text-muted border fs-11">
            پیش‌فرض: فعال (تعدیل دوره مشمول مالیات و عوارض می‌شود)
        </span>
                        </div>
                        <span class="fs-11 text-muted d-block mt-1">
        در صورتی که تیک فعال باشد، مبلغ تعدیل صورتحساب قبل از محاسبه مالیات و عوارض لحاظ می‌گردد؛ در غیر این‌صورت به انتهای صورتحساب منتقل خواهد شد.
    </span>
                    </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mb-4">
                        <button type="button" class="btn btn-primary px-4 btn-next-step" data-next="2">
                            مرحله بعد: مصارف کنتور و خریدها <i class="ri-arrow-left-line ms-1"></i>
                        </button>
                    </div>
                </div>

                {{-- مرحله ۲: مصارف فیزیکی و ردیف‌های خرید --}}
                {{-- نوار پایش زنده مصرف کل و میانگین بار مصرفی --}}
                <div class="card border-0 shadow-sm mb-4 overflow-hidden rounded-3" style="background: linear-gradient(135deg, #0e2b1e 0%, #143d2b 60%, #1f5940 100%); color: #ffffff;">
                    <div class="card-body p-3 p-md-4">
                        <div class="row align-items-center g-3">

                            {{-- کارت مصرف کل اکتیو --}}
                            <div class="col-lg-4 col-md-6 border-end-md border-white-10">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="p-3 rounded-3 d-flex align-items-center justify-content-center" style="background: rgba(255, 255, 255, 0.12); width: 54px; height: 54px;">
                                        <i class="ri-flashlight-fill fs-24 text-warning"></i>
                                    </div>
                                    <div>
                                        <span class="fs-12 text-white-50 d-block mb-1">مجموع انرژی مصرفی دوره (اکتیو)</span>
                                        <div class="d-flex align-items-baseline gap-2">
                                            <h3 class="fw-bolder mb-0 font-monospace text-white" id="banner-total-active">۰</h3>
                                            <span class="fs-12 text-white-50">کیلووات‌ساعت (kWh)</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- کارت میانگین بار ساعتی (توان معادل) --}}
                            <div class="col-lg-4 col-md-6 border-end-lg border-white-10">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="p-3 rounded-3 d-flex align-items-center justify-content-center" style="background: rgba(255, 255, 255, 0.12); width: 54px; height: 54px;">
                                        <i class="ri-dashboard-2-line fs-24 text-info"></i>
                                    </div>
                                    <div>
                                        <span class="fs-12 text-white-50 d-block mb-1">میانگین بار توان مصرفی</span>
                                        <div class="d-flex align-items-baseline gap-2">
                                            <h3 class="fw-bolder mb-0 font-monospace text-white" id="banner-avg-power">۰</h3>
                                            <span class="fs-12 text-white-50">کیلووات (kW)</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- تفکیک سریع سهم پله‌ها به صورت مینی‌تگ --}}
                            <div class="col-lg-4 col-12">
                                <div class="d-flex flex-column gap-2">
                                    <div class="d-flex justify-content-between fs-11 text-white-50">
                                        <span>ترکیب مصارف بازه‌ها:</span>
                                        <span id="banner-hours-info" class="text-white-50">ساعات دوره: ۰ ساعت</span>
                                    </div>

                                    {{-- نوار رنگی ترکیبی (Multi-segment Progress Bar) --}}
                                    <div class="progress rounded-pill overflow-hidden bg-black-25" style="height: 10px; background: rgba(0, 0, 0, 0.3);">
                                        <div id="bar-seg-mid" class="progress-bar bg-primary" role="progressbar" style="width: 0%;" title="میان‌بار"></div>
                                        <div id="bar-seg-peak" class="progress-bar bg-danger" role="progressbar" style="width: 0%;" title="اوج‌بار"></div>
                                        <div id="bar-seg-low" class="progress-bar bg-success" role="progressbar" style="width: 0%;" title="کم‌بار"></div>
                                        <div id="bar-seg-friday" class="progress-bar bg-warning" role="progressbar" style="width: 0%;" title="جمعه"></div>
                                    </div>

                                    <div class="d-flex justify-content-between fs-11 text-white-50 font-monospace pt-1">
                                        <span><i class="ri-checkbox-blank-circle-fill fs-8 text-primary me-1"></i>میان: <b id="pct-label-mid" class="text-white">۰٪</b></span>
                                        <span class="purchase-peak-container"><i class="ri-checkbox-blank-circle-fill fs-8 text-danger me-1"></i>پیک: <b id="pct-label-peak" class="text-white">۰٪</b></span>
                                        <span><i class="ri-checkbox-blank-circle-fill fs-8 text-success me-1"></i>کم: <b id="pct-label-low" class="text-white">۰٪</b></span>
                                        <span class="friday-container"><i class="ri-checkbox-blank-circle-fill fs-8 text-warning me-1"></i>جمعه: <b id="pct-label-friday" class="text-white">۰٪</b></span>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="step2-content" role="tabpanel">
                    {{-- کارت مصارف کنتور و توان‌ها --}}
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="ri-dashboard-3-line me-1 text-primary"></i> مقادیر فیزیکی کنتور، توان و مانده‌ها
                            </h6>
                            <div class="fs-12 text-muted">
                                جمع انرژی اکتیو: <span id="total-active-energy" class="fw-bold text-dark font-monospace">0</span> kWh |
                                میانگین بار: <span id="avg-active-power" class="fw-bold text-primary font-monospace">0</span> kW
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">میان‌بار (kWh) <span class="text-danger">*</span></label>
                                    <input type="text" inputmode="decimal" name="all_mid_use" class="form-control number-format calc-total" value="{{ old('all_mid_use', 0) }}" required dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">اوج‌بار / پیک (kWh) <span class="text-danger">*</span></label>
                                    <input type="text" inputmode="decimal" name="all_pik_use" class="form-control number-format calc-total" value="{{ old('all_pik_use', 0) }}" required dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">کم‌بار (kWh) <span class="text-danger">*</span></label>
                                    <input type="text" inputmode="decimal" name="all_low_use" class="form-control number-format calc-total" value="{{ old('all_low_use', 0) }}" required dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6 friday-container">
                                    <label class="form-label fs-12 mb-1">جمعه / تعطیل (kWh)</label>
                                    <input type="text" inputmode="decimal" name="all_friday_use" class="form-control number-format calc-total" value="{{ old('all_friday_use', 0) }}" dir="ltr">
                                </div>

                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">راکتیو (kVARh)</label>
                                    <input type="text" inputmode="decimal" name="reactive_use" class="form-control number-format" value="{{ old('reactive_use', 0) }}" dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">قدرت قراردادی (kW)</label>
                                    <input type="text" inputmode="decimal" name="contract_power" id="contract_power" class="form-control number-format" value="{{ old('contract_power', 0) }}" dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">قدرت مصرفی / دیماند (kW)</label>
                                    <input type="text" inputmode="decimal" name="use_power" class="form-control number-format" value="{{ old('use_power', 0) }}" dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">بدهی قبلی قبض انرژی (ریال)</label>
                                    <input type="text" inputmode="decimal" name="debt" class="form-control number-format" value="{{ old('debt', 0) }}" dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">تعدیلات صورتحساب انرژی (ریال)</label>
                                    <input type="text" inputmode="decimal" name="adjustment" class="form-control number-format" value="{{ old('adjustment', 0) }}" dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">تعدیلات صورتحساب  ترانزیت (ریال)</label>
                                    <input type="text" inputmode="decimal" name="transit_adjustment"
                                           class="form-control number-format"
                                           value="{{ old('transit_adjustment', $consumption->transit_adjustment ?? 0) }}"
                                           placeholder="0" dir="ltr">

                                </div>                            </div>
                        </div>
                    </div>

                    {{-- ویجت زنده تراز پوشش خرید انرژی --}}
                    <div class="card border border-light-subtle shadow-sm mb-4" id="energy-balance-widget">
                        <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <i class="ri-scales-3-line fs-18 text-primary"></i>
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark fs-13">تراز پوشش قراردادهای خرید انرژی نسبت به مصرف کنتور</h6>
                                    <span class="text-muted fs-11">محاسبه در لحظه درصد پوشش بازه‌ها و مانیتورینگ ریسک عدم مصرف</span>
                                </div>
                            </div>
                            <div>
                                <span id="balance-status-badge" class="badge bg-secondary-subtle text-secondary fs-11 px-2 py-1">
                                    در انتظار درج ارقام مصرف
                                </span>
                            </div>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-2 text-center mb-3">
                                <div class="col-md-3 col-6">
                                    <div class="p-2 rounded border bg-light-subtle">
                                        <span class="fs-11 text-muted d-block mb-1">پوشش میان‌بار</span>
                                        <div class="fs-14 fw-bold font-monospace" id="cov-pct-mid">0%</div>
                                        <div class="fs-10 text-muted mt-1">خرید: <span id="cov-kwh-mid">0</span> / <span id="actual-kwh-mid">0</span></div>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6 purchase-peak-container">
                                    <div class="p-2 rounded border bg-light-subtle">
                                        <span class="fs-11 text-muted d-block mb-1">پوشش اوج‌بار</span>
                                        <div class="fs-14 fw-bold font-monospace" id="cov-pct-peak">0%</div>
                                        <div class="fs-10 text-muted mt-1">خرید: <span id="cov-kwh-peak">0</span> / <span id="actual-kwh-peak">0</span></div>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6">
                                    <div class="p-2 rounded border bg-light-subtle">
                                        <span class="fs-11 text-muted d-block mb-1">پوشش کم‌بار</span>
                                        <div class="fs-14 fw-bold font-monospace" id="cov-pct-low">0%</div>
                                        <div class="fs-10 text-muted mt-1">خرید: <span id="cov-kwh-low">0</span> / <span id="actual-kwh-low">0</span></div>
                                    </div>
                                </div>
                                <div class="col-md-3 col-6 friday-container">
                                    <div class="p-2 rounded border bg-light-subtle">
                                        <span class="fs-11 text-muted d-block mb-1">پوشش جمعه</span>
                                        <div class="fs-14 fw-bold font-monospace" id="cov-pct-friday">0%</div>
                                        <div class="fs-10 text-muted mt-1">خرید: <span id="cov-kwh-friday">0</span> / <span id="actual-kwh-friday">0</span></div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <div class="d-flex justify-content-between align-items-center fs-11 text-muted mb-1">
                                    <span>تراز کل انرژی اکتیو دوره:</span>
                                    <span>
                                        مجموع خرید: <b id="total-purchased-energy" class="text-dark font-monospace">0</b> kWh
                                        از کل مصرف: <b id="total-actual-active" class="text-primary font-monospace">0</b> kWh
                                        (<span id="total-coverage-pct" class="fw-bold font-monospace">0%</span>)
                                    </span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div id="balance-total-progress" class="progress-bar bg-primary progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ردیف‌های قرارداد خرید --}}
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="ri-shopping-cart-2-line me-1 text-primary"></i> ردیف‌های قراردادهای خرید انرژی
                            </h6>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="add-purchase">
                                <i class="ri-add-line me-1"></i> افزودن قرارداد خرید جدید
                            </button>
                        </div>
                        <div class="card-body p-4">
                            <div id="purchase-container"></div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mb-4">
                        <button type="button" class="btn btn-outline-secondary px-4 btn-prev-step" data-prev="1">
                            <i class="ri-arrow-right-line me-1"></i> مرحله قبل
                        </button>
                        <button type="button" class="btn btn-primary px-4 btn-next-step" data-next="3">
                            مرحله بعد: ممیزی مالی صورتحساب‌ها <i class="ri-arrow-left-line ms-1"></i>
                        </button>
                    </div>
                </div>

                {{-- مرحله ۳: ممیزی مقادیر رسمی و ذخیره نهایی --}}
                <div class="tab-pane fade" id="step3-content" role="tabpanel">

                    {{-- کادر هشدار نواقص قبل از ثبت نهایی --}}
                    <div id="step3-validation-box" class="alert alert-warning border border-warning d-none mb-3">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <i class="ri-alert-line fs-16 text-warning"></i>
                            <strong class="fs-13">برخی اطلاعات در مراحل قبل نیاز به تکمیل دارند:</strong>
                        </div>
                        <ul id="step3-validation-list" class="fs-12 mb-0 ps-3"></ul>
                    </div>

                    <div id="official-financial-card" class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="ri-file-shield-2-line me-1 text-success"></i> مقادیر استخراج‌شده و ممیزی مالی صورتحساب‌ها
                            </h6>
                        </div>
                        <div class="card-body p-4">
                            {{-- اقلام رسمی انرژی --}}
                            <div id="energy-financial-section" class="mb-4">
                                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                                    <span class="fw-bold text-success fs-13">اقلام رسمی صورتحساب انرژی شبکه</span>
                                    <span class="fs-11 text-muted">ذخیره تفکیک‌شده در جدول official_bill_items</span>
                                </div>
                                <div class="row g-3" id="official-energy-items">
                                    <div class="col-12 text-center text-muted py-3" id="empty-energy-msg">
                                        قبض انرژی هنوز استخراج یا باز نشده است. می‌توانید از مرحله ۱ سند را آپلود کرده یا روی «فعال‌سازی دستی» کلیک کنید.
                                    </div>
                                </div>
                            </div>

                            {{-- اقلام رسمی ترانزیت --}}
                            <div id="transit-financial-section" class="mb-2">
                                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                                    <span class="fw-bold text-warning-emphasis fs-13">اقلام رسمی صورتحساب ترانزیت شبکه</span>
                                    <span class="fs-11 text-muted">تفکیک نرخ، مالیات و تعدیلات مستقل ترانزیت</span>
                                </div>
                                <div class="row g-3" id="official-transit-items">
                                    <div class="col-12 text-center text-muted py-3" id="empty-transit-msg">
                                        فاکتور ترانزیت هنوز استخراج یا باز نشده است.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mb-5">
                        <button type="button" class="btn btn-outline-secondary px-4 btn-prev-step" data-prev="2">
                            <i class="ri-arrow-right-line me-1"></i> مرحله قبل
                        </button>
                        <button type="submit" class="btn btn-success px-5 fw-bold" id="btn-submit-form">
                            <i class="ri-save-line me-1"></i> تایید نهایی و ثبت اطلاعات
                        </button>
                    </div>
                </div>

            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    </script>

    <script>
        window.officialEnergyPayload = {};
        window.officialTransitPayload = {};
        let currentPeriodHours = { mid: 0, peak: 0, low: 0, friday: 0, total: 0 };
        let currentPeriodFlags = { has_peak: 1, has_friday: 1 };

        const purchaseOptions = @json(defined('\App\Models\Purchase::TYPE_TITLE') ? \App\Models\Purchase::TYPE_TITLE : null) || {
            1: 'قرارداد دوجانبه',
                2: 'خرید از بورس انرژی',
                3: 'انرژی خریداری شده تحت مالکیت سرمایه‌گذار',
                4: 'انرژی خریداری شده غیر تحت مالکیت سرمایه‌گذار',
                5: 'تابلوی برق آزاد',
                6: 'برق تضمینی',
                7: 'انرژی خریداری شده از نیروگاه مقیاس کوچک',
                8: 'طرح قطع‌نشو',
                9: 'گواهی صرفه‌جویی'
        };

        const officialEnergyFields = [
            { key: 'energy_price',       label: 'بهای انرژی تامین شده شبکه (نیابت)' },
            { key: 'difference_price',   label: 'مابه‌التفاوت اجرای مقررات' },
            { key: 'renewable_price',    label: 'ماده ۱۶ جهش تولید (تجدیدپذیر)' },
            { key: 'fuel_price',         label: 'سوخت نیروگاهی (تبصره ۱۴)' },
            { key: 'abonman',            label: 'آبونمان' },
            { key: 'tax',                label: 'مالیات بر ارزش افزوده (۱۰٪)' },
            { key: 'charge',             label: 'عوارض برق (۱۰٪)' },
            { key: 'abuse_power_price',  label: 'تجاوز از قدرت (دیماند)' },
            { key: 'reactive_price',     label: 'بهای توان راکتیو' },
            { key: 'unused_deduction',   label: 'بستانکاری بازخرید عدم مصرف' },
            { key: 'current_total',      label: 'صورتحساب دوره جاری' },
            { key: 'total_payable',      label: 'مبلغ کل قابل پرداخت قبض', highlight: true }
        ];

        const officialTransitFields = [
            { key: 'transit_kwh',           label: 'انرژی مشمول ترانزیت (kWh)' },
            { key: 'transit_rate',          label: 'نرخ مصوب ترانزیت (ریال)' },
            { key: 'transit_base_price',    label: 'هزینه ترانزیت خالص (ریال)' },
            { key: 'transit_tax',           label: 'مالیات ترانزیت (۱۰٪)' },
            { key: 'transit_debt',          label: 'بدهی / بستانکاری ترانزیت (ریال)' },
            { key: 'transit_adjustment',    label: 'تعدیلات فاکتور ترانزیت (ریال)' },
            { key: 'transit_total_payable', label: 'مبلغ کل قابل پرداخت ترانزیت', highlight: true }
        ];

        function faToEn(str) {
            if (str === null || str === undefined) return '';
            const fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
            const en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
            let s = String(str);
            for (let i = 0; i < fa.length; i++) s = s.replaceAll(fa[i], en[i]);
            return s;
        }

        function removeCommas(str) {
            if (str === null || str === undefined) return '';
            return faToEn(str).replace(/,/g, '').trim();
        }

        function addCommas(nStr) {
            if (nStr === null || nStr === undefined || nStr === '') return '';
            let str = faToEn(nStr).trim();
            let isNegative = str.startsWith('-') || str.startsWith('−');
            let clean = str.replace(/[^0-9.]/g, '');
            if (!clean) return '0';
            let parts = clean.split('.');
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            return (isNegative ? '-' : '') + parts.join('.');
        }

        function ensureHiddenInput(name, value) {
            let $form = $('#consumption-form');
            let $input = $form.find(`input[name="${name}"]`);
            if ($input.length === 0) {
                $input = $(`<input type="hidden" name="${name}" id="${name}">`);
                $form.prepend($input);
            }
            $input.val(value);
            return $input;
        }

        function syncOfficialDataToJson() {
            let energyData = Object.assign({}, window.officialEnergyPayload || {});
            let hasEnergy = false;
            $('.official-energy-input').each(function() {
                let key = $(this).data('key');
                if (key) {
                    hasEnergy = true;
                    let val = removeCommas($(this).val());
                    energyData[key] = val !== '' ? (parseFloat(val) || 0) : 0;
                }
            });
            if (hasEnergy || Object.keys(energyData).length > 0) {
                window.officialEnergyPayload = energyData;
                ensureHiddenInput('official_energy_data', JSON.stringify(energyData));
            }

            let transitData = Object.assign({}, window.officialTransitPayload || {});
            let hasTransit = false;
            $('.official-transit-input').each(function() {
                let key = $(this).data('key');
                if (key) {
                    hasTransit = true;
                    let val = removeCommas($(this).val());
                    transitData[key] = val !== '' ? (parseFloat(val) || 0) : 0;
                }
            });
            if (hasTransit || Object.keys(transitData).length > 0) {
                window.officialTransitPayload = transitData;
                ensureHiddenInput('official_transit_data', JSON.stringify(transitData));
            }
        }

        function renderOfficialEnergyInputs(fin) {
            fin = fin || {};
            let html = '';
            officialEnergyFields.forEach(item => {
                let val = fin[item.key] !== undefined && fin[item.key] !== null ? addCommas(fin[item.key]) : '0';
                let borderClass = item.highlight ? 'border-success bg-success-subtle fw-bold text-success' : 'border-light-subtle';

                html += `
                <div class="col-xl-3 col-md-4 col-sm-6">
                    <label class="form-label fs-11 text-muted mb-1 d-block text-truncate" title="${item.label}">${item.label}</label>
                    <div class="input-group input-group-sm">
                        <input type="text" inputmode="decimal"
                               class="form-control number-format official-energy-input font-monospace text-start ${borderClass}"
                               data-key="${item.key}" value="${val}" dir="ltr">
                        <span class="input-group-text fs-10 px-1 bg-light text-muted">ریال</span>
                    </div>
                </div>`;
            });

            $('#empty-energy-msg').remove();
            $('#official-energy-items').html(html);
            syncOfficialDataToJson();
        }

        function renderOfficialTransitInputs(fin) {
            fin = fin || {};
            let html = '';
            officialTransitFields.forEach(item => {
                let val = fin[item.key] !== undefined && fin[item.key] !== null ? addCommas(fin[item.key]) : '0';
                let borderClass = item.highlight ? 'border-warning bg-warning-subtle fw-bold text-dark' : 'border-light-subtle';
                let unit = item.key === 'transit_kwh' ? 'kWh' : 'ریال';

                html += `
                <div class="col-xl-3 col-md-4 col-sm-6">
                    <label class="form-label fs-11 text-muted mb-1 d-block text-truncate" title="${item.label}">${item.label}</label>
                    <div class="input-group input-group-sm">
                        <input type="text" inputmode="decimal"
                               class="form-control number-format official-transit-input font-monospace text-start ${borderClass}"
                               data-key="${item.key}" value="${val}" dir="ltr">
                        <span class="input-group-text fs-10 px-1 bg-light text-muted">${unit}</span>
                    </div>
                </div>`;
            });

            $('#empty-transit-msg').remove();
            $('#official-transit-items').html(html);
            syncOfficialDataToJson();
        }

        function renderPdfFirstPageToImage(file) {
            return new Promise((resolve, reject) => {
                let reader = new FileReader();
                reader.onload = function(e) {
                    let typedArray = new Uint8Array(e.target.result);
                    pdfjsLib.getDocument(typedArray).promise.then(pdf => {
                        pdf.getPage(1).then(page => {
                            let scale = 2.4;
                            let viewport = page.getViewport({ scale: scale });

                            let canvas = document.createElement('canvas');
                            let context = canvas.getContext('2d', {
                                alpha: false,
                                willReadFrequently: false
                            });

                            canvas.height = viewport.height;
                            canvas.width = viewport.width;

                            context.fillStyle = '#FFFFFF';
                            context.fillRect(0, 0, canvas.width, canvas.height);
                            context.imageSmoothingEnabled = false;

                            let renderContext = {
                                canvasContext: context,
                                viewport: viewport,
                                intent: 'print'
                            };

                            page.render(renderContext).promise.then(() => {
                                canvas.toBlob(blob => {
                                    blob ? resolve(blob) : reject(new Error('Canvas toBlob failed'));
                                }, 'image/png');
                            }).catch(reject);
                        }).catch(reject);
                    }).catch(reject);
                };
                reader.onerror = reject;
                reader.readAsArrayBuffer(file);
            });
        }

        window.isDuplicateConsumption = false;

        function checkConsumptionDuplicate(callback) {
            let customerId = $('#customer_id').val();
            let periodId   = $('#period_id').val();
            let alertBox   = $('#duplicate-consumption-alert');
            let editLink   = $('#duplicate-edit-link');
            let submitBtn  = $('#btn-submit-form');
            let nextBtn1   = $('.btn-next-step[data-next="2"]');

            if (!customerId || !periodId) {
                alertBox.addClass('d-none');
                submitBtn.prop('disabled', false);
                nextBtn1.prop('disabled', false);
                window.isDuplicateConsumption = false;
                if (typeof callback === 'function') callback(false);
                return;
            }

            $.ajax({
                url: "{{ route('consumptions.check-duplicate') }}",
                method: "GET",
                data: {
                    customer_id: customerId,
                    period_id: periodId
                },
                success: function(res) {
                    if (res && res.exists) {
                        window.isDuplicateConsumption = true;
                        alertBox.removeClass('d-none');
                        editLink.attr('href', res.edit_url);
                        submitBtn.prop('disabled', true);
                        nextBtn1.prop('disabled', true);

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: '<span style="font-size: 15px; font-weight: 700; color: #842029;">اطلاعات مصرف تکراری است</span>',
                                html: `
                                    <div class="fs-12 text-start" style="direction: rtl; line-height: 1.8;">
                                        برای این مشترک در دوره انتخابی قبلاً اطلاعات مصرف و صورتحساب ثبت گردیده است.
                                        جهت جلوگیری از دوباره‌کاری به صفحه ویرایش هدایت شوید یا دوره دیگری را برگزینید.
                                    </div>
                                `,
                                confirmButtonText: 'هدایت به ویرایش این مصرف',
                                confirmButtonColor: '#143d2b',
                                showCancelButton: true,
                                cancelButtonText: 'تغییر دوره / مشترک'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    window.location.href = res.edit_url;
                                }
                            });
                        }

                        if (typeof callback === 'function') callback(true);
                    } else {
                        window.isDuplicateConsumption = false;
                        alertBox.addClass('d-none');
                        submitBtn.prop('disabled', false);
                        nextBtn1.prop('disabled', false);
                        if (typeof callback === 'function') callback(false);
                    }
                },
                error: function() {
                    if (typeof callback === 'function') callback(false);
                }
            });
        }

        async function uploadBillFile(file, type) {
            if (!file) return;

            let isEnergy = (type === 'energy');
            let $btnText    = isEnergy ? $('#energy-btn-text') : $('#transit-btn-text');
            let $btn        = isEnergy ? $('#btn-trigger-energy') : $('#btn-trigger-transit');
            let $dot        = isEnergy ? $('#energy-dot') : $('#transit-dot');
            let $statusText = isEnergy ? $('#energy-status-text') : $('#transit-status-text');
            let $statusBadge= isEnergy ? $('#energy-status-badge') : $('#transit-status-badge');
            let $progBar    = isEnergy ? $('#ai-energy-prog-bar') : $('#ai-transit-prog-bar');

            $btn.prop('disabled', true);
            $progBar.removeClass('d-none');
            $dot.removeClass('idle success').addClass('processing');
            $statusText.text('در حال تبدیل و ارسال سند...');
            $btnText.text('در حال آماده‌سازی سند...');

            let formData = new FormData();
            formData.append('bill_file', file);
            formData.append('bill_type', type);
            formData.append('_token', '{{ csrf_token() }}');

            if (file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf')) {
                try {
                    $btnText.text('در حال تبدیل سند به تصویر شارپ...');
                    let imageBlob = await renderPdfFirstPageToImage(file);
                    formData.append('rendered_image', imageBlob, 'converted_page.png');
                } catch (err) {
                    console.warn('تبدیل در مرورگر انجام نشد:', err);
                }
            }

            $btnText.text('در حال آنالیز و استخراج با هوش مصنوعی...');
            $statusText.text('هوش مصنوعی در حال تحلیل ارقام...');

            $.ajax({
                url: "{{ route('ajax.extract.bill') }}",
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                success: function(response) {
                    $btn.prop('disabled', false);
                    $progBar.addClass('d-none');

                    if (response && response.success) {
                        $dot.removeClass('idle processing').addClass('success');
                        $statusText.text('استخراج موفق');
                        $btnText.html('<i class="ri-check-line me-1"></i> استخراج مجدد سند');

                        let rootData  = response.data || {};
                        let extracted = rootData.data ? rootData.data : rootData;

                        // ۱. تنظیم مشترک و دوره (چه برای انرژی و چه برای ترانزیت)
                        if (response.customer_id && !$('#customer_id').val()) {
                            $('#customer_id').val(String(response.customer_id)).trigger('change');
                        }
                        if (response.period_id && !$('#period_id').val()) {
                            $('#period_id').val(String(response.period_id)).trigger('change');
                        }

                        setTimeout(checkConsumptionDuplicate, 250);

                        if (isEnergy) {
                            console.log('--- پاسخ دریافتی استخراج انرژی ---', response);

                            ensureHiddenInput('temp_energy_bill_file', response.temp_file_path || '');
                            let fin = Object.assign({}, extracted.official_financials || {}, extracted);
                            window.officialEnergyPayload = fin;
                            ensureHiddenInput('official_energy_data', JSON.stringify(fin));
                            renderOfficialEnergyInputs(fin);

                            // مقادیر مصارف فیزیکی کنتور
                            $('[name="all_mid_use"]').val(addCommas(extracted.all_mid_use ?? 0));
                            $('[name="all_pik_use"]').val(addCommas(extracted.all_pik_use ?? extracted.all_peak_use ?? 0));
                            $('[name="all_low_use"]').val(addCommas(extracted.all_low_use ?? 0));
                            $('[name="all_friday_use"]').val(addCommas(extracted.all_friday_use ?? 0));
                            $('[name="reactive_use"]').val(addCommas(extracted.reactive_use ?? 0));

                            if (extracted.use_power)      $('[name="use_power"]').val(addCommas(extracted.use_power));
                            if (extracted.contract_power) $('#contract_power').val(addCommas(extracted.contract_power));
                            $('[name="debt"]').val(addCommas(extracted.debt ?? 0));
                            $('[name="adjustment"]').val(addCommas(extracted.adjustment ?? 0));

                            // وضعیت کلید سوییچ شمول تعدیل در عوارض و مالیات
                            if (extracted.adjustment_type !== undefined && extracted.adjustment_type !== null) {
                                let isChecked = (String(extracted.adjustment_type) === '1' || extracted.adjustment_type === true);
                                $('#adjustment_type').prop('checked', isChecked);
                            }

                            // استخراج و رندر ردیف‌های خرید
                            let rawPurchases = extracted.purchases
                                || rootData.purchases
                                || response.purchases
                                || extracted.contracts
                                || rootData.contracts
                                || [];

                            if (rawPurchases && typeof rawPurchases === 'object' && !Array.isArray(rawPurchases)) {
                                rawPurchases = Object.values(rawPurchases);
                            }

                            if (Array.isArray(rawPurchases) && rawPurchases.length > 0) {
                                populatePurchases(rawPurchases);
                            }

                            fetchDynamicData(function() {
                                calculateTotalActiveEnergy();
                                updateEnergyBalance();
                            });

                            calculateTotalActiveEnergy();
                            updateEnergyBalance();

                            let purchasesCount = $purchaseContainer.find('.purchase-item').length;

                            showSuccessAlert({
                                title: 'اطلاعات صورتحساب انرژی استخراج شد',
                                billId: extracted.bill_identifier || fin.bill_number || 'نامشخص',
                                periodText: (response.extracted_year && response.extracted_month) ? `${response.extracted_year}/${response.extracted_month}` : 'نامشخص',
                                purchasesCount: purchasesCount,
                                totalPayable: fin.total_payable ? addCommas(fin.total_payable) + ' ریال' : null
                            }, response);

                        } else {
                            console.log('--- پاسخ دریافتی استخراج ترانزیت ---', response);

                            ensureHiddenInput('temp_transit_bill_file', response.temp_file_path || '');
                            let td = Object.assign({}, extracted.transit_data || {}, extracted.official_financials || {}, extracted);

                            // ۱. استخراج هوشمند رقم تعدیلات ترانزیت با فالبک روی تمام کلیدهای احتمالی AI
                            let rawAdj = td.transit_adjustment
                                ?? td.adjustment
                                ?? td.transit_adjustments
                                ?? td.adjustments
                                ?? td.bill_adjustment
                                ?? 0;

                            let cleanAdj = parseFloat(removeCommas(rawAdj)) || 0;

                            // ۲. ثبت در آبجکت ترانزیت با نام استاندارد
                            td.transit_adjustment = cleanAdj;

                            // ۳. پر کردن اینپوت مرحله ۲ (مصارف کنتور و مقادیر پایه)
                            let $transitAdjInput = $('[name="transit_adjustment"]');
                            if ($transitAdjInput.length > 0) {
                                $transitAdjInput.val(addCommas(cleanAdj));
                            }

                            // ۴. همگام‌سازی با پیلود رسمی و رندر جدول مرحله ۳
                            window.officialTransitPayload = td;
                            ensureHiddenInput('official_transit_data', JSON.stringify(td));
                            renderOfficialTransitInputs(td);

                            showSuccessAlert({
                                title: 'صورتحساب ترانزیت استخراج شد',
                                billId: extracted.bill_identifier || td.bill_number || 'ثبت شد',
                                periodText: (response.extracted_year && response.extracted_month) ? `${response.extracted_year}/${response.extracted_month}` : 'ثبت شد',
                                purchasesCount: null,
                                totalPayable: td.transit_total_payable ? addCommas(td.transit_total_payable) + ' ریال' : null
                            }, response);
                        }
                    } else {
                        $dot.removeClass('processing success').addClass('idle');
                        $statusText.text('خطا در پردازش');
                        $btnText.text(isEnergy ? 'تلاش مجدد برای استخراج انرژی' : 'تلاش مجدد برای ترانزیت');
                        handleBillError($statusBadge, response.message || 'سند نامعتبر است.');
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false);
                    $progBar.addClass('d-none');
                    $dot.removeClass('processing success').addClass('idle');
                    $statusText.text('خطا در سرور');
                    $btnText.text(isEnergy ? 'تلاش مجدد استخراج انرژی' : 'تلاش مجدد ترانزیت');
                    let msg = xhr.responseJSON?.message || 'خطا در ارتباط با سرور.';
                    handleBillError($statusBadge, msg);
                }
            });
        }

        function highlightAiFilledInputs() {
            let $inputs = $('input.form-control, select.form-select').not('[type="hidden"], [type="file"]');
            $inputs.each(function() {
                let val = $(this).val();
                if (val !== '' && val !== '0' && val !== null) {
                    let $target = $(this).hasClass('select2-hidden-accessible')
                        ? $(this).next('.select2-container').find('.select2-selection')
                        : $(this);

                    $target.removeClass('ai-glow-fade').addClass('ai-glow-active');
                    setTimeout(() => { $target.addClass('ai-glow-fade').removeClass('ai-glow-active'); }, 1200);
                }
            });
        }

        function showSuccessAlert(info, response) {
            highlightAiFilledInputs();
            let missingWarnings = [];
            if (!response.customer_id) missingWarnings.push(`شناسه قبض (${info.billId}) در لیست مشترکین یافت نشد؛ مشترک را دستی انتخاب کنید.`);
            if (!response.period_id)   missingWarnings.push(`دوره صورتحساب (${info.periodText}) در سیستم یافت نشد؛ دوره را دستی انتخاب کنید.`);
            (response.quality_warnings || []).forEach(warning => missingWarnings.push(warning));

            if (missingWarnings.length > 0 && typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: '<span style="font-size: 15px; font-weight: 700; color: #143d2b;">ارقام استخراج شدند (نیازمند کنترل دستی)</span>',
                    html: `
                    <div class="text-start fs-12" style="direction: rtl; line-height: 1.8;">
                            <p class="mb-2 text-dark fw-bold"><i class="ri-eye-line me-1"></i> نتیجه استخراج در فرم درج شد؛ موارد زیر را با اصل قبض تطبیق دهید.</p>
                        <div class="p-2 rounded bg-warning-subtle text-dark border border-warning">
                            <ul class="mb-0 ps-3 mt-1">${missingWarnings.map(w => `<li>${w}</li>`).join('')}</ul>
                        </div>
                    </div>`,
                    confirmButtonText: 'متوجه شدم',
                    confirmButtonColor: '#143d2b'
                });
                return;
            }

            if (typeof Swal !== 'undefined') {
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-start',
                    showConfirmButton: false,
                    timer: 4000,
                    timerProgressBar: true
                });
                Toast.fire({
                    icon: 'success',
                    title: `<span style="font-size: 13.5px; font-weight: 700; color: #143d2b;">${info.title}</span>`,
                    html: `
                    <div class="fs-11 text-muted mt-1" style="direction: rtl; text-align: right;">
                        <span>شناسه: <b class="text-dark font-monospace">${info.billId}</b></span> |
                        <span>دوره: <b class="text-dark">${info.periodText}</b></span>
                        ${info.totalPayable ? `<div class="mt-1 text-primary fw-bold">مبلغ: ${info.totalPayable}</div>` : ''}
                    </div>`
                });
            }
        }

        function handleBillError($badge, message) {
            $badge.removeClass('bg-success bg-secondary-subtle text-secondary')
                .addClass('bg-danger text-white')
                .text('خطا در پردازش');

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: '<span style="font-size: 15px; font-weight: 700;">خطا در استخراج سند</span>',
                    text: message,
                    confirmButtonText: 'متوجه شدم',
                    confirmButtonColor: '#854d0e'
                });
            }
        }

        const $purchaseContainer = $('#purchase-container');

        function buildPurchaseRow(index) {
            let optHtml = '<option value="">انتخاب نوع قرارداد...</option>';
            Object.keys(purchaseOptions).forEach(k => {
                optHtml += `<option value="${k}">${purchaseOptions[k]}</option>`;
            });

            return `
            <div class="purchase-item shadow-sm mb-3 p-3 bg-white border rounded" data-index="${index}" data-editing="1">
                <div class="row g-2 align-items-center mb-2">
                    <div class="col-xl-3 col-md-4">
                        <label class="form-label fs-12 mb-1 fw-bold text-primary">میزان خرید پایه (kW)</label>
                        <input type="text" inputmode="decimal" class="form-control border-primary number-format purchase-power-kw" placeholder="مثال: 500" dir="ltr">
                    </div>
                    <div class="col-xl-4 col-md-4">
                        <label class="form-label fs-12 mb-1 fw-bold text-dark">نوع قرارداد / مدل خرید</label>
                        <select class="form-select" data-field="type" name="purchases[${index}][type]" required>${optHtml}</select>
                    </div>
                    <div class="col-xl-5 col-md-4">
                        <label class="form-label fs-12 mb-1 text-muted">پیوست مستندات قرارداد (اختیاری)</label>
                        <input type="file" class="form-control form-control-sm" data-field="document" name="purchases[${index}][document]" accept=".pdf,.png,.jpg,.jpeg">
                    </div>
                </div>
                <hr class="text-muted opacity-25 my-2">
                <div class="row g-2 align-items-center">
                    <div class="col-xl-2 col-md-3 col-6">
                        <label class="form-label fs-11 mb-1">خرید میان‌بار (kWh)</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="mid" data-field="mid_usage" required dir="ltr">
                    </div>
                    <div class="col-xl-1 col-md-3 col-6">
                        <label class="form-label fs-11 mb-1">نرخ میان‌بار</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="mid_rate" dir="ltr">
                    </div>
                    <div class="col-xl-2 col-md-3 col-6 purchase-peak-container">
                        <label class="form-label fs-11 mb-1">خرید پیک (kWh)</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="peak" data-field="peak_usage" required dir="ltr">
                    </div>
                    <div class="col-xl-1 col-md-3 col-6 purchase-peak-container">
                        <label class="form-label fs-11 mb-1">نرخ پیک</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="peak_rate" dir="ltr">
                    </div>
                    <div class="col-xl-2 col-md-3 col-6">
                        <label class="form-label fs-11 mb-1">خرید کم‌بار (kWh)</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="low" data-field="low_usage" required dir="ltr">
                    </div>
                    <div class="col-xl-1 col-md-3 col-6">
                        <label class="form-label fs-11 mb-1">نرخ کم‌بار</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="low_rate" dir="ltr">
                    </div>
                    <div class="col-xl-2 col-md-3 col-6 friday-container">
                        <label class="form-label fs-11 mb-1">خرید جمعه (kWh)</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format kwh-input" data-period="friday" data-field="friday_usage" required dir="ltr">
                    </div>
                    <div class="col-xl-1 col-md-3 col-6 friday-container">
                        <label class="form-label fs-11 mb-1">نرخ جمعه</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm number-format" data-field="friday_rate" dir="ltr">
                    </div>
                </div>
                <div class="row g-2 align-items-center mt-2 pt-2 border-top">
                    <div class="col-md-10 col-9">
                        <input type="text" class="form-control form-control-sm" data-field="description" name="purchases[${index}][description]" placeholder="توضیحات و شناسه این قرارداد (شماره معامله بورس، نام نیروگاه یا کارگزار)...">
                    </div>
                    <div class="col-md-2 col-3 text-end">
                        <button type="button" class="btn btn-sm btn-outline-danger remove-purchase-item w-100">
                            <i class="ri-delete-bin-line me-1"></i> حذف
                        </button>
                    </div>
                </div>
            </div>`;
        }

        function reindexPurchases() {
            $purchaseContainer.find('.purchase-item').each(function (newIdx) {
                $(this).attr('data-index', newIdx);
                $(this).find('[data-field]').each(function () {
                    const field = $(this).data('field');
                    $(this).attr('name', `purchases[${newIdx}][${field}]`);
                });
            });
        }

        function populatePurchases(purchasesList) {
            if (!Array.isArray(purchasesList) || purchasesList.length === 0) return;
            $purchaseContainer.empty();

            purchasesList.forEach((p, idx) => {
                // استخراج هوشمند مصرف‌ها با پوشش تمام ساختارهای احتمالی خروجی AI
                let mid = parseFloat(removeCommas(p.mid_usage ?? p.mid_use ?? p.all_mid_use ?? 0)) || 0;
                let peak = parseFloat(removeCommas(p.peak_usage ?? p.peak_use ?? p.all_pik_use ?? p.all_peak_use ?? 0)) || 0;
                let low = parseFloat(removeCommas(p.low_usage ?? p.low_use ?? p.all_low_use ?? 0)) || 0;
                let friday = parseFloat(removeCommas(p.friday_usage ?? p.friday_use ?? p.all_friday_use ?? 0)) || 0;

                // استخراج نرخ‌ها
                let midRate = p.mid_rate ?? p.rate ?? 0;
                let peakRate = p.peak_rate ?? p.rate ?? 0;
                let lowRate = p.low_rate ?? p.rate ?? 0;
                let fridayRate = p.friday_rate ?? p.rate ?? 0;

                // اگر حتی یکی از ارقام غیر صفر بود یا شرح/نوع قرارداد داشت ردیف را بساز
                if (mid === 0 && peak === 0 && low === 0 && friday === 0 && !p.type && !p.description) {
                    return;
                }

                $purchaseContainer.append(buildPurchaseRow(idx));
                let $row = $purchaseContainer.find(`.purchase-item[data-index="${idx}"]`);

                $row.find('[data-field="mid_usage"]').val(addCommas(mid));
                $row.find('[data-field="peak_usage"]').val(addCommas(peak));
                $row.find('[data-field="low_usage"]').val(addCommas(low));
                $row.find('[data-field="friday_usage"]').val(addCommas(friday));

                if (midRate)    $row.find('[data-field="mid_rate"]').val(addCommas(midRate));
                if (peakRate)   $row.find('[data-field="peak_rate"]').val(addCommas(peakRate));
                if (lowRate)    $row.find('[data-field="low_rate"]').val(addCommas(lowRate));
                if (fridayRate) $row.find('[data-field="friday_rate"]').val(addCommas(fridayRate));

                // تنظیم نوع قرارداد (با پشتیبانی از بورس سبز کد ۳)
                if (p.type) {
                    $row.find('[data-field="type"]').val(String(p.type));
                }

                if (p.description) {
                    $row.find('[data-field="description"]').val(p.description);
                }

                // محاسبه توان پایه (کیلووات) بر اساس ساعات میان‌بار دوره
                if (currentPeriodHours.mid > 0 && mid > 0) {
                    let kw = Math.round((mid / currentPeriodHours.mid) * 100) / 100;
                    $row.find('.purchase-power-kw').val(addCommas(kw));
                }
            });

            reindexPurchases();
            updateEnergyBalance();
        }

        function calculateTotalActiveEnergy() {
            let mid    = parseFloat(removeCommas($('[name="all_mid_use"]').val())) || 0;
            let peak   = parseFloat(removeCommas($('[name="all_pik_use"]').val())) || 0;
            let low    = parseFloat(removeCommas($('[name="all_low_use"]').val())) || 0;
            let friday = parseFloat(removeCommas($('[name="all_friday_use"]').val())) || 0;

            let totalEnergy = mid + peak + low + friday;
            $('#total-active-energy').text(addCommas(totalEnergy));

            let totalHours = currentPeriodHours.total || (currentPeriodHours.mid + currentPeriodHours.peak + currentPeriodHours.low + currentPeriodHours.friday);
            if (totalHours > 0) {
                let avgPower = Math.round((totalEnergy / totalHours) * 100) / 100;
                $('#avg-active-power').text(addCommas(avgPower));
            } else {
                $('#avg-active-power').text('0');
            }
        }

        function updateEnergyBalance() {
            let actualMid    = parseFloat(removeCommas($('[name="all_mid_use"]').val())) || 0;
            let actualPeak   = parseFloat(removeCommas($('[name="all_pik_use"]').val())) || 0;
            let actualLow    = parseFloat(removeCommas($('[name="all_low_use"]').val())) || 0;
            let actualFriday = parseFloat(removeCommas($('[name="all_friday_use"]').val())) || 0;

            let totalActual = actualMid + actualPeak + actualLow + actualFriday;
            let buyMid = 0, buyPeak = 0, buyLow = 0, buyFriday = 0;

            $('#purchase-container .purchase-item').each(function () {
                buyMid    += parseFloat(removeCommas($(this).find('[data-field="mid_usage"]').val())) || 0;
                buyPeak   += parseFloat(removeCommas($(this).find('[data-field="peak_usage"]').val())) || 0;
                buyLow    += parseFloat(removeCommas($(this).find('[data-field="low_usage"]').val())) || 0;
                buyFriday += parseFloat(removeCommas($(this).find('[data-field="friday_usage"]').val())) || 0;
            });

            let totalBuy = buyMid + buyPeak + buyLow + buyFriday;

            function applyPeriodStat(buy, actual, $pctElem, $buyElem, $actElem) {
                $buyElem.text(addCommas(Math.round(buy)));
                $actElem.text(addCommas(Math.round(actual)));
                if (actual > 0) {
                    let pct = Math.round((buy / actual) * 100);
                    $pctElem.text(pct + '%');
                    if (pct > 100) {
                        $pctElem.removeClass('text-success text-dark text-warning').addClass('text-danger');
                    } else if (pct >= 80) {
                        $pctElem.removeClass('text-danger text-dark text-warning').addClass('text-success');
                    } else if (pct > 0) {
                        $pctElem.removeClass('text-danger text-dark text-success').addClass('text-warning');
                    } else {
                        $pctElem.removeClass('text-danger text-success text-warning').addClass('text-dark');
                    }
                    return pct;
                } else {
                    $pctElem.text('0%').removeClass('text-danger text-success text-warning').addClass('text-dark');
                    return 0;
                }
            }

            let pMid  = applyPeriodStat(buyMid, actualMid, $('#cov-pct-mid'), $('#cov-kwh-mid'), $('#actual-kwh-mid'));
            let pPeak = applyPeriodStat(buyPeak, actualPeak, $('#cov-pct-peak'), $('#cov-kwh-peak'), $('#actual-kwh-peak'));
            let pLow  = applyPeriodStat(buyLow, actualLow, $('#cov-pct-low'), $('#cov-kwh-low'), $('#actual-kwh-low'));
            let pFri  = applyPeriodStat(buyFriday, actualFriday, $('#cov-pct-friday'), $('#cov-kwh-friday'), $('#actual-kwh-friday'));

            $('#total-purchased-energy').text(addCommas(Math.round(totalBuy)));
            $('#total-actual-active').text(addCommas(Math.round(totalActual)));

            let totalPct = totalActual > 0 ? Math.round((totalBuy / totalActual) * 100) : 0;
            $('#total-coverage-pct').text(totalPct + '%');

            let $progressBar = $('#balance-total-progress');
            let $badge = $('#balance-status-badge');
            $progressBar.css('width', Math.min(totalPct, 100) + '%');

            let hasOverflow = (pMid > 100) || (currentPeriodFlags.has_peak && pPeak > 100) || (pLow > 100) || (currentPeriodFlags.has_friday && pFri > 100);

            if (totalActual === 0) {
                $badge.removeClass('bg-danger-subtle bg-success-subtle bg-warning-subtle text-danger text-success text-warning')
                    .addClass('bg-secondary-subtle text-secondary').text('در انتظار درج ارقام مصرف');
                $progressBar.removeClass('bg-danger bg-warning').addClass('bg-primary');
            } else if (hasOverflow) {
                $badge.removeClass('bg-secondary-subtle bg-success-subtle bg-warning-subtle text-secondary text-success text-warning')
                    .addClass('bg-danger-subtle text-danger').text('هشدار: مازاد خرید در یک یا چند بازه');
                $progressBar.removeClass('bg-primary bg-success').addClass('bg-danger');
            } else if (totalPct >= 95) {
                $badge.removeClass('bg-secondary-subtle bg-danger-subtle bg-warning-subtle text-secondary text-danger text-warning')
                    .addClass('bg-success-subtle text-success').text(`پوشش کامل مصرف (${totalPct}٪ با قراردادها)`);
                $progressBar.removeClass('bg-primary bg-danger').addClass('bg-success');
            } else if (totalPct > 0) {
                $badge.removeClass('bg-secondary-subtle bg-danger-subtle bg-success-subtle text-secondary text-danger text-success')
                    .addClass('bg-warning-subtle text-warning-emphasis').text(`${totalPct}٪ تامین با قرارداد (باقی: نیابت)`);
                $progressBar.removeClass('bg-danger bg-success').addClass('bg-primary');
            } else {
                $badge.removeClass('bg-secondary-subtle bg-danger-subtle bg-success-subtle text-secondary text-danger text-success')
                    .addClass('bg-secondary-subtle text-secondary').text('۱۰۰٪ تامین با بهای نیابت شبکه');
                $progressBar.removeClass('bg-danger bg-success').addClass('bg-primary');
            }
        }

        function fetchDynamicData(callback) {
            let customerId = $('#customer_id').val();
            let periodId   = $('#period_id').val();

            if (customerId && periodId) {
                $.ajax({
                    url: "{{ route('ajax.period.rates') }}",
                    type: "GET",
                    data: { customer_id: customerId, period_id: periodId },
                    success: function(res) {
                        if (res && res.success) {
                            currentPeriodHours = res.hours || currentPeriodHours;
                            currentPeriodFlags = res.flags || currentPeriodFlags;

                            if (currentPeriodFlags.has_peak == 0) {
                                $('.purchase-peak-container').slideUp().find('input').prop('required', false).val(0);
                            } else {
                                $('.purchase-peak-container').slideDown().find('input').prop('required', true);
                            }

                            if (currentPeriodFlags.has_friday == 0) {
                                $('.friday-container').slideUp().find('input').prop('required', false).val(0);
                            } else {
                                $('.friday-container').slideDown().find('input').prop('required', true);
                            }

                            calculateTotalActiveEnergy();
                            updateEnergyBalance();
                            if (typeof callback === 'function') callback();
                        }
                    }
                });
            }
        }

        /* --- توابع اعتبارسنجی و مدیریت تب‌ها --- */
        function validateStep(stepNumber) {
            let errors = [];

            if (stepNumber === 1) {
                let customerId = $('#customer_id').val();
                let periodId   = $('#period_id').val();

                if (!customerId) {
                    errors.push({ field: $('#customer_id'), label: 'انتخاب مشترک' });
                }
                if (!periodId) {
                    errors.push({ field: $('#period_id'), label: 'انتخاب دوره مصرف' });
                }
            }
            else if (stepNumber === 2) {
                let midVal  = removeCommas($('[name="all_mid_use"]').val());
                let peakVal = removeCommas($('[name="all_pik_use"]').val());
                let lowVal  = removeCommas($('[name="all_low_use"]').val());

                if (midVal === '' || isNaN(midVal)) {
                    errors.push({ field: $('[name="all_mid_use"]'), label: 'مصرف میان‌بار کنتور (حداقل ۰ وارد کنید)' });
                }
                if (currentPeriodFlags.has_peak == 1 && (peakVal === '' || isNaN(peakVal))) {
                    errors.push({ field: $('[name="all_pik_use"]'), label: 'مصرف اوج‌بار (پیک) کنتور' });
                }
                if (lowVal === '' || isNaN(lowVal)) {
                    errors.push({ field: $('[name="all_low_use"]'), label: 'مصرف کم‌بار کنتور' });
                }

                $('#purchase-container .purchase-item').each(function (idx) {
                    let $row = $(this);
                    let pType = $row.find('[data-field="type"]').val();
                    let pMid  = removeCommas($row.find('[data-field="mid_usage"]').val());
                    let pPeak = removeCommas($row.find('[data-field="peak_usage"]').val());
                    let pLow  = removeCommas($row.find('[data-field="low_usage"]').val());

                    if (!pType) {
                        errors.push({
                            field: $row.find('[data-field="type"]'),
                            label: `نوع قرارداد در ردیف خرید ${idx + 1}`
                        });
                    }

                    if (pMid === '' && pPeak === '' && pLow === '') {
                        errors.push({
                            field: $row.find('[data-field="mid_usage"]'),
                            label: `حداقل یکی از بازه‌های خرید در ردیف ${idx + 1}`
                        });
                    }
                });
            }

            return errors;
        }

        function validateWizardForm() {
            let allErrors = [];
            for (let s = 1; s <= 2; s++) {
                let stepErrors = validateStep(s);
                if (stepErrors.length > 0) {
                    stepErrors.forEach(err => err.step = s);
                    allErrors = allErrors.concat(stepErrors);
                }
            }
            return allErrors;
        }

        function switchToStep(stepNumber) {
            let tabId = `#step${stepNumber}-tab`;
            let contentId = `#step${stepNumber}-content`;

            let triggerEl = document.querySelector(tabId);
            if (triggerEl && typeof bootstrap !== 'undefined' && bootstrap.Tab) {
                try {
                    let tab = bootstrap.Tab.getOrCreateInstance(triggerEl);
                    tab.show();
                } catch (err) {
                    console.warn('Bootstrap Tab API failed:', err);
                }
            }

            $('.wizard-steps .nav-link').removeClass('active').attr('aria-selected', 'false');
            $(tabId).addClass('active').attr('aria-selected', 'true');

            $('.tab-content .tab-pane').removeClass('show active');
            $(contentId).addClass('show active');

            window.scrollTo({ top: 0, behavior: 'smooth' });

            if (stepNumber === 3) {
                checkStep3ValidationBox();
            }
        }

        function showStepErrors(errors, stepNumber) {
            let errorList = errors.map(e => `<li>${e.label}</li>`).join('');

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: `<span style="font-size: 15px; font-weight: 700; color: #854d0e;">اطلاعات مرحله ${stepNumber} ناقص است</span>`,
                    html: `
                        <div class="text-start fs-12 mt-2" style="direction: rtl; line-height: 1.8;">
                            <p class="text-muted mb-2">پیش از رفتن به مرحله بعد، موارد زیر را مشخص کنید:</p>
                            <ul class="text-danger ps-3 mb-0">${errorList}</ul>
                        </div>
                    `,
                    confirmButtonText: 'تکمیل فیلدها',
                    confirmButtonColor: '#143d2b'
                }).then(() => {
                    let first = errors[0].field;
                    first.addClass('is-invalid');
                    if (first.hasClass('select2-hidden-accessible')) {
                        first.select2('open');
                    } else {
                        first.focus();
                    }
                });
            } else {
                alert('لطفاً فیلدهای الزامی این مرحله را کامل کنید.');
            }
        }

        function checkStep3ValidationBox() {
            let errors = validateWizardForm();
            let $box = $('#step3-validation-box');
            let $list = $('#step3-validation-list');

            if ($box.length && $list.length) {
                if (errors.length > 0) {
                    let items = errors.map(err => `<li>مرحله ${err.step}: ${err.label}</li>`).join('');
                    $list.html(items);
                    $box.removeClass('d-none');
                } else {
                    $box.addClass('d-none');
                }
            }
        }

        $(document).ready(function () {
            if ($.fn.select2) {
                $('.select2').select2({ placeholder: "انتخاب کنید...", width: '100%', dir: "rtl" });
            }

            $('#ai-energy-file, #ai-transit-file').on('click', function(e) {
                e.stopPropagation();
            });

            $(document).on('click', '#drop-zone-energy, #btn-trigger-energy', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const fileInput = document.getElementById('ai-energy-file');
                if (fileInput) fileInput.click();
            });

            $(document).on('click', '#drop-zone-transit, #btn-trigger-transit', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const fileInput = document.getElementById('ai-transit-file');
                if (fileInput) fileInput.click();
            });

            $('#ai-energy-file').on('change', function() {
                if (this.files && this.files[0]) {
                    uploadBillFile(this.files[0], 'energy');
                    this.value = '';
                }
            });

            $('#ai-transit-file').on('change', function() {
                if (this.files && this.files[0]) {
                    uploadBillFile(this.files[0], 'transit');
                    this.value = '';
                }
            });

            /* --- ناوبری و اعتبارسنجی بین مراحل --- */
            $(document).on('click', '.btn-next-step', function (e) {
                e.preventDefault();
                let nextStep = parseInt($(this).data('next'), 10);
                let currentStep = nextStep - 1;

                // گارد ویژه مرحله ۱ برای ممانعت از عبور در صورت تکراری بودن
                if (currentStep === 1 && window.isDuplicateConsumption) {
                    checkConsumptionDuplicate();
                    return false;
                }

                let errors = validateStep(currentStep);
                if (errors.length > 0) {
                    showStepErrors(errors, currentStep);
                    return false;
                }

                switchToStep(nextStep);
            });

            $(document).on('click', '.btn-prev-step', function (e) {
                e.preventDefault();
                let prevStep = parseInt($(this).data('prev'), 10);
                switchToStep(prevStep);
            });

            $(document).on('click', '.wizard-steps .nav-link', function (e) {
                e.preventDefault();
                let targetId = $(this).data('bs-target') || $(this).attr('href');
                let stepNumber = parseInt(targetId.replace('#step', '').replace('-content', ''), 10);
                switchToStep(stepNumber);
            });

            // شنود همزمان روی رویدادهای استاندارد و select2
            $('#customer_id').on('change select2:select', function() {
                const selected = $(this).find('option:selected');
                if (selected.val()) {
                    const contractPower = selected.data('contract-power');
                    if (contractPower !== undefined) $('#contract_power').val(addCommas(contractPower));
                } else {
                    $('#contract_power').val('');
                }
                fetchDynamicData();
                checkConsumptionDuplicate();
            });

            $('#period_id').on('change select2:select', function() {
                fetchDynamicData();
                checkConsumptionDuplicate();
            });

            $('#period_id').on('change', function() {
                fetchDynamicData();
                checkConsumptionDuplicate();
            });

            $(document).on('input', '.number-format', function() {
                let val = $(this).val();
                let isNeg = val.trim().startsWith('-') || val.trim().startsWith('−');
                let raw = val.replace(/[^0-9.]/g, '');
                let dotCount = (raw.match(/\./g) || []).length;
                if (dotCount > 1) raw = raw.replace(/\.+$/, '');
                let res = raw !== '' ? addCommas(raw) : '';
                $(this).val(isNeg ? '-' + res : res);
            });

            $('.number-format').each(function() {
                if ($(this).val()) $(this).val(addCommas($(this).val()));
            });

            $(document).on('input', '.calc-total', function() {
                calculateTotalActiveEnergy();
                updateEnergyBalance();
            });

            $(document).on('input', '.kwh-input, .purchase-power-kw', function() {
                updateEnergyBalance();
            });

            $(document).on('input', '.purchase-power-kw', function() {
                let $row = $(this).closest('.purchase-item');
                let kw = parseFloat(removeCommas($(this).val())) || 0;
                $row.find('[data-field="mid_usage"]').val(addCommas(Math.round(kw * (currentPeriodHours.mid || 0))));
                $row.find('[data-field="peak_usage"]').val(addCommas(Math.round(kw * (currentPeriodHours.peak || 0))));
                $row.find('[data-field="low_usage"]').val(addCommas(Math.round(kw * (currentPeriodHours.low || 0))));
                $row.find('[data-field="friday_usage"]').val(addCommas(Math.round(kw * (currentPeriodHours.friday || 0))));
                updateEnergyBalance();
            });

            $(document).on('input', '.kwh-input', function() {
                let $row = $(this).closest('.purchase-item');
                let periodType = $(this).data('period');
                let kwh = parseFloat(removeCommas($(this).val())) || 0;
                let h = currentPeriodHours[periodType] || 0;
                if (h > 0) {
                    let kw = Math.round((kwh / h) * 1000) / 1000;
                    $row.find('.purchase-power-kw').val(addCommas(kw));
                }
            });

            $('#btn-manual-energy').on('click', function() {
                renderOfficialEnergyInputs(window.officialEnergyPayload || {});
                switchToStep(3);
                $(this).removeClass('btn-outline-success').addClass('btn-success text-white');
            });

            $('#btn-manual-transit').on('click', function() {
                renderOfficialTransitInputs(window.officialTransitPayload || {});
                switchToStep(3);
                $(this).removeClass('btn-outline-warning').addClass('btn-warning text-dark');
            });

            $('#add-purchase').on('click', function () {
                const nextIdx = $purchaseContainer.find('.purchase-item').length;
                $purchaseContainer.append(buildPurchaseRow(nextIdx));
                if (currentPeriodFlags.has_peak == 0) {
                    $purchaseContainer.find('.purchase-item:last .purchase-peak-container').hide();
                }
                if (currentPeriodFlags.has_friday == 0) {
                    $purchaseContainer.find('.purchase-item:last .friday-container').hide();
                }
                updateEnergyBalance();
            });

            $(document).on('click', '.remove-purchase-item', function () {
                $(this).closest('.purchase-item').remove();
                reindexPurchases();
                updateEnergyBalance();
            });

            $(document).on('input', '.official-energy-input, .official-transit-input', function() {
                syncOfficialDataToJson();
            });

            // رویداد ارسال نهایی فرم
            $('#consumption-form').on('submit', function (e) {
                if (window.isDuplicateConsumption) {
                    e.preventDefault();
                    switchToStep(1);
                    checkConsumptionDuplicate();
                    return false;
                }
                let allErrors = validateWizardForm();

                if (allErrors.length > 0) {
                    e.preventDefault();

                    let errorHtml = allErrors.map(err => `<li>مرحله ${err.step}: <b>${err.label}</b></li>`).join('');

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: '<span style="font-size: 15px; font-weight: 700; color: #842029;">نواقص در فرم ثبت</span>',
                            html: `
                                <div class="text-start fs-12 mt-2" style="direction: rtl; line-height: 1.8;">
                                    <p class="text-muted mb-2">جهت ثبت نهایی، موارد زیر باید تکمیل شوند:</p>
                                    <ul class="text-danger ps-3 mb-0">${errorHtml}</ul>
                                </div>
                            `,
                            confirmButtonText: 'انتقال به مرحله دارای نقص',
                            confirmButtonColor: '#143d2b'
                        }).then(() => {
                            let first = allErrors[0];
                            switchToStep(first.step);
                            setTimeout(() => {
                                first.field.addClass('is-invalid');
                                if (first.field.hasClass('select2-hidden-accessible')) {
                                    first.field.select2('open');
                                } else {
                                    first.field.focus();
                                    $('html, body').animate({
                                        scrollTop: first.field.offset().top - 120
                                    }, 400);
                                }
                            }, 250);
                        });
                    } else {
                        alert('لطفاً فرم را کامل کنید.');
                    }
                    return false;
                }

                syncOfficialDataToJson();
                $('.number-format').each(function () {
                    $(this).val(removeCommas($(this).val()));
                });
                reindexPurchases();
            });

            // حذف خطای قرمز با شروع تایپ
            $(document).on('input change', 'input, select', function () {
                $(this).removeClass('is-invalid');
            });
        });


        function calculateTotalActiveEnergy() {
            let mid    = parseFloat(removeCommas($('[name="all_mid_use"]').val())) || 0;
            let peak   = parseFloat(removeCommas($('[name="all_pik_use"]').val())) || 0;
            let low    = parseFloat(removeCommas($('[name="all_low_use"]').val())) || 0;
            let friday = parseFloat(removeCommas($('[name="all_friday_use"]').val())) || 0;

            let totalEnergy = mid + peak + low + friday;

            // ۱. آپدیت مصرف کل در نوار بنر و هدر کارت
            $('#banner-total-active').text(addCommas(Math.round(totalEnergy)));
            $('#total-active-energy').text(addCommas(Math.round(totalEnergy)));

            // ۲. محاسبه میانگین بار ساعتی (توان مصرفی معادل)
            let totalHours = currentPeriodHours.total || (
                (currentPeriodHours.mid || 0) +
                (currentPeriodHours.peak || 0) +
                (currentPeriodHours.low || 0) +
                (currentPeriodHours.friday || 0)
            );

            if (totalHours > 0) {
                let avgPower = Math.round((totalEnergy / totalHours) * 100) / 100;
                $('#banner-avg-power').text(addCommas(avgPower));
                $('#avg-active-power').text(addCommas(avgPower));
                $('#banner-hours-info').text(`ساعات کل دوره: ${addCommas(totalHours)} ساعت`);
            } else {
                $('#banner-avg-power').text('۰');
                $('#avg-active-power').text('۰');
                $('#banner-hours-info').text('ساعات دوره تعریف نشده');
            }

            // ۳. آپدیت درصد و سگمنت‌های نوار پیشرفت ترکیبی
            if (totalEnergy > 0) {
                let pMid  = Math.round((mid / totalEnergy) * 100);
                let pPeak = Math.round((peak / totalEnergy) * 100);
                let pLow  = Math.round((low / totalEnergy) * 100);
                let pFri  = Math.max(0, 100 - (pMid + pPeak + pLow)); // برای پر کردن دقیق ۱۰۰٪

                $('#bar-seg-mid').css('width', pMid + '%').attr('title', `میان‌بار: ${pMid}٪`);
                $('#bar-seg-peak').css('width', pPeak + '%').attr('title', `اوج‌بار: ${pPeak}٪`);
                $('#bar-seg-low').css('width', pLow + '%').attr('title', `کم‌بار: ${pLow}٪`);
                $('#bar-seg-friday').css('width', pFri + '%').attr('title', `جمعه: ${pFri}٪`);

                $('#pct-label-mid').text(pMid + '٪');
                $('#pct-label-peak').text(pPeak + '٪');
                $('#pct-label-low').text(pLow + '٪');
                $('#pct-label-friday').text(pFri + '٪');
            } else {
                $('#bar-seg-mid, #bar-seg-peak, #bar-seg-low, #bar-seg-friday').css('width', '0%');
                $('#pct-label-mid, #pct-label-peak, #pct-label-low, #pct-label-friday').text('۰٪');
            }
        }
    </script>


@endpush
