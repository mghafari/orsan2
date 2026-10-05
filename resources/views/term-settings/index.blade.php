@php
    use App\Models\TermSetting;
@endphp
@extends('layouts.master')

@section('title', 'مدیریت دیکشنری پارامترها (Term Settings)')

@section('content')
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <div>
            <h1 class="page-title fw-bold fs-20 mb-1" style="color: #8b5a2b;">
                <i class="ri-settings-3-line align-middle me-1"></i> دیکشنری پارامترهای محاسباتی
            </h1>
            <p class="text-muted fs-13 mb-0">تعریف کلیدهای استاندارد سیستمی جهت نرخ‌گذاری و فرمول‌های محاسبه قبوض</p>
        </div>
    </div>

    {{-- نمایش پیام‌های سیستم --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="ri-check-line align-middle me-1 fs-16"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="بستن"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="ri-error-warning-line align-middle me-1 fs-16"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="بستن"></button>
        </div>
    @endif

    <div class="row">
        <!-- ستون اول: فرم ثبت پارامتر جدید -->
        <div class="col-xl-4 col-lg-5 mb-4">
            <div class="card custom-card shadow-sm border-0">
                <div class="card-header bg-transparent border-bottom">
                    <div class="card-title fw-bold" style="color: #1a4d2e;">
                        <i class="ri-add-circle-line me-1 align-middle"></i> افزودن پارامتر جدید
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ route('term-settings.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-medium text-dark">نام پارامتر (فارسی) <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}" placeholder="مثلاً: نرخ صنعت" required>
                            @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium text-dark">کلید سیستمی (انگلیسی) <span class="text-danger">*</span></label>
                            <input type="text" name="key_name" class="form-control text-start @error('key_name') is-invalid @enderror"
                                   value="{{ old('key_name') }}" placeholder="مثلاً: main_rate" dir="ltr" required>
                            <div class="form-text fs-11 text-muted">فقط حروف کوچک و بزرگ انگلیسی، اعداد و خط‌تیره پایین (_) مجاز است.</div>
                            @error('key_name')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-medium text-dark">وضعیت <span class="text-danger">*</span></label>
                            <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                @foreach($statuses as $statusKey => $statusTitle)
                                    <option value="{{ $statusKey }}" {{ old('status', TermSetting::ACTIVE_STATUS) == $statusKey ? 'selected' : '' }}>
                                        {{ $statusTitle }}
                                    </option>
                                @endforeach
                            </select>
                            @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn w-100 shadow-sm" style="background-color: #1a4d2e; color: white;">
                            <i class="ri-save-line me-1 align-middle"></i> ذخیره پارامتر در دیکشنری
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ستون دوم: جدول نمایش پارامترهای ثبت شده -->
        <div class="col-xl-8 col-lg-7">
            <div class="card custom-card shadow-sm border-0">
                <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center">
                    <div class="card-title fw-bold" style="color: #8b5a2b;">
                        <i class="ri-list-check-2 me-1 align-middle"></i> لیست پارامترهای پایه
                    </div>
                    <span class="badge bg-light text-dark border">
                    تعداد کل: {{ $settings->total() }} آیتم
                </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 text-nowrap">
                            <thead style="background-color: #f9fbf9; border-bottom: 2px solid #8b5a2b;">
                            <tr>
                                <th class="text-center" style="width: 50px;">#</th>
                                <th>نام پارامتر</th>
                                <th>کلید سیستمی (Key)</th>
                                <th class="text-center">وضعیت</th>
                                <th class="text-center" style="width: 130px;">عملیات</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($settings as $setting)
                                <tr>
                                    <td class="text-center text-muted">{{ $settings->firstItem() + $loop->index }}</td>
                                    <td class="fw-bold text-dark">{{ $setting->name }}</td>
                                    <td dir="ltr" class="text-start">
                                        <code class="px-2 py-1 rounded bg-light text-primary fs-13 border">{{ $setting->key_name }}</code>
                                    </td>
                                    <td class="text-center">
                                        @if($setting->status == TermSetting::ACTIVE_STATUS)
                                            <span class="badge bg-success-transparent text-success px-2 py-1">
                                            <i class="ri-checkbox-circle-line align-middle me-1"></i>{{ TermSetting::STATUS_TITLE[TermSetting::ACTIVE_STATUS] }}
                                        </span>
                                        @else
                                            <span class="badge bg-danger-transparent text-danger px-2 py-1">
                                            <i class="ri-close-circle-line align-middle me-1"></i>{{ TermSetting::STATUS_TITLE[TermSetting::DEACTIVE_STATUS] ?? 'غیرفعال' }}
                                        </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-2">
                                            <!-- دکمه باز کردن مودال ویرایش -->
                                            <button type="button" class="btn btn-sm btn-outline-info rounded-circle"
                                                    data-bs-toggle="modal" data-bs-target="#editModal{{ $setting->id }}"
                                                    title="ویرایش پارامتر">
                                                <i class="ri-edit-line"></i>
                                            </button>

                                            <!-- دکمه حذف فیزیکی با تایید -->
                                            <form action="{{ route('term-settings.destroy', $setting->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle"
                                                        onclick="return confirm('آیا از حذف پارامتر «{{ $setting->name }}» مطمئن هستید؟')"
                                                        title="حذف پارامتر">
                                                    <i class="ri-delete-bin-line"></i>
                                                </button>
                                            </form>
                                        </div>

                                        <!-- مودال ویرایش اختصاصی هر ردیف -->
                                        <div class="modal fade text-start" id="editModal{{ $setting->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content border-0 shadow">
                                                    <form action="{{ route('term-settings.update', $setting->id) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="modal-header border-bottom">
                                                            <h5 class="modal-title fs-15 fw-bold" style="color: #8b5a2b;">
                                                                ویرایش پارامتر: {{ $setting->name }}
                                                            </h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="mb-3 text-start">
                                                                <label class="form-label fw-medium text-dark">نام پارامتر (فارسی)</label>
                                                                <input type="text" name="name" class="form-control" value="{{ $setting->name }}" required>
                                                            </div>
                                                            <div class="mb-3 text-start">
                                                                <label class="form-label fw-medium text-dark">کلید سیستمی (انگلیسی)</label>
                                                                <input type="text" name="key_name" class="form-control" dir="ltr" value="{{ $setting->key_name }}" required>
                                                                <div class="form-text fs-11 text-muted">تغییر کلید در صورت استفاده در فرمول‌ها ممکن است محاسبات قبلی را تحت تاثیر قرار دهد.</div>
                                                            </div>
                                                            <div class="mb-3 text-start">
                                                                <label class="form-label fw-medium text-dark">وضعیت</label>
                                                                <select name="status" class="form-select" required>
                                                                    @foreach($statuses as $statusKey => $statusTitle)
                                                                        <option value="{{ $statusKey }}" {{ $setting->status == $statusKey ? 'selected' : '' }}>
                                                                            {{ $statusTitle }}
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-top bg-light">
                                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">انصراف</button>
                                                            <button type="submit" class="btn text-white shadow-sm" style="background-color: #1a4d2e;">
                                                                ذخیره تغییرات
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        <!-- پایان مودال -->
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="ri-inbox-line fs-32 d-block mb-2 text-secondary"></i>
                                        هیچ پارامتری در دیکشنری تعریف نشده است. از فرم سمت راست اولین پارامتر را اضافه کنید.
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- صفحه‌بندی --}}
                @if($settings->hasPages())
                    <div class="card-footer border-top-0 bg-white p-3 d-flex justify-content-center">
                        {{ $settings->withQueryString()->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
