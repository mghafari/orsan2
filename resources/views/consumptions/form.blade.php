@extends('layouts.master')

@php
    $isEdit = $consumption->exists;
    $preselectedCustomerId = old('customer_id', $consumption->customer_id ?? request('customer_id'));
    $preselectedCustomer = $customers->firstWhere('id', $preselectedCustomerId);
    $initialBillingStructure = (int) old(
        'billing_structure_type',
        $consumption->billing_structure_type ?? ($preselectedCustomer->billing_structure_type ?? 1)
    );
@endphp

@section('title', $isEdit ? 'ویرایش کارکرد مصرف و صورتحساب‌ها' : 'ثبت کارکرد مصرف و صورتحساب‌ها')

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
        .fs-8 { font-size: 8px !important; }
        .fs-10 { font-size: 10px !important; }
        .fs-11 { font-size: 11px !important; }
        .fs-12 { font-size: 12px !important; }
        .fs-13 { font-size: 13px !important; }
        .fs-14 { font-size: 14px !important; }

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
        .extractor-card:hover:not(.extractor-disabled),
        .extractor-card.drag-over:not(.extractor-disabled) {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08);
            border-style: solid;
        }
        .extractor-card-energy {
            border-color: rgba(20, 61, 43, 0.28);
            background: linear-gradient(180deg, #ffffff 0%, #f4f8f5 100%);
        }
        .extractor-card-transit {
            border-color: rgba(133, 77, 14, 0.28);
            background: linear-gradient(180deg, #ffffff 0%, #fcf9f2 100%);
        }

        /* حالت غیرفعال و کمرنگ برای کارت ترانزیت در ساختار تک‌قبضه */
        .extractor-card.extractor-disabled {
            opacity: 0.45 !important;
            filter: grayscale(0.65);
            pointer-events: none;
            cursor: not-allowed;
            background: #f8fafc !important;
            border-color: #cbd5e1 !important;
            box-shadow: none !important;
            transform: none !important;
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
        }
        .btn-energy-gradient { background: linear-gradient(135deg, #143d2b 0%, #1f5940 100%); }
        .btn-transit-gradient { background: linear-gradient(135deg, #854d0e 0%, #b45309 100%); }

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
        .pulse-dot.success { background-color: #10b981; }
        .pulse-dot.processing { background-color: #3b82f6; }

        .ai-loading-skeleton {
            background: linear-gradient(90deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.3) 50%, rgba(255,255,255,0.1) 100%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
        }
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }

        /* نوار فشرده سوییچ ساختار صورتحساب */
        .structure-switch-bar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-right: 4px solid #143d2b;
            border-radius: 10px;
            padding: 10px 16px;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid py-4">

        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h4 class="fw-bold mb-1 text-dark">{{ $isEdit ? 'ویرایش کارکرد دوره، مصارف و صورتحساب‌ها' : 'ثبت کارکرد دوره، مصارف و صورتحساب‌ها' }}</h4>
                @if($isEdit)
                    <span class="text-muted fs-13">مشترک: <strong>{{ $consumption->customer->name ?? '-' }}</strong> | دوره: <strong>{{ $consumption->period->name ?? ($consumption->period->year . '/' . $consumption->period->month) }}</strong></span>
                @else
                    <span class="text-muted fs-13">فرآیند ۳ مرحله‌ای ثبت اطلاعات پایه، ارقام مصرفی کنتور، قراردادهای خرید و ممیزی مالی</span>
                @endif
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

        <form action="{{ $isEdit ? route('consumptions.update', $consumption->id) : route('consumptions.store') }}"
              method="POST" id="consumption-form" enctype="multipart/form-data" novalidate>
            @csrf
            @if($isEdit)
                @method('PUT')
            @else
                <input type="hidden" name="used_ai_extraction" value="{{ old('used_ai_extraction') === '1' ? '1' : '0' }}">
            @endif

            <input type="hidden" name="temp_energy_bill_file" id="temp_energy_bill_file">
            <input type="hidden" name="temp_transit_bill_file" id="temp_transit_bill_file">
            <input type="hidden" name="official_energy_data" id="official_energy_data">
            <input type="hidden" name="official_transit_data" id="official_transit_data">
            <input type="hidden" name="billing_structure_type" id="billing_structure_type" value="{{ $initialBillingStructure }}">

            <input type="file" id="ai-energy-file" class="d-none" accept=".pdf,.png,.jpg,.jpeg">
            <input type="file" id="ai-transit-file" class="d-none" accept=".pdf,.png,.jpg,.jpeg">

            {{-- ۱. سوییچ فشرده ساختار صدور صورتحساب (پیش‌فرض از جدول مشترک) --}}
            <div class="structure-switch-bar shadow-sm mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="ri-git-branch-line text-success fs-16"></i>
                    <span class="fw-bold fs-13 text-dark">ساختار صدور صورتحساب:</span>
                    <span id="billing-structure-badge" class="badge bg-success-subtle text-success border border-success-subtle fs-11">
                        {{ $initialBillingStructure === 2 ? 'قبض واحد تجمیعی (تک‌صورتحساب)' : 'دو قبض مجزا (انرژی و ترانزیت)' }}
                    </span>
                </div>

                <div class="form-check form-switch d-flex align-items-center gap-2 m-0">
                    <input class="form-check-input ms-0"
                           type="checkbox"
                           role="switch"
                           id="billing_structure_switch"
                           {{ $initialBillingStructure === 2 ? 'checked' : '' }}
                           style="cursor: pointer; width: 2.6em; height: 1.35em;">
                    <label class="form-check-label fs-12 fw-semibold text-dark me-2" for="billing_structure_switch" style="cursor: pointer;">
                        قبض واحد تجمیعی (ترانزیت داخل قبض انرژی)
                    </label>
                </div>
            </div>

            <ul class="nav nav-pills nav-justified wizard-steps gap-2 mb-4" id="wizardTabs" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active" id="step1-tab" data-bs-toggle="pill" data-bs-target="#step1-content" type="button">
                        <span class="step-num">۱</span>
                        <span>اسناد، استخراج هوشمند و انتخاب مشترک</span>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="step2-tab" data-bs-toggle="pill" data-bs-target="#step2-content" type="button">
                        <span class="step-num">۲</span>
                        <span>مصارف کنتور و ردیف‌های خرید انرژی</span>
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="step3-tab" data-bs-toggle="pill" data-bs-target="#step3-content" type="button">
                        <span class="step-num">۳</span>
                        <span>ممیزی و ارقام رسمی صورتحساب‌ها</span>
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="wizardTabContent">

                {{-- مرحله ۱ --}}
                <div class="tab-pane fade show active" id="step1-content" role="tabpanel">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3 border-0 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar avatar-sm rounded-3 bg-dark text-white d-inline-flex align-items-center justify-content-center" style="background: #143d2b !important;">
                                    <i class="ri-sparkling-fill fs-14 text-warning"></i>
                                </span>
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark fs-13">موتور پردازش و هوش مصنوعی اسناد برق</h6>
                                    <span class="text-muted fs-11">{{ $isEdit ? 'در صورت نیاز می‌توانید سند جدید بارگذاری کنید تا ارقام جایگزین شوند' : 'صورتحساب‌ها را رها کنید یا با یک کلیک استخراج و تطبیق دهید' }}</span>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-success" id="btn-manual-energy">
                                    <i class="ri-edit-line me-1"></i> مشاهده اقلام انرژی
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-warning" id="btn-manual-transit">
                                    <i class="ri-edit-line me-1"></i> مشاهده اقلام ترانزیت
                                </button>
                            </div>
                        </div>

                        <div class="card-body p-4">
                            <div class="row g-4">
                                {{-- کارت اول: انرژی / انرژی و ترانزیت --}}
                                <div class="col-lg-6" id="energy-card-wrapper">
                                    <div class="extractor-card extractor-card-energy" id="drop-zone-energy">
                                        <div class="d-flex align-items-start justify-content-between mb-3">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="p-2 rounded-3 bg-success-subtle text-success">
                                                    <i class="ri-file-chart-line fs-20"></i>
                                                </div>
                                                <div>
                                                    <h6 class="fw-bold text-dark fs-13 mb-0" id="energy-card-title">صورتحساب رسمی انرژی</h6>
                                                    <span class="fs-11 text-muted" id="energy-card-subtitle">قبض شرکت توزیع / برق منطقه‌ای</span>
                                                </div>
                                            </div>
                                            <span class="status-pill bg-light text-secondary border" id="energy-status-badge">
                                                <span class="pulse-dot {{ $energyBill ? 'success' : 'idle' }}" id="energy-dot"></span>
                                                <span id="energy-status-text">{{ $energyBill ? 'سند ثبت شده دارد' : 'آماده بارگذاری' }}</span>
                                            </span>
                                        </div>
                                        <button type="button" class="btn-extractor-action btn-energy-gradient" id="btn-trigger-energy">
                                            <i class="ri-cpu-line fs-16"></i>
                                            <span id="energy-btn-text">{{ $isEdit ? 'بارگذاری مجدد و استخراج قبض انرژی' : 'بارگذاری و استخراج هوشمند قبض انرژی' }}</span>
                                        </button>
                                        <div class="progress mt-2 d-none" id="ai-energy-prog-bar" style="height: 4px;">
                                            <div class="progress-bar bg-success ai-loading-skeleton" style="width: 100%"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- کارت دوم: ترانزیت (در حالت تک‌قبضه کمرنگ و غیرفعال می‌شود و حذف نمی‌شود) --}}
                                <div class="col-lg-6" id="transit-card-wrapper">
                                    <div class="extractor-card extractor-card-transit" id="drop-zone-transit">
                                        <div class="d-flex align-items-start justify-content-between mb-3">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="p-2 rounded-3 bg-warning-subtle text-warning-emphasis">
                                                    <i class="ri-route-line fs-20"></i>
                                                </div>
                                                <div>
                                                    <h6 class="fw-bold text-dark fs-13 mb-0">صورتحساب ترانزیت شبکه</h6>
                                                    <span class="fs-11 text-muted">حق‌العمل عبور برق شبکه</span>
                                                </div>
                                            </div>
                                            <span class="status-pill bg-light text-secondary border" id="transit-status-badge">
                                                <span class="pulse-dot {{ $transitBill ? 'success' : 'idle' }}" id="transit-dot"></span>
                                                <span id="transit-status-text">{{ $transitBill ? 'سند ثبت شده دارد' : 'آماده بارگذاری' }}</span>
                                            </span>
                                        </div>
                                        <button type="button" class="btn-extractor-action btn-transit-gradient" id="btn-trigger-transit">
                                            <i class="ri-cpu-line fs-16"></i>
                                            <span id="transit-btn-text">{{ $isEdit ? 'بارگذاری مجدد و استخراج ترانزیت' : 'بارگذاری و استخراج هوشمند ترانزیت' }}</span>
                                        </button>
                                        <div class="progress mt-2 d-none" id="ai-transit-prog-bar" style="height: 4px;">
                                            <div class="progress-bar bg-warning ai-loading-skeleton" style="width: 100%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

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
                                    <select name="customer_id" id="customer_id" class="form-select" required>
                                        <option value="">انتخاب مشترک...</option>
                                        @foreach($customers as $customer)
                                            <option value="{{ $customer->id }}"
                                                    data-contract-power="{{ $customer->contracted_demand }}"
                                                    data-billing-structure="{{ $customer->billing_structure_type ?? 1 }}"
                                                    data-bill-identifier="{{ $customer->bill_identifier ?? '' }}"
                                                    data-customer-name="{{ $customer->name }}"
                                                {{ (string) $preselectedCustomerId === (string) $customer->id ? 'selected' : '' }}>
                                                {{ $customer->name }} (شناسه: {{ $customer->bill_identifier ?? 'ندارد' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fs-13 fw-semibold">انتخاب دوره مصرف <span class="text-danger">*</span></label>
                                    <select name="period_id" id="period_id" class="form-select searchable-select" required>
                                        <option value="">انتخاب دوره...</option>
                                        @foreach($activePeriods as $period)
                                            <option value="{{ $period->id }}"
                                                    data-year="{{ $period->year ?? '' }}"
                                                    data-month="{{ $period->month ?? '' }}"
                                                {{ (string) old('period_id', $consumption->period_id) === (string) $period->id ? 'selected' : '' }}>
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
                                                <span id="duplicate-alert-text">برای این مشترک در این دوره قبلاً اطلاعات مصرف و صورتحساب ثبت شده است!</span>
                                            </div>
                                        </div>
                                        <a href="#" id="duplicate-edit-link" class="btn btn-sm btn-danger px-3">
                                            <i class="ri-edit-box-line me-1"></i> مشاهده و ویرایش رکورد موجود
                                        </a>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label fs-12 text-muted mb-0" id="label-manual-energy-file">فایل پیوست قبض انرژی:</label>
                                        <span class="badge bg-success-subtle text-success fs-10 d-none" id="ai-attached-energy-tag">
                                            <i class="ri-check-line"></i> بارگذاری‌شده از بخش هوشمند
                                        </span>
                                    </div>
                                    <div class="input-group input-group-sm">
                                        <input type="file" name="manual_energy_file" id="manual_energy_file" class="form-control" accept=".pdf,.png,.jpg,.jpeg">
                                        @if($energyBill && $energyBill->file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($energyBill->file_path))
                                            <a href="{{ asset('storage/' . $energyBill->file_path) }}" target="_blank" class="btn btn-outline-success d-inline-flex align-items-center gap-1" title="مشاهده">
                                                <i class="ri-eye-line"></i> مشاهده
                                            </a>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-md-6" id="manual-transit-file-wrapper">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label fs-12 text-muted mb-0">فایل پیوست فاکتور ترانزیت:</label>
                                        <span class="badge bg-warning-subtle text-warning-emphasis fs-10 d-none" id="ai-attached-transit-tag">
                                            <i class="ri-check-line"></i> بارگذاری‌شده از بخش هوشمند
                                        </span>
                                    </div>
                                    <div class="input-group input-group-sm">
                                        <input type="file" name="manual_transit_file" id="manual_transit_file" class="form-control" accept=".pdf,.png,.jpg,.jpeg">
                                        @if($transitBill && $transitBill->file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($transitBill->file_path))
                                            <a href="{{ asset('storage/' . $transitBill->file_path) }}" target="_blank" class="btn btn-outline-warning d-inline-flex align-items-center gap-1 text-dark" title="مشاهده">
                                                <i class="ri-eye-line"></i> مشاهده
                                            </a>
                                        @endif
                                    </div>
                                </div>

                                {{-- سوییچ تنظیم شمول تعدیل در مالیات و عوارض --}}
                                <div class="col-md-12 mt-3 pt-3 border-top">
                                    <div class="form-check form-switch d-flex align-items-center gap-2">
                                        <input class="form-check-input ms-0" type="checkbox" role="switch"
                                               name="adjustment_type" id="adjustment_type" value="1"
                                               {{ old('adjustment_type', $consumption->adjustment_type ?? 1) == 1 ? 'checked' : '' }}
                                               style="cursor: pointer; width: 2.5em; height: 1.3em;">
                                        <label class="form-check-label fs-13 fw-semibold text-dark me-2" for="adjustment_type" style="cursor: pointer;">
                                            محاسبه تعدیل بهای برق در عوارض و مالیات ارزش افزوده
                                        </label>
                                        <span class="badge bg-light text-muted border fs-11">
                                            پیش‌فرض: فعال (تعدیل دوره مشمول مالیات و عوارض می‌شود)
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mb-4">
                        <button type="button" class="btn btn-primary px-4 btn-next-step" data-next="2">
                            مرحله بعد: مصارف کنتور و خریدها <i class="ri-arrow-left-line ms-1"></i>
                        </button>
                    </div>
                </div>

                {{-- مرحله ۲ --}}
                <div class="tab-pane fade" id="step2-content" role="tabpanel">

                    {{-- نوار پایش مصرف کل و توان مصرفی --}}
                    <div class="card border-0 shadow-sm mb-4 overflow-hidden rounded-3" style="background: linear-gradient(135deg, #0e2b1e 0%, #143d2b 60%, #1f5940 100%); color: #ffffff;">
                        <div class="card-body p-3 p-md-4">
                            <div class="row align-items-center g-3">
                                <div class="col-lg-4 col-md-6 border-end-md border-white-10">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="p-3 rounded-3 d-flex align-items-center justify-content-center" style="background: rgba(255, 255, 255, 0.12); width: 54px; height: 54px;">
                                            <i class="ri-flashlight-fill fs-24 text-warning"></i>
                                        </div>
                                        <div>
                                            <span class="fs-12 text-white-50 d-block mb-1">مجموع انرژی مصرفی دوره (اکتیو)</span>
                                            <div class="d-flex align-items-baseline gap-2">
                                                <h3 class="fw-bolder mb-0 font-monospace text-white" id="banner-total-active">۰</h3>
                                                <span class="fs-12 text-white-50">kWh</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-4 col-md-6 border-end-lg border-white-10">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="p-3 rounded-3 d-flex align-items-center justify-content-center" style="background: rgba(255, 255, 255, 0.12); width: 54px; height: 54px;">
                                            <i class="ri-dashboard-2-line fs-24 text-info"></i>
                                        </div>
                                        <div>
                                            <span class="fs-12 text-white-50 d-block mb-1">میانگین بار توان مصرفی</span>
                                            <div class="d-flex align-items-baseline gap-2">
                                                <h3 class="fw-bolder mb-0 font-monospace text-white" id="banner-avg-power">۰</h3>
                                                <span class="fs-12 text-white-50">kW</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-4 col-12">
                                    <div class="d-flex flex-column gap-2">
                                        <div class="d-flex justify-content-between fs-11 text-white-50">
                                            <span>ترکیب مصارف بازه‌ها:</span>
                                            <span id="banner-hours-info" class="text-white-50">ساعات دوره: ۰ ساعت</span>
                                        </div>
                                        <div class="progress rounded-pill overflow-hidden bg-black-25" style="height: 10px; background: rgba(0, 0, 0, 0.3);">
                                            <div id="bar-seg-mid" class="progress-bar bg-primary" role="progressbar" style="width: 0%;"></div>
                                            <div id="bar-seg-peak" class="progress-bar bg-danger" role="progressbar" style="width: 0%;"></div>
                                            <div id="bar-seg-low" class="progress-bar bg-success" role="progressbar" style="width: 0%;"></div>
                                            <div id="bar-seg-friday" class="progress-bar bg-warning" role="progressbar" style="width: 0%;"></div>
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
                                    <input type="text" inputmode="decimal" name="all_mid_use" class="form-control number-format calc-total" value="{{ old('all_mid_use', $consumption->all_mid_use ?? 0) }}" required dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">اوج‌بار / پیک (kWh) <span class="text-danger">*</span></label>
                                    <input type="text" inputmode="decimal" name="all_pik_use" class="form-control number-format calc-total" value="{{ old('all_pik_use', $consumption->all_pik_use ?? 0) }}" required dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">کم‌بار (kWh) <span class="text-danger">*</span></label>
                                    <input type="text" inputmode="decimal" name="all_low_use" class="form-control number-format calc-total" value="{{ old('all_low_use', $consumption->all_low_use ?? 0) }}" required dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6 friday-container">
                                    <label class="form-label fs-12 mb-1">جمعه / تعطیل (kWh)</label>
                                    <input type="text" inputmode="decimal" name="all_friday_use" class="form-control number-format calc-total" value="{{ old('all_friday_use', $consumption->all_friday_use ?? 0) }}" dir="ltr">
                                </div>

                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">راکتیو (kVARh)</label>
                                    <input type="text" inputmode="decimal" name="reactive_use" class="form-control number-format" value="{{ old('reactive_use', $consumption->reactive_use ?? 0) }}" dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">قدرت قراردادی (kW)</label>
                                    <input type="text" inputmode="decimal" name="contract_power" id="contract_power" class="form-control number-format" value="{{ old('contract_power', $consumption->contract_power ?? 0) }}" dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">قدرت مصرفی / دیماند (kW)</label>
                                    <input type="text" inputmode="decimal" name="use_power" class="form-control number-format" value="{{ old('use_power', $consumption->use_power ?? 0) }}" dir="ltr">
                                </div>

                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">بدهی قبلی قبض انرژی (ریال)</label>
                                    <input type="text" inputmode="decimal" name="debt" class="form-control number-format" value="{{ old('debt', $consumption->debt ?? 0) }}" dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">تعدیل بهای برق (انرژی، ریال)</label>
                                    <input type="text" inputmode="decimal" name="adjustment" class="form-control number-format" value="{{ old('adjustment', $consumption->adjustment ?? 0) }}" dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label for="transit_debt" class="form-label fs-12 mb-1">بدهی ترانزیت (ریال)</label>
                                    <input type="text" inputmode="decimal" id="transit_debt" name="transit_debt" class="form-control number-format" value="{{ old('transit_debt', $consumption->transit_debt ?? 0) }}" dir="ltr">
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <label class="form-label fs-12 mb-1">تعدیل بهای برق (ترانزیت، ریال)</label>
                                    <input type="text" inputmode="decimal" name="transit_adjustment" class="form-control number-format" value="{{ old('transit_adjustment', $consumption->transit_adjustment ?? 0) }}" dir="ltr">
                                </div>

                                {{-- کادر شرطی معافیت از جریمه تجاوز دیماند --}}
                                <div class="col-12 d-none" id="abuse-penalty-wrapper">
                                    <div class="p-3 border border-warning-subtle rounded-3 bg-warning-subtle bg-opacity-25 shadow-sm">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="p-2 rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                                    <i class="ri-alert-fill fs-18"></i>
                                                </div>
                                                <div>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <h6 class="fw-bold mb-0 text-dark fs-13">هشدار تجاوز از قدرت قراردادی</h6>
                                                        <span class="badge bg-danger-subtle text-danger font-monospace fs-11" id="abuse-diff-badge">مازاد: ۰ kW</span>
                                                    </div>
                                                    <span class="fs-12 text-muted d-block mt-1">
                                                        دیماند مصرفی از قدرت مجاز تجاوز کرده است. در صورت معافیت مشترک (طرح‌های پیک‌سایی یا دوره‌های راه‌اندازی)، سوییچ زیر را غیرفعال کنید.
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="form-check form-switch d-flex align-items-center gap-2 m-0">
                                                <input type="hidden" name="apply_abuse_penalty" value="0">
                                                <input class="form-check-input ms-0" type="checkbox" role="switch"
                                                       name="apply_abuse_penalty" id="apply_abuse_penalty" value="1"
                                                       {{ old('apply_abuse_penalty', $consumption->apply_abuse_penalty ?? true) ? 'checked' : '' }}
                                                       style="cursor: pointer; width: 2.6em; height: 1.35em;">
                                                <label class="form-check-label fs-12 fw-bold text-dark me-2" for="apply_abuse_penalty" style="cursor: pointer;">
                                                    اعمال جریمه تجاوز از قدرت در صورتحساب
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ویجت تراز انرژی --}}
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

                {{-- مرحله ۳ --}}
                <div class="tab-pane fade" id="step3-content" role="tabpanel">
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
                            <div id="energy-financial-section" class="mb-4">
                                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                                    <span class="fw-bold text-success fs-13" id="financial-section-title">اقلام رسمی صورتحساب انرژی شبکه</span>
                                    <span class="fs-11 text-muted" id="financial-section-subtitle">ذخیره تفکیک‌شده در جدول official_bill_items</span>
                                </div>
                                <div class="row g-3" id="official-energy-items"></div>
                            </div>

                            <div id="transit-financial-section" class="mb-2 transit-only-section">
                                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                                    <span class="fw-bold text-warning-emphasis fs-13">اقلام رسمی صورتحساب ترانزیت شبکه</span>
                                    <span class="fs-11 text-muted">تفکیک نرخ، مالیات و تعدیلات مستقل ترانزیت</span>
                                </div>
                                <div class="row g-3" id="official-transit-items"></div>
                            </div>
                        </div>
                    </div>

                    @include('consumptions.partials.extra-items')
                    <div class="d-flex justify-content-between mb-5">
                        <button type="button" class="btn btn-outline-secondary px-4 btn-prev-step" data-prev="2">
                            <i class="ri-arrow-right-line me-1"></i> مرحله قبل
                        </button>
                        <button type="submit" class="btn btn-success px-5 fw-bold" id="btn-submit-form">
                            <i class="ri-save-line me-1"></i> {{ $isEdit ? 'ذخیره تغییرات صورتحساب‌ها' : 'تایید نهایی و ثبت اطلاعات' }}
                        </button>
                    </div>
                </div>

            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <link rel="stylesheet" href="{{ asset('assets/libs/sweetalert2/sweetalert2.min.css') }}">
    <script src="{{ asset('assets/libs/sweetalert2/sweetalert2.min.js') }}"></script>
    <script>
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    </script>

    <script>
        window.isEditMode = {{ $isEdit ? 'true' : 'false' }};
        window.officialEnergyPayload = @json($existingEnergyFinancials ?? (object)[]);
        window.officialTransitPayload = @json($existingTransitFinancials ?? (object)[]);
        const existingPurchasesData = @json($consumption->purchases ?? []);

        let currentPeriodHours = { mid: 0, peak: 0, low: 0, friday: 0, total: 0 };
        let currentPeriodFlags = { has_peak: 1, has_friday: 1 };

        const purchaseOptions = @json(defined('\App\Models\Purchase::TYPE_TITLE') ? \App\Models\Purchase::TYPE_TITLE : null) || {
            1: 'قرارداد دوجانبه',
                2: 'خرید از بورس انرژی',
                3: 'خرید از بورس سبز (تابلوی سبز)',
                4: 'انرژی خریداری شده تحت مالکیت سرمایه‌گذار',
                5: 'انرژی خریداری شده غیر تحت مالکیت سرمایه‌گذار',
                6: 'تابلوی برق آزاد',
                7: 'برق تضمینی',
                8: 'انرژی خریداری شده از نیروگاه مقیاس کوچک',
                9: 'طرح قطع‌نشو',
                10: 'گواهی صرفه‌جویی'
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
            { key: 'adjustment',         label: 'تعدیلات صورتحساب انرژی' },
            { key: 'debt',               label: 'بدهکار / بستانکاری قبلی صورتحساب' },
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

        const officialUnifiedFields = [
            { key: 'transit_debt',       label: 'بدهی / بستانکاری قبلی ترانزیت' },
            { key: 'energy_price',       label: 'بهای انرژی تامین شده شبکه (نیابت)' },
            { key: 'difference_price',   label: 'مابه‌التفاوت اجرای مقررات' },
            { key: 'renewable_price',    label: 'ماده ۱۶ جهش تولید (تجدیدپذیر)' },
            { key: 'fuel_price',         label: 'سوخت نیروگاهی (تبصره ۱۴)' },
            { key: 'transit_cost',       label: 'هزینه ترانزیت در قبض' },
            { key: 'transit_rate',       label: 'نرخ ترانزیت (ریال)' },
            { key: 'abonman',            label: 'آبونمان' },
            { key: 'abuse_power_price',  label: 'تجاوز از قدرت (دیماند)' },
            { key: 'reactive_price',     label: 'بهای توان راکتیو' },
            { key: 'unused_deduction',   label: 'بستانکاری بازخرید عدم مصرف' },
            { key: 'tax',                label: 'مالیات بر ارزش افزوده تجمیعی (۱۰٪)' },
            { key: 'charge',             label: 'عوارض برق تجمیعی (۱۰٪)' },
            { key: 'current_total',      label: 'صورتحساب دوره جاری' },
            { key: 'adjustment',         label: 'تعدیلات صورتحساب انرژی' },
            { key: 'transit_adjustment', label: 'تعدیلات ترانزیت در قبض واحد' },
            { key: 'debt',               label: 'بدهکار / بستانکاری قبلی صورتحساب' },
            { key: 'total_payable',      label: 'مبلغ کل قابل پرداخت قبض واحد', highlight: true }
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

        @php
            $customersCatalog = $customers->map(function ($c) {
                return [
                    'id'              => (string) $c->id,
                    'name'            => $c->name,
                    'bill_identifier' => preg_replace('/\D/', '', (string) ($c->bill_identifier ?? '')),
                ];
            })->values();

            $periodsCatalog = $activePeriods->map(function ($p) {
                $label = $p->name ?? ($p->year . '/' . str_pad($p->month, 2, '0', STR_PAD_LEFT));
                return [
                    'id'    => (string) $p->id,
                    'year'  => (int) ($p->year ?? 0),
                    'month' => (int) ($p->month ?? 0),
                    'label' => 'دوره ' . $label,
                ];
            })->values();
        @endphp

        // ذخیره فهرست اولیه مشترکین و دوره‌ها پیش از تغییر DOM توسط Choices.js
        const initialCustomersCatalog = @json($customersCatalog);
        const initialPeriodsCatalog = @json($periodsCatalog);

        /**
         * انتساب قطعی مقدار به دراپ‌داون (سازگار کامل با Choices.js و Select استاندارد)
         */
        function setSelectValueSafely(selectId, value, fallbackLabel = null) {
            if (value === null || value === undefined || value === '') return false;
            const el = document.getElementById(selectId);
            if (!el) return false;

            const strVal = String(value);

            if (el.choicesInstance) {
                // ۱. انتخاب مستقیم از مخزن داخلی Choices.js
                el.choicesInstance.setChoiceByValue(strVal);

                // ۲. اگر گزینه در لیست اولیه نبود (مثلاً دوره غیرفعال) و عنوان جایگزین داشتیم، اضافه و انتخاب شود
                if (String(el.value) !== strVal && fallbackLabel) {
                    el.choicesInstance.setChoices(
                        [{ value: strVal, label: fallbackLabel, selected: true }],
                        'value',
                        'label',
                        false
                    );
                    el.choicesInstance.setChoiceByValue(strVal);
                }
            } else {
                // حالت عادی بدون Choices.js
                let optionEl = Array.from(el.options).find(opt => String(opt.value) === strVal);
                if (!optionEl && fallbackLabel) {
                    optionEl = new Option(fallbackLabel, strVal, true, true);
                    el.add(optionEl);
                }
                if (optionEl) {
                    el.value = strVal;
                }
            }

            if (String(el.value) !== strVal) {
                return false;
            }

            // اجرای رویداد change برای اعمال قدرت قراردادی، ساختار قبض، ساعات دوره و بررسی تکراری بودن
            el.dispatchEvent(new Event('change', { bubbles: true }));

            // افکت بصری تایید انتخاب خودکار روی کادر Choices
            const wrapper = el.closest('.choices') || el;
            wrapper.classList.add('ai-glow-active');
            setTimeout(() => wrapper.classList.remove('ai-glow-active'), 2000);

            return true;
        }

        /**
         * تطبیق و انتخاب خودکار مشترک و دوره پس از استخراج هوش مصنوعی
         */
        function autoSelectCustomerAndPeriodFromAi(response, rootData, extracted) {
            if (window.isEditMode) return;

            const persianMonths = {
                1: 'فروردین', 2: 'اردیبهشت', 3: 'خرداد', 4: 'تیر',
                5: 'مرداد', 6: 'شهریور', 7: 'مهر', 8: 'آبان',
                9: 'آذر', 10: 'دی', 11: 'بهمن', 12: 'اسفند'
            };

            // ۱. شناسایی و انتخاب مشترک
            let matchedCustomerId = response.customer_id
                || rootData.customer_id
                || extracted.customer_id
                || null;

            const rawBillId = response.bill_identifier
                || rootData.bill_identifier
                || extracted.bill_identifier
                || extracted.bill_id
                || '';
            const billId   = faToEn(String(rawBillId)).replace(/\D/g, '');
            const custName = String(extracted.customer_name || extracted.subscriber_name || '').trim();

            if (!matchedCustomerId && (billId || custName)) {
                const foundCust = initialCustomersCatalog.find(c => {
                    if (billId && c.bill_identifier && c.bill_identifier === billId) return true;
                    if (custName && custName.length >= 3 && c.name && c.name.includes(custName)) return true;
                    return false;
                });
                if (foundCust) {
                    matchedCustomerId = foundCust.id;
                }
            }

            if (matchedCustomerId) {
                setSelectValueSafely('customer_id', matchedCustomerId);
            } else if (billId && typeof toastr !== 'undefined') {
                if (response.access_denied_customer || extracted.access_denied_customer) {
                    toastr.warning(`مشترک با شناسه قبض ${billId} در زیرمجموعه کاربری شما تعریف نشده است.`);
                } else {
                    toastr.info(`مشترکی با شناسه قبض ${billId} یافت نشد؛ لطفاً مشترک را به صورت دستی انتخاب کنید.`);
                }
            }

            // ۲. شناسایی و انتخاب دوره صورتحساب
            let matchedPeriodId = response.period_id
                || rootData.period_id
                || extracted.period_id
                || null;

            const yearNum  = parseInt(faToEn(String(extracted.year || extracted.period_year || '')).replace(/\D/g, ''), 10) || 0;
            const monthNum = parseInt(faToEn(String(extracted.month || extracted.period_month || '')).replace(/\D/g, ''), 10) || 0;

            if (!matchedPeriodId && yearNum > 0 && monthNum >= 1 && monthNum <= 12) {
                const foundPeriod = initialPeriodsCatalog.find(p => p.year === yearNum && p.month === monthNum);
                if (foundPeriod) {
                    matchedPeriodId = foundPeriod.id;
                }
            }

            if (matchedPeriodId) {
                const fallbackPeriodLabel = (yearNum && monthNum)
                    ? `دوره ${persianMonths[monthNum] || monthNum} ${yearNum}`
                    : `دوره شماره ${matchedPeriodId}`;

                setSelectValueSafely('period_id', matchedPeriodId, fallbackPeriodLabel);
            }
        }

        /**
         * قرار دادن خودکار فایل بارگذاری‌شده در بخش هوش مصنوعی داخل فیلد فایل پیوست
         */
        function assignFileToManualInput(inputId, badgeId, file) {
            const inputEl = document.getElementById(inputId);
            if (!inputEl || !file) return;

            try {
                const dt = new DataTransfer();
                dt.items.add(file);
                inputEl.files = dt.files;

                if (badgeId) {
                    $(`#${badgeId}`).removeClass('d-none');
                }
            } catch (err) {
                console.warn('امکان انتساب خودکار فایل به input وجود نداشت:', err);
            }
        }

        function syncOfficialDataToJson() {
            let energyData = Object.assign({}, window.officialEnergyPayload || {});
            $('.official-energy-input').each(function() {
                let key = $(this).data('key');
                if (key) {
                    let val = removeCommas($(this).val());
                    energyData[key] = val !== '' ? (parseFloat(val) || 0) : (['renewable_price', 'tax', 'adjustment', 'transit_adjustment'].includes(key) ? null : 0);
                }
            });
            window.officialEnergyPayload = energyData;
            ensureHiddenInput('official_energy_data', JSON.stringify(energyData));

            let currentStruct = parseInt($('#billing_structure_type').val(), 10);
            if (currentStruct === 1) {
                let transitData = Object.assign({}, window.officialTransitPayload || {});
                $('.official-transit-input').each(function() {
                    let key = $(this).data('key');
                    if (key) {
                        let val = removeCommas($(this).val());
                        transitData[key] = val !== '' ? (parseFloat(val) || 0) : (key === 'transit_adjustment' ? null : 0);
                    }
                });
                window.officialTransitPayload = transitData;
                ensureHiddenInput('official_transit_data', JSON.stringify(transitData));
            } else {
                ensureHiddenInput('official_transit_data', JSON.stringify({}));
            }
        }

        function renderOfficialFinancialInputs(fin, isUnified = false) {
            fin = Object.assign({}, fin || {});
            if (fin.debt === undefined || fin.debt === null) {
                fin.debt = parseFloat(removeCommas($('[name="debt"]').val())) || 0;
            }

            let fields = isUnified ? officialUnifiedFields : officialEnergyFields;
            let html = '';

            fields.forEach(item => {
                let val = fin[item.key] !== undefined && fin[item.key] !== null ? addCommas(fin[item.key]) : (['renewable_price', 'tax', 'adjustment', 'transit_adjustment'].includes(item.key) ? '' : '0');
                let borderClass = item.highlight ? 'border-success bg-success-subtle fw-bold text-success' : 'border-light-subtle';

                html += `
        <div class="col-xl-3 col-md-4 col-sm-6">
            <label class="form-label fs-11 text-muted mb-1 d-block text-truncate" title="${item.label}">${item.label}</label>
            <div class="input-group input-group-sm">
                <input type="text" inputmode="decimal"
                       class="form-control number-format official-energy-input font-monospace text-start ${borderClass}"
                       data-key="${item.key}" value="${val}" dir="ltr">
                ${['adjustment', 'transit_adjustment'].includes(item.key) ? '<button type="button" class="btn btn-outline-primary btn-sm" data-apply-extra="' + item.label + '">اعمال در محاسبه</button>' : ''}
                <span class="input-group-text fs-10 px-1 bg-light text-muted">ریال</span>
            </div>
        </div>`;
            });

            $('#official-energy-items').html(html);
            syncOfficialDataToJson();
        }

        function renderOfficialTransitInputs(fin) {
            fin = fin || {};
            let html = '';
            officialTransitFields.forEach(item => {
                let val = fin[item.key] !== undefined && fin[item.key] !== null ? addCommas(fin[item.key]) : (item.key === 'transit_adjustment' ? '' : '0');
                let borderClass = item.highlight ? 'border-warning bg-warning-subtle fw-bold text-dark' : 'border-light-subtle';
                let unit = item.key === 'transit_kwh' ? 'kWh' : 'ریال';

                html += `
                <div class="col-xl-3 col-md-4 col-sm-6">
                    <label class="form-label fs-11 text-muted mb-1 d-block text-truncate" title="${item.label}">${item.label}</label>
                    <div class="input-group input-group-sm">
                        <input type="text" inputmode="decimal"
                               class="form-control number-format official-transit-input font-monospace text-start ${borderClass}"
                               data-key="${item.key}" value="${val}" dir="ltr">
                        ${item.key === 'transit_adjustment' ? '<button type="button" class="btn btn-outline-primary btn-sm" data-apply-extra="تعدیلات ترانزیت">اعمال در محاسبه</button>' : ''}
                        <span class="input-group-text fs-10 px-1 bg-light text-muted">${unit}</span>
                    </div>
                </div>`;
            });

            $('#official-transit-items').html(html);
            syncOfficialDataToJson();
        }

        /**
         * مدیریت وضعیت سوییچ ساختار صورتحساب (دو قبض مجزا یا قبض واحد تجمیعی)
         */
        function handleBillingStructureChange(structureType) {
            structureType = parseInt(structureType, 10) === 2 ? 2 : 1;

            $('#billing_structure_type').val(structureType);
            document.getElementById('billing_structure_type').dispatchEvent(new Event('extra-targets-changed'));
            $('#billing_structure_switch').prop('checked', structureType === 2);

            if (structureType === 2) {
                $('#billing-structure-badge')
                    .removeClass('bg-success-subtle text-success border-success-subtle')
                    .addClass('bg-warning-subtle text-warning-emphasis border-warning-subtle')
                    .text('قبض واحد تجمیعی (تک‌صورتحساب)');

                $('#drop-zone-transit').addClass('extractor-disabled');
                $('#btn-trigger-transit').prop('disabled', true);
                $('#transit-status-text').text('غیرفعال (تجمیعی در قبض واحد)');
                $('#btn-manual-transit').prop('disabled', true).addClass('opacity-50');
                $('#manual-transit-file-wrapper').addClass('opacity-50');
                $('#manual_transit_file').prop('disabled', true);

                $('#energy-card-title').text('صورتحساب واحد انرژی و ترانزیت');
                $('#energy-card-subtitle').text('قبض واحد شرکت توزیع / برق منطقه‌ای');
                $('#energy-btn-text').text(
                    window.isEditMode
                        ? 'بارگذاری مجدد و استخراج قبض انرژی و ترانزیت'
                        : 'بارگذاری و استخراج هوشمند قبض انرژی و ترانزیت'
                );
                $('#btn-manual-energy').html('<i class="ri-edit-line me-1"></i> مشاهده اقلام قبض واحد');
                $('#label-manual-energy-file').text('فایل پیوست قبض انرژی و ترانزیت:');
                $('#financial-section-title').text('اقلام رسمی صورتحساب واحد (انرژی و ترانزیت)');
                $('#financial-section-subtitle').text('شامل اقلام انرژی، ترانزیت و مالیات تجمیعی');

                $('.transit-only-section').slideUp(180);
                renderOfficialFinancialInputs(window.officialEnergyPayload, true);
            } else {
                $('#billing-structure-badge')
                    .removeClass('bg-warning-subtle text-warning-emphasis border-warning-subtle')
                    .addClass('bg-success-subtle text-success border-success-subtle')
                    .text('دو قبض مجزا (انرژی و ترانزیت)');

                $('#drop-zone-transit').removeClass('extractor-disabled');
                $('#btn-trigger-transit').prop('disabled', false);
                if (!$('#transit-dot').hasClass('success')) {
                    $('#transit-status-text').text('آماده بارگذاری');
                }
                $('#btn-manual-transit').prop('disabled', false).removeClass('opacity-50');
                $('#manual-transit-file-wrapper').removeClass('opacity-50');
                $('#manual_transit_file').prop('disabled', false);

                $('#energy-card-title').text('صورتحساب رسمی انرژی');
                $('#energy-card-subtitle').text('قبض شرکت توزیع / برق منطقه‌ای');
                $('#energy-btn-text').text(
                    window.isEditMode
                        ? 'بارگذاری مجدد و استخراج قبض انرژی'
                        : 'بارگذاری و استخراج هوشمند قبض انرژی'
                );
                $('#btn-manual-energy').html('<i class="ri-edit-line me-1"></i> مشاهده اقلام انرژی');
                $('#label-manual-energy-file').text('فایل پیوست قبض انرژی:');
                $('#financial-section-title').text('اقلام رسمی صورتحساب انرژی شبکه');
                $('#financial-section-subtitle').text('ذخیره تفکیک‌شده در جدول official_bill_items');

                $('.transit-only-section').slideDown(180);
                renderOfficialFinancialInputs(window.officialEnergyPayload, false);
                renderOfficialTransitInputs(window.officialTransitPayload);
            }
        }

        const $purchaseContainer = $('#purchase-container');

        function buildPurchaseRow(index, existingDocPath = null, existingDesc = null, includeFriday = true) {
            let optHtml = '<option value="">انتخاب نوع قرارداد...</option>';
            Object.keys(purchaseOptions).forEach(k => {
                optHtml += `<option value="${k}">${purchaseOptions[k]}</option>`;
            });

            let docActionHtml = '';
            if (existingDocPath) {
                let fileUrl = `{{ asset('storage') }}/${existingDocPath}`;
                docActionHtml = `
                    <div class="d-flex align-items-center justify-content-between mt-1 p-1 px-2 rounded bg-success-subtle border border-success-subtle">
                        <span class="fs-11 text-success fw-semibold">
                            <i class="ri-file-check-line me-1"></i> مستند قبلی ذخیره است
                        </span>
                        <div class="d-flex gap-1">
                            <a href="${fileUrl}" target="_blank" class="btn btn-xs btn-outline-success py-0 px-2 fs-11">
                                <i class="ri-eye-line me-1"></i> مشاهده
                            </a>
                            <a href="${fileUrl}" download class="btn btn-xs btn-success py-0 px-2 fs-11 text-white">
                                <i class="ri-download-line me-1"></i> دانلود
                            </a>
                        </div>
                        <input type="hidden" data-field="existing_document_path" name="purchases[${index}][existing_document_path]" value="${existingDocPath}">
                    </div>
                `;
            }

            const switchId = `include_friday_switch_${index}_${Math.floor(Math.random() * 10000)}`;

            return `
            <div class="purchase-item shadow-sm mb-3 p-3 bg-white border rounded" data-index="${index}">
                <div class="row g-2 align-items-end mb-2">
                    <div class="col-xl-3 col-md-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fs-12 mb-0 fw-bold text-primary">میزان خرید پایه (kW)</label>
                            <div class="form-check form-switch m-0 d-inline-flex align-items-center gap-1 friday-container">
                                <input class="form-check-input include-friday-switch ms-0"
                                       type="checkbox"
                                       role="switch"
                                       id="${switchId}"
                                       ${includeFriday ? 'checked' : ''}
                                       style="cursor: pointer; width: 2.1em; height: 1.1em;">
                                <label class="form-check-label fs-11 text-muted me-1" for="${switchId}" style="cursor: pointer;">لحاظ جمعه</label>
                            </div>
                        </div>
                        <input type="text" inputmode="decimal" class="form-control border-primary number-format purchase-power-kw" placeholder="مثال: 500" dir="ltr">
                    </div>
                    <div class="col-xl-4 col-md-4">
                        <label class="form-label fs-12 mb-1 fw-bold text-dark">نوع قرارداد / مدل خرید</label>
                        <select class="form-select" data-field="type" name="purchases[${index}][type]" required>${optHtml}</select>
                    </div>
                    <div class="col-xl-5 col-md-4">
                        <label class="form-label fs-12 mb-1 text-muted">پیوست مستندات (فایل جدید جایگزین می‌شود)</label>
                        <input type="file" class="form-control form-control-sm" data-field="document" name="purchases[${index}][document]" accept=".pdf,.png,.jpg,.jpeg">
                        ${docActionHtml}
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
                        <input type="text" class="form-control form-control-sm" data-field="description" name="purchases[${index}][description]" value="${existingDesc || ''}" placeholder="توضیحات و شناسه این قرارداد...">
                    </div>
                    <div class="col-md-2 col-3 text-end">
                        <button type="button" class="btn btn-sm btn-outline-danger remove-purchase-item w-100">
                            <i class="ri-delete-bin-line me-1"></i> حذف
                        </button>
                    </div>
                </div>
            </div>`;
        }

        function recalculatePurchaseRowFromKw($row) {
            let kw = parseFloat(removeCommas($row.find('.purchase-power-kw').val())) || 0;
            let includeFriday = $row.find('.include-friday-switch').is(':checked') && currentPeriodFlags.has_friday == 1;

            $row.find('[data-field="mid_usage"]').val(addCommas(Math.round(kw * (currentPeriodHours.mid || 0))));
            $row.find('[data-field="peak_usage"]').val(addCommas(Math.round(kw * (currentPeriodHours.peak || 0))));
            $row.find('[data-field="low_usage"]').val(addCommas(Math.round(kw * (currentPeriodHours.low || 0))));
            $row.find('[data-field="friday_usage"]').val(
                includeFriday ? addCommas(Math.round(kw * (currentPeriodHours.friday || 0))) : '0'
            );

            updateEnergyBalance();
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
                let mid    = parseFloat(removeCommas(p.mid_usage)) || 0;
                let peak   = parseFloat(removeCommas(p.peak_usage)) || 0;
                let low    = parseFloat(removeCommas(p.low_usage)) || 0;
                let friday = parseFloat(removeCommas(p.friday_usage)) || 0;

                let hasFridayUsage = !(mid > 0 && friday === 0);

                $purchaseContainer.append(buildPurchaseRow(idx, p.document_path || null, p.description || null, hasFridayUsage));
                let $row = $purchaseContainer.find(`.purchase-item[data-index="${idx}"]`);

                $row.find('[data-field="mid_usage"]').val(addCommas(mid));
                $row.find('[data-field="peak_usage"]').val(addCommas(peak));
                $row.find('[data-field="low_usage"]').val(addCommas(low));
                $row.find('[data-field="friday_usage"]').val(addCommas(friday));

                if (p.mid_rate)    $row.find('[data-field="mid_rate"]').val(addCommas(p.mid_rate));
                if (p.peak_rate)   $row.find('[data-field="peak_rate"]').val(addCommas(p.peak_rate));
                if (p.low_rate)    $row.find('[data-field="low_rate"]').val(addCommas(p.low_rate));
                if (p.friday_rate) $row.find('[data-field="friday_rate"]').val(addCommas(p.friday_rate));
                if (p.type)        $row.find('[data-field="type"]').val(String(p.type));

                if (currentPeriodHours.mid > 0 && mid > 0) {
                    let kw = Math.round((mid / currentPeriodHours.mid) * 100) / 100;
                    $row.find('.purchase-power-kw').val(addCommas(kw));
                }
            });
            reindexPurchases();
            updateEnergyBalance();
        }

        function syncPurchasesBaseKwFromHours() {
            if (!(currentPeriodHours.mid > 0)) return;
            $purchaseContainer.find('.purchase-item').each(function () {
                const $kwInput = $(this).find('.purchase-power-kw');
                const midVal   = parseFloat(removeCommas($(this).find('[data-field="mid_usage"]').val())) || 0;
                if ((!removeCommas($kwInput.val()) || removeCommas($kwInput.val()) === '0') && midVal > 0) {
                    const kw = Math.round((midVal / currentPeriodHours.mid) * 100) / 100;
                    $kwInput.val(addCommas(kw));
                }
            });
        }

        function calculateTotalActiveEnergy() {
            let mid    = parseFloat(removeCommas($('[name="all_mid_use"]').val())) || 0;
            let peak   = parseFloat(removeCommas($('[name="all_pik_use"]').val())) || 0;
            let low    = parseFloat(removeCommas($('[name="all_low_use"]').val())) || 0;
            let friday = parseFloat(removeCommas($('[name="all_friday_use"]').val())) || 0;

            let totalEnergy = mid + peak + low + friday;

            $('#banner-total-active').text(addCommas(Math.round(totalEnergy)));
            $('#total-active-energy').text(addCommas(Math.round(totalEnergy)));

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

            if (totalEnergy > 0) {
                let pMid  = Math.round((mid / totalEnergy) * 100);
                let pPeak = Math.round((peak / totalEnergy) * 100);
                let pLow  = Math.round((low / totalEnergy) * 100);
                let pFri  = Math.max(0, 100 - (pMid + pPeak + pLow));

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

        function validateStep(stepNumber) {
            let errors = [];
            if (stepNumber === 1) {
                if (!$('#customer_id').val()) errors.push({ field: $('#customer_id'), label: 'انتخاب مشترک' });
                if (!$('#period_id').val()) errors.push({ field: $('#period_id'), label: 'انتخاب دوره مصرف' });
            } else if (stepNumber === 2) {
                let midVal  = removeCommas($('[name="all_mid_use"]').val());
                let peakVal = removeCommas($('[name="all_pik_use"]').val());
                let lowVal  = removeCommas($('[name="all_low_use"]').val());

                if (midVal === '' || isNaN(midVal)) errors.push({ field: $('[name="all_mid_use"]'), label: 'مصرف میان‌بار کنتور' });
                if (currentPeriodFlags.has_peak == 1 && (peakVal === '' || isNaN(peakVal))) errors.push({ field: $('[name="all_pik_use"]'), label: 'مصرف اوج‌بار (پیک) کنتور' });
                if (lowVal === '' || isNaN(lowVal)) errors.push({ field: $('[name="all_low_use"]'), label: 'مصرف کم‌بار کنتور' });

                $('#purchase-container .purchase-item').each(function (idx) {
                    let $row = $(this);
                    let pType = $row.find('[data-field="type"]').val();
                    let pMid  = removeCommas($row.find('[data-field="mid_usage"]').val());
                    let pPeak = removeCommas($row.find('[data-field="peak_usage"]').val());
                    let pLow  = removeCommas($row.find('[data-field="low_usage"]').val());

                    if (!pType) errors.push({ field: $row.find('[data-field="type"]'), label: `نوع قرارداد در ردیف خرید ${idx + 1}` });
                    if (pMid === '' && pPeak === '' && pLow === '') errors.push({ field: $row.find('[data-field="mid_usage"]'), label: `حداقل یکی از بازه‌های خرید در ردیف ${idx + 1}` });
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
            $('.extra-item-row').each(function () {
                const row = $(this);
                for (const [key, label] of [['title', 'عنوان قلم موردی'], ['bill_type', 'قبض مقصد قلم موردی']]) {
                    const input = row.find('[data-key="' + key + '"]');
                    if (!String(input.val() || '').trim()) allErrors.push({step: 3, field: input, label});
                }
                const amount = row.find('[data-key="amount"]');
                const digits = removeCommas(amount.val()).replace(/٬/g, '');
                if (!/^\d{1,18}$/.test(digits) || /^0+$/.test(digits)) {
                    allErrors.push({step: 3, field: amount, label: 'مبلغ صحیح و مثبت قلم موردی به ریال'});
                }
            });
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
                } catch (err) {}
            }

            $('.wizard-steps .nav-link').removeClass('active').attr('aria-selected', 'false');
            $(tabId).addClass('active').attr('aria-selected', 'true');
            $('.tab-content .tab-pane').removeClass('show active');
            $(contentId).addClass('show active');

            window.scrollTo({ top: 0, behavior: 'smooth' });
            if (stepNumber === 3) checkStep3ValidationBox();
        }

        function showStepErrors(errors, stepNumber) {
            let errorList = errors.map(e => `<li>${e.label}</li>`).join('');
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: `<span style="font-size: 15px; font-weight: 700; color: #854d0e;">اطلاعات مرحله ${stepNumber} ناقص است</span>`,
                    html: `<div class="text-start fs-12 mt-2" style="direction: rtl;"><ul class="text-danger ps-3 mb-0">${errorList}</ul></div>`,
                    confirmButtonText: 'تکمیل فیلدها',
                    confirmButtonColor: '#143d2b'
                }).then(() => {
                    let first = errors[0].field;
                    first.addClass('is-invalid');
                    first.focus();
                });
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
                                $('.friday-container').slideUp().find('input[type="text"]').prop('required', false).val(0);
                            } else {
                                $('.friday-container').slideDown().find('input[type="text"]').prop('required', true);
                            }

                            syncPurchasesBaseKwFromHours();
                            calculateTotalActiveEnergy();
                            updateEnergyBalance();
                            if (typeof callback === 'function') callback();
                        }
                    }
                });
            }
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
                            let context = canvas.getContext('2d', { alpha: false });

                            canvas.height = viewport.height;
                            canvas.width = viewport.width;

                            context.fillStyle = '#FFFFFF';
                            context.fillRect(0, 0, canvas.width, canvas.height);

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

        async function uploadBillFile(file, type) {
            if (!file) return;

            let currentStruct = parseInt($('#billing_structure_type').val(), 10);
            if (type === 'transit' && currentStruct === 2) return;

            let effectiveType = (type === 'energy' && currentStruct === 2) ? 'unified' : type;
            let isEnergyOrUnified = (effectiveType === 'energy' || effectiveType === 'unified');

            if (isEnergyOrUnified) {
                assignFileToManualInput('manual_energy_file', 'ai-attached-energy-tag', file);
            } else {
                assignFileToManualInput('manual_transit_file', 'ai-attached-transit-tag', file);
            }

            let $btnText     = isEnergyOrUnified ? $('#energy-btn-text') : $('#transit-btn-text');
            let $btn         = isEnergyOrUnified ? $('#btn-trigger-energy') : $('#btn-trigger-transit');
            let $dot         = isEnergyOrUnified ? $('#energy-dot') : $('#transit-dot');
            let $statusText  = isEnergyOrUnified ? $('#energy-status-text') : $('#transit-status-text');
            let $statusBadge = isEnergyOrUnified ? $('#energy-status-badge') : $('#transit-status-badge');
            let $progBar     = isEnergyOrUnified ? $('#ai-energy-prog-bar') : $('#ai-transit-prog-bar');

            $btn.prop('disabled', true);
            $progBar.removeClass('d-none');
            $dot.removeClass('idle success').addClass('processing');
            $statusText.text('در حال ارسال سند...');
            $btnText.text('در حال آماده‌سازی سند...');

            let formData = new FormData();
            formData.append('bill_file', file);
            formData.append('bill_type', effectiveType);
            formData.append('_token', '{{ csrf_token() }}');

            if (file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf')) {
                try {
                    $btnText.text('تبدیل سند به تصویر شارپ...');
                    let imageBlob = await renderPdfFirstPageToImage(file);
                    formData.append('rendered_image', imageBlob, 'converted_page.png');
                } catch (err) {
                    console.warn('تبدیل در مرورگر انجام نشد:', err);
                }
            }

            $btnText.text('تحلیل و استخراج هوش مصنوعی...');
            $statusText.text('هوش مصنوعی در حال تحلیل...');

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
                        $('#consumption-form [name="used_ai_extraction"]').val('1');
                        $dot.removeClass('idle processing').addClass('success');
                        $statusText.text('استخراج موفق');
                        $btnText.html('<i class="ri-check-line me-1"></i> استخراج مجدد سند');

                        let rootData  = response.data || {};
                        let extracted = rootData.data ? rootData.data : rootData;

                        // تطبیق و انتخاب خودکار مشترک و دوره
                        autoSelectCustomerAndPeriodFromAi(response, rootData, extracted);

                        if (extracted.billing_structure_type) {
                            handleBillingStructureChange(extracted.billing_structure_type);
                            currentStruct = parseInt($('#billing_structure_type').val(), 10);
                        }

                        if (isEnergyOrUnified) {
                            ensureHiddenInput('temp_energy_bill_file', response.temp_file_path || '');
                            let fin = Object.assign({}, extracted.official_financials || {}, extracted);
                            delete fin.official_financials;

                            fin.renewable_price = extracted.official_financials?.renewable_price ?? extracted.renewable_price ?? null;

                            // نرمال‌سازی و ثبت بدهکار / بستانکاری قبلی صورتحساب انرژی
                            let rawDebt   = fin.debt ?? extracted.debt ?? extracted.previous_debt ?? extracted.energy_debt ?? 0;
                            let cleanDebt = parseFloat(removeCommas(rawDebt)) || 0;
                            fin.debt      = cleanDebt;

                            if (currentStruct === 2) {
                                $('#transit_debt').val(addCommas(fin.transit_debt ?? 0));
                                $('[name="transit_adjustment"]').val(addCommas(extracted.transit_price_adjustment));
                            }

                            window.officialEnergyPayload = fin;
                            ensureHiddenInput('official_energy_data', JSON.stringify(fin));

                            // پر کردن ارقام کنتور، توان، بدهکار و تعدیلات در مرحله ۲
                            $('[name="all_mid_use"]').val(addCommas(extracted.all_mid_use ?? 0));
                            $('[name="all_pik_use"]').val(addCommas(extracted.all_pik_use ?? extracted.all_peak_use ?? 0));
                            $('[name="all_low_use"]').val(addCommas(extracted.all_low_use ?? 0));
                            $('[name="all_friday_use"]').val(addCommas(extracted.all_friday_use ?? 0));
                            $('[name="reactive_use"]').val(addCommas(extracted.reactive_use ?? 0));

                            if (extracted.use_power)      $('[name="use_power"]').val(addCommas(extracted.use_power));
                            if (extracted.contract_power) $('#contract_power').val(addCommas(extracted.contract_power));
                            $('[name="debt"]').val(addCommas(cleanDebt));
                            $('[name="adjustment"]').val(addCommas(extracted.energy_price_adjustment));

                            if (extracted.adjustment_type !== undefined && extracted.adjustment_type !== null) {
                                let isChecked = (String(extracted.adjustment_type) === '1' || extracted.adjustment_type === true);
                                $('#adjustment_type').prop('checked', isChecked);
                            }

                            // بررسی هشدار تجاوز از قدرت و رندر اقلام رسمی مرحله ۳ پس از به‌روزرسانی مقادیر
                            checkAbuseOfPowerVisibility();
                            renderOfficialFinancialInputs(fin, currentStruct === 2);

                            let rawPurchases = extracted.purchases || rootData.purchases || response.purchases || extracted.contracts || [];
                            if (rawPurchases && typeof rawPurchases === 'object' && !Array.isArray(rawPurchases)) {
                                rawPurchases = Object.values(rawPurchases);
                            }

                            if (Array.isArray(rawPurchases) && rawPurchases.length > 0) {
                                populatePurchases(rawPurchases);
                            }

                            calculateTotalActiveEnergy();
                            updateEnergyBalance();

                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'success',
                                    title: currentStruct === 2 ? 'استخراج هوشمند صورتحساب انرژی و ترانزیت انجام شد' : 'استخراج هوشمند صورتحساب انرژی انجام شد',
                                    text: response.quality_warnings?.length ? response.quality_warnings.join('\n') : 'ارقام کنتور، اقلام مالی و خریدها در فرم به‌روزرسانی شدند.',
                                    confirmButtonText: 'تایید',
                                    confirmButtonColor: '#143d2b'
                                });
                            }
                        } else {
                            ensureHiddenInput('temp_transit_bill_file', response.temp_file_path || '');
                            let td = Object.assign({}, extracted.transit_data || {}, extracted.official_financials || {}, extracted);

                            if (td.transit_debt != null) {
                                $('#transit_debt').val(addCommas(td.transit_debt));
                            }

                            td.transit_adjustment = extracted.transit_data?.transit_adjustment ?? td.transit_adjustment ?? null;
                            delete td.transit_data;
                            delete td.official_financials;
                            $('[name="transit_adjustment"]').val(addCommas(extracted.transit_price_adjustment));

                            window.officialTransitPayload = td;
                            ensureHiddenInput('official_transit_data', JSON.stringify(td));
                            renderOfficialTransitInputs(td);

                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'استخراج هوشمند صورتحساب ترانزیت انجام شد',
                                    text: 'اقلام رسمی ترانزیت و تعدیلات مربوطه با موفقیت به‌روزرسانی شدند.',
                                    confirmButtonText: 'تایید',
                                    confirmButtonColor: '#854d0e'
                                });
                            }
                        }
                    } else {
                        $dot.removeClass('processing success').addClass('idle');
                        $statusText.text('خطا در پردازش');
                        $btnText.text(isEnergyOrUnified ? 'تلاش مجدد برای استخراج' : 'تلاش مجدد برای ترانزیت');
                        $statusBadge.removeClass('bg-success bg-secondary-subtle text-secondary').addClass('bg-danger text-white').text('خطا در پردازش');
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'خطا در پردازش سند',
                                text: response.message || 'سند نامعتبر است.',
                                confirmButtonText: 'متوجه شدم',
                                confirmButtonColor: '#854d0e'
                            });
                        }
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false);
                    $progBar.addClass('d-none');
                    $dot.removeClass('processing success').addClass('idle');
                    $statusText.text('خطا در سرور');
                    $btnText.text(isEnergyOrUnified ? 'تلاش مجدد استخراج' : 'تلاش مجدد ترانزیت');
                    $statusBadge.removeClass('bg-success bg-secondary-subtle text-secondary').addClass('bg-danger text-white').text('خطا در سرور');
                    let msg = xhr.responseJSON?.message || 'خطا در ارتباط با سرور.';
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'خطا در سرور',
                            text: msg,
                            confirmButtonText: 'متوجه شدم',
                            confirmButtonColor: '#854d0e'
                        });
                    }
                }
            });
        }

        $(document).ready(function () {
            let initialStruct = $('#billing_structure_type').val() || 1;
            const initialSelectedCustomer = $('#customer_id').find('option:selected');
            if (!window.isEditMode && !@js(session()->hasOldInput('billing_structure_type')) && initialSelectedCustomer.val()) {
                const customerDefaultStruct = initialSelectedCustomer.data('billing-structure');
                if (customerDefaultStruct) {
                    initialStruct = customerDefaultStruct;
                }
                const contractPower = initialSelectedCustomer.data('contract-power');
                if (contractPower !== undefined && (!removeCommas($('#contract_power').val()) || removeCommas($('#contract_power').val()) === '0')) {
                    $('#contract_power').val(addCommas(contractPower));
                }
            }
            handleBillingStructureChange(initialStruct);

            populatePurchases(existingPurchasesData);

            fetchDynamicData(function() {
                calculateTotalActiveEnergy();
                updateEnergyBalance();
            });

            $('#billing_structure_switch').on('change', function() {
                handleBillingStructureChange(this.checked ? 2 : 1);
            });

            $('#customer_id').on('change', function() {
                const selected = $(this).find('option:selected');
                if (selected.val()) {
                    const contractPower = selected.data('contract-power');
                    if (contractPower !== undefined) {
                        $('#contract_power').val(addCommas(contractPower));
                    }

                    if (!window.isEditMode) {
                        const defaultStruct = selected.data('billing-structure') || 1;
                        handleBillingStructureChange(defaultStruct);
                    }
                }
                fetchDynamicData();
                checkConsumptionDuplicate();
            });

            $('#period_id').on('change', function() {
                fetchDynamicData();
                checkConsumptionDuplicate();
            });

            setTimeout(checkConsumptionDuplicate, 300);

            $('#ai-energy-file, #ai-transit-file').on('click', function(e) { e.stopPropagation(); });
            $(document).on('click', '#drop-zone-energy, #btn-trigger-energy', function(e) {
                e.preventDefault(); e.stopPropagation();
                document.getElementById('ai-energy-file').click();
            });
            $(document).on('click', '#drop-zone-transit, #btn-trigger-transit', function(e) {
                e.preventDefault(); e.stopPropagation();
                if ($('#drop-zone-transit').hasClass('extractor-disabled')) return;
                document.getElementById('ai-transit-file').click();
            });

            ['energy', 'transit'].forEach(type => {
                const zone = document.getElementById(`drop-zone-${type}`);
                if (!zone) return;

                zone.addEventListener('dragover', function(e) {
                    e.preventDefault();
                    if (!this.classList.contains('extractor-disabled')) {
                        this.classList.add('drag-over');
                    }
                });
                zone.addEventListener('dragleave', function() {
                    this.classList.remove('drag-over');
                });
                zone.addEventListener('drop', function(e) {
                    e.preventDefault();
                    this.classList.remove('drag-over');
                    if (this.classList.contains('extractor-disabled')) return;
                    if (e.dataTransfer?.files?.[0]) {
                        uploadBillFile(e.dataTransfer.files[0], type);
                    }
                });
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

            $(document).on('click', '.btn-next-step', function (e) {
                e.preventDefault();
                let nextStep = parseInt($(this).data('next'), 10);
                let currentStep = nextStep - 1;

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
                switchToStep(parseInt($(this).data('prev'), 10));
            });

            $(document).on('click', '.wizard-steps .nav-link', function (e) {
                e.preventDefault();
                let targetId = $(this).data('bs-target') || $(this).attr('href');
                switchToStep(parseInt(targetId.replace('#step', '').replace('-content', ''), 10));
            });

            $(document).on('input', '.number-format', function() {
                let val = faToEn($(this).val());
                let isNeg = val.trim().startsWith('-') || val.trim().startsWith('−');
                let raw = val.replace(/[^0-9.]/g, '');
                let dotCount = (raw.match(/\./g) || []).length;
                if (dotCount > 1) raw = raw.replace(/\.+$/, '');
                let res = raw !== '' ? addCommas(raw) : '';
                $(this).val(isNeg ? '-' + res : res);
            });

            $(document).on('input', '.calc-total', function() {
                calculateTotalActiveEnergy();
                updateEnergyBalance();
            });

            $(document).on('input', '.kwh-input', function() {
                updateEnergyBalance();
            });

            $(document).on('input', '.purchase-power-kw', function() {
                recalculatePurchaseRowFromKw($(this).closest('.purchase-item'));
            });

            $(document).on('change', '.include-friday-switch', function() {
                recalculatePurchaseRowFromKw($(this).closest('.purchase-item'));
            });

            $('#btn-manual-energy').on('click', function() { switchToStep(3); });
            $('#btn-manual-transit').on('click', function() {
                if (!$(this).prop('disabled')) switchToStep(3);
            });

            $('#add-purchase').on('click', function () {
                const nextIdx = $purchaseContainer.find('.purchase-item').length;
                $purchaseContainer.append(buildPurchaseRow(nextIdx, null, null, true));
                if (currentPeriodFlags.has_peak == 0) $purchaseContainer.find('.purchase-item:last .purchase-peak-container').hide();
                if (currentPeriodFlags.has_friday == 0) $purchaseContainer.find('.purchase-item:last .friday-container').hide();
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

            let aiReviewConfirmed = false;
            $('#consumption-form').on('submit', function (e) {
                let allErrors = validateWizardForm();
                if (allErrors.length > 0) {
                    e.preventDefault();
                    let errorHtml = allErrors.map(err => `<li>مرحله ${err.step}: <b>${err.label}</b></li>`).join('');
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: '<span style="font-size: 15px; font-weight: 700; color: #842029;">نواقص در فرم</span>',
                            html: `<div class="text-start fs-12 mt-2" style="direction: rtl;"><ul class="text-danger ps-3 mb-0">${errorHtml}</ul></div>`,
                            confirmButtonText: 'انتقال به مرحله دارای نقص',
                            confirmButtonColor: '#143d2b'
                        }).then(() => {
                            let first = allErrors[0];
                            switchToStep(first.step);
                            setTimeout(() => {
                                first.field.addClass('is-invalid');
                                first.field.focus();
                            }, 250);
                        });
                    }
                    return false;
                }

                if (this.elements.used_ai_extraction?.value === '1' && !aiReviewConfirmed) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'بررسی ارقام صورتحساب',
                        text: 'پیش از ثبت، تمام ارقامی را که هوش مصنوعی از صورتحساب خوانده است با اصل صورتحساب تطبیق دهید. ممکن است بعضی از ارقام اشتباه خوانده شده باشند.',
                        showCancelButton: true,
                        focusCancel: true,
                        cancelButtonText: 'بازگشت و بررسی',
                        confirmButtonText: 'ارقام را بررسی کردم؛ ثبت شود',
                        confirmButtonColor: '#143d2b'
                    }).then(result => {
                        if (result.isConfirmed) {
                            aiReviewConfirmed = true;
                            this.requestSubmit();
                            aiReviewConfirmed = false;
                        }
                    });
                    return false;
                }

                syncOfficialDataToJson();
                $('.number-format').each(function () {
                    $(this).val(removeCommas($(this).val()));
                });
                reindexPurchases();
            });

            $(document).on('input change', 'input, select', function () {
                $(this).removeClass('is-invalid');
            });
        });

        window.isDuplicateConsumption = false;
        const currentConsumptionId = {{ $consumption->id ?? 'null' }};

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
                    period_id: periodId,
                    current_id: currentConsumptionId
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
                                        جهت جلوگیری از دوباره‌کاری به صفحه ویرایش هدایت شوید یا دوره دیگری را انتخاب فرمایید.
                                    </div>
                                `,
                                confirmButtonText: 'هدایت به رکورد موجود',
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

        function checkAbuseOfPowerVisibility() {
            let contractPower = parseFloat(removeCommas($('#contract_power').val())) || 0;
            let usePower      = parseFloat(removeCommas($('[name="use_power"]').val())) || 0;
            let $wrapper      = $('#abuse-penalty-wrapper');
            let $badge        = $('#abuse-diff-badge');
            let $switch       = $('#apply_abuse_penalty');

            if (usePower > contractPower && contractPower > 0) {
                let diff = Math.round((usePower - contractPower) * 100) / 100;
                $badge.text(`مازاد: ${addCommas(diff)} kW`);

                if ($wrapper.hasClass('d-none')) {
                    $wrapper.removeClass('d-none').hide().slideDown(250);
                }
            } else {
                if (!$wrapper.hasClass('d-none')) {
                    $wrapper.slideUp(200, function() {
                        $(this).addClass('d-none');
                        $switch.prop('checked', true);
                    });
                }
            }
        }

        $(document).ready(function () {
            $(document).on('input change', '#contract_power, [name="use_power"]', function() {
                checkAbuseOfPowerVisibility();
            });

            checkAbuseOfPowerVisibility();
        });
    </script>
@endpush
