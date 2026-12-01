@extends('layouts.master')
@section('title', isset($user) ? 'مدیریت کاربر: ' . $user->name : 'تعریف کاربر جدید')

@section('content')
    <div class="container-fluid py-3" dir="rtl">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0" style="color: #143d2b;">
                <i class="ri-user-settings-line me-1"></i>
                {{ isset($user) ? 'مدیریت پرونده کاربر: ' . $user->name : 'ثبت کاربر جدید و تخصیص پکیج' }}
            </h5>
            <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="ri-arrow-right-line me-1"></i> بازگشت به لیست
            </a>
        </div>

        <div class="row g-3">
            {{-- ستون راست: اطلاعات هویتی و نقش --}}
            <div class="col-xl-6">
                <div class="card custom-card shadow-sm border-0 h-100">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h6 class="card-title mb-0 fw-bold text-dark">۱. اطلاعات کاربری و نقش</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ isset($user) ? route('admin.users.update', $user) : route('admin.users.store') }}">
                            @csrf
                            @if($errors->any())
                                <ul class="alert alert-danger ps-4" role="alert">
                                    @foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach
                                </ul>
                            @endif
                            @if(isset($user)) @method('PUT') @endif

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-bold fs-13">نام و نام خانوادگی:</label>
                                    <input type="text" name="name" class="form-control" value="{{ old('name', $user->name ?? '') }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold fs-13">شماره موبایل:</label>
                                    <input type="tel" required autocomplete="tel" name="mobile" class="form-control" value="{{ old('mobile', $user->mobile ?? '') }}" dir="ltr">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold fs-13">ایمیل:</label>
                                    <input type="email" name="email" class="form-control" value="{{ old('email', $user->email ?? '') }}" dir="ltr" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold fs-13">نقش کاربری:</label>
                                    @php $currentRoleId = old('role_id', isset($user) ? $user->roles->first()?->id : ''); @endphp
                                    <select name="role_id" class="form-select" required>
                                        @foreach($roles as $role)
                                            <option value="{{ $role->id }}" {{ (string)$currentRoleId === (string)$role->id ? 'selected' : '' }}>
                                                {{ $role->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                @if(!isset($user))
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold fs-13">تخصیص پکیج اولیه:</label>
                                        <select name="package_id" class="form-select">
                                            <option value="">بدون پکیج در این مرحله</option>
                                            @foreach($packages as $pkg)
                                                <option value="{{ $pkg->id }}" @selected(old('package_id') == $pkg->id)>
                                                    {{ $pkg->name }} ({{ $pkg->duration_days }} روز / {{ $pkg->max_customers ?? 'نامحدود' }} مشترک)
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold fs-13">تاریخ شروع پکیج (شمسی):</label>
                                        <input type="text" name="starts_at_jalali" dir="ltr" autocomplete="off" class="form-control package-start-date" value="{{ old('starts_at_jalali', verta(now())->format('Y/m/d')) }}">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-bold fs-13">مشترکین زیرمجموعه اولیه (قابل جستجو):</label>
                                        <select name="customer_ids[]" class="form-select searchable-select" multiple>
                                            @foreach($customers as $cust)
                                                <option value="{{ $cust->id }}" @selected(in_array($cust->id, (array) old('customer_ids', [])))>{{ $cust->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input type="hidden" name="is_active" value="0">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActiveSwitch"
                                            {{ old('is_active', $user->is_active ?? true) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="isActiveSwitch">حساب کاربری فعال باشد</label>
                                    </div>
                                </div>

                                <div class="col-12 text-end">
                                    <button type="submit" class="btn text-white fw-bold px-4" style="background-color: #143d2b;">
                                        <i class="ri-save-line me-1"></i> {{ isset($user) ? 'ذخیره تغییرات هویتی' : 'ایجاد کاربر' }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ستون چپ: مدیریت پکیج و تخصیص مشترکین (در حالت ویرایش) --}}
            @if(isset($user))
                <div class="col-xl-6 d-flex flex-column gap-3">
                    <div class="card custom-card shadow-sm border-0 mb-0">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h6 class="card-title mb-0 fw-bold" style="color: #4e342e;">۲. پکیج نرم‌افزاری و اعتبار زمانی</h6>
                            @if($user->activePackage)
                                <span class="badge bg-success-subtle text-success">
                                فعال: {{ $user->activePackage->package->name }} ({{ $user->activePackage->remainingDays() }} روز مانده)
                            </span>
                            @else
                                <span class="badge bg-danger-subtle text-danger">فاقد پکیج فعال</span>
                            @endif
                        </div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('admin.users.assign-package', $user) }}" class="row g-2 align-items-end">
                                @csrf
                                <div class="col-md-5">
                                    <label class="form-label fs-12 fw-bold">انتخاب پکیج جدید:</label>
                                    <select name="package_id" class="form-select form-select-sm" required>
                                        @foreach($packages as $pkg)
                                            <option value="{{ $pkg->id }}">
                                                {{ $pkg->name }} ({{ $pkg->duration_days }} روز | {{ $pkg->max_customers ?? 'نامحدود' }} مشترک)
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fs-12 fw-bold">تاریخ شروع (شمسی):</label>
                                    <input type="text" name="starts_at_jalali" dir="ltr" autocomplete="off" class="form-control form-control-sm package-start-date" value="{{ old('starts_at_jalali', verta(now())->format('Y/m/d')) }}" required>
                                </div>
                                <div class="col-md-3 d-grid">
                                    <button type="submit" class="btn btn-sm text-white fw-bold" style="background-color: #4e342e;">
                                        فعال‌سازی پکیج
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card custom-card shadow-sm border-0 flex-grow-1 mb-0">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h6 class="card-title mb-0 fw-bold" style="color: #143d2b;">۳. تخصیص مشترکین زیرمجموعه</h6>
                            @php $limit = $user->activePackage?->max_customers_snapshot; @endphp
                            <span class="badge bg-light text-dark border">
                            سهمیه مجاز پکیج فعلی: {{ $user->isSuperAdmin() ? 'نامحدود' : ($limit === null && $user->activePackage ? 'نامحدود' : ($limit ?? 0) . ' مشترک') }}
                        </span>
                        </div>
                        <div class="card-body">
                            @php $assignedIds = $user->customers->pluck('id')->all(); @endphp
                            <form method="POST" action="{{ route('admin.users.sync-customers', $user) }}">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label fs-12 fw-bold text-muted">جستجو و انتخاب مشترکین صنعتی:</label>
                                    <select name="customer_ids[]" class="form-select searchable-select" multiple>
                                        @foreach($customers as $cust)
                                            <option value="{{ $cust->id }}" {{ in_array($cust->id, $assignedIds) ? 'selected' : '' }}>
                                                {{ $cust->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="text-end">
                                    <button type="submit" class="btn btn-sm text-white fw-bold px-4" style="background-color: #143d2b;">
                                        <i class="ri-check-double-line me-1"></i> ذخیره لیست مشترکین کاربر
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/persianDatepicker-default.css') }}">
@endpush

@push('scripts')
    <script>
        jQuery(function ($) {
            $('.package-start-date').persianDatepicker({ formatDate: 'YYYY/MM/DD', isRTL: true });
        });
    </script>
@endpush
