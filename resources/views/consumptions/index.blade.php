@extends('layouts.master')

@section('title', 'لیست مصارف ثبت‌شده')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .text-custom-brown { color: #8b5a2b !important; }
        .bg-custom-green { background-color: #1a4d2e !important; color: #fff !important; }
        .btn-custom-green { background-color: #1a4d2e; color: #fff; border: none; transition: all 0.3s; }
        .btn-custom-green:hover { background-color: #133a22; color: #fff; box-shadow: 0 4px 8px rgba(26, 77, 46, 0.2); }

        .btn-analysis {
            color: #1a4d2e;
            border-color: #1a4d2e;
            transition: all 0.2s ease-in-out;
        }
        .btn-analysis:hover {
            background-color: #1a4d2e;
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 3px 6px rgba(26, 77, 46, 0.15);
        }

        /* استایل اختصاصی برای Select2 در بخش فیلتر */
        .select2-container .select2-selection--single { height: 38px; border: 1px solid #dee2e6; border-radius: 6px; }
        .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 38px; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px; }
    </style>
@endpush

@section('content')
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <div>
            <h1 class="page-title fw-bold fs-20 mb-1 text-custom-brown">
                <i class="ri-list-check-2 align-middle me-1"></i> لیست مصارف و خریدهای مشترکین
            </h1>
            <p class="text-muted fs-13 mb-0">مدیریت، ویرایش، آنالیز ممیزی و مشاهده اطلاعات کنتور و خریدهای ثبت‌شده در دوره‌های مختلف</p>
        </div>
        <div class="mt-3 mt-md-0">
            <a href="{{ route('consumptions.create') }}" class="btn btn-custom-green shadow-sm">
                <i class="ri-add-line align-middle me-1"></i> ثبت مصرف جدید
            </a>
        </div>
    </div>

    {{-- پیام‌های سیستم --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="ri-checkbox-circle-line align-middle me-1 fs-16"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- بخش فیلترها -->
    <div class="card custom-card shadow-sm border-0 mb-4 bg-light">
        <div class="card-body p-3">
            <form action="{{ route('consumptions.index') }}" method="GET">
                <div class="row align-items-end g-3">
                    <div class="col-lg-4 col-md-5">
                        <label class="form-label fs-13 fw-medium">مشترک صنعتی</label>
                        <select name="customer_id" class="form-select select2">
                            <option value="">همه مشترکین...</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->name }} {{ $customer->bill_identifier ? '('.$customer->bill_identifier.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-3 col-md-4">
                        <label class="form-label fs-13 fw-medium">دوره صورتحساب</label>
                        <select name="period_id" class="form-select">
                            <option value="">همه دوره‌ها...</option>
                            @foreach($periods as $period)
                                <option value="{{ $period->id }}" {{ request('period_id') == $period->id ? 'selected' : '' }}>
                                    {{ $period->month_name }} {{ $period->year }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-5 col-md-3">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-custom-green flex-fill shadow-sm">
                                <i class="ri-filter-3-line align-middle me-1"></i> اعمال فیلتر
                            </button>
                            @if(request()->hasAny(['customer_id', 'period_id']))
                                <a href="{{ route('consumptions.index') }}" class="btn btn-outline-danger shadow-sm" title="حذف فیلترها">
                                    <i class="ri-close-line align-middle"></i> پاک کردن
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card custom-card shadow-sm border-0">
        <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center">
            <div class="card-title fw-bold" style="color: #1a4d2e;">
                <i class="ri-table-line me-1 align-middle"></i> رکوردهای مصرفی
            </div>
            <span class="badge bg-light text-dark border">
                مجموع رکوردها: {{ $consumptions->total() }}
            </span>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-nowrap">
                    <thead style="background-color: #f9fbf9; border-bottom: 2px solid #8b5a2b;">
                    <tr>
                        <th class="text-center" style="width: 50px;">#</th>
                        <th>نام مشترک (کارخانه)</th>
                        <th class="text-center">دوره صورتحساب</th>
                        <th class="text-center">دیماند مصرفی (kW)</th>
                        <th class="text-center">مجموع انرژی اکتیو (kWh)</th>
                        <th class="text-center">وضعیت فاکتور</th>
                        <th class="text-center" style="width: 170px;">عملیات</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($consumptions as $consumption)
                        @php
                            $totalActiveUse = $consumption->all_mid_use + $consumption->all_pik_use + $consumption->all_low_use + $consumption->all_friday_use;
                        @endphp
                        <tr>
                            <td class="text-center text-muted">{{ $consumptions->firstItem() + $loop->index }}</td>

                            <td class="fw-bold text-dark">
                                {{ $consumption->customer->name ?? 'نامشخص' }}
                                @if($consumption->customer && $consumption->customer->bill_identifier)
                                    <div class="fs-11 text-muted fw-normal mt-1">شناسه: {{ $consumption->customer->bill_identifier }}</div>
                                @endif
                            </td>

                            <td class="text-center">
                                @if($consumption->period)
                                    <span class="badge bg-light text-dark border px-2 py-1 fs-12">
                                        {{ $consumption->period->month_name }} {{ $consumption->period->year }}
                                    </span>
                                @else
                                    <span class="text-danger">دوره نامشخص</span>
                                @endif
                            </td>

                            <td class="text-center text-custom-brown fw-bold" dir="ltr">
                                {{ number_format($consumption->use_power, 0) }}
                            </td>

                            <td class="text-center text-primary fw-bold" dir="ltr">
                                {{ number_format($totalActiveUse, 0) }}
                            </td>

                            <td class="text-center">
                                @if($consumption->is_locked)
                                    <span class="badge bg-danger-transparent text-danger px-2 py-1" title="غیرقابل ویرایش">
                                        <i class="ri-lock-2-line align-middle me-1"></i> قفل شده (صادر شده)
                                    </span>
                                @else
                                    <span class="badge bg-success-transparent text-success px-2 py-1">
                                        <i class="ri-lock-unlock-line align-middle me-1"></i> باز (پیش‌نویس)
                                    </span>
                                @endif
                            </td>

                            <td class="text-center">
                                <div class="d-inline-flex gap-1">
                                    {{-- دکمه آنالیز و مغایرت‌گیری (همیشه فعال) --}}
                                    <a href="{{ route('reports.bill', ['customer_id' => $consumption->customer_id, 'period_id' => $consumption->period_id]) }}"
                                       class="btn btn-sm btn-analysis rounded-circle"
                                       title="آنالیز صورتحساب و مغایرت‌گیری">
                                        <i class="ri-scales-3-line"></i>
                                    </a>

                                    @if(!$consumption->is_locked)
                                        <a href="{{ route('consumptions.edit', $consumption->id) }}" class="btn btn-sm btn-outline-info rounded-circle" title="ویرایش مقادیر">
                                            <i class="ri-edit-line"></i>
                                        </a>

                                        <form action="{{ route('consumptions.destroy', $consumption->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle" onclick="return confirm('آیا از حذف کامل این رکورد مصرفی مطمئن هستید؟')" title="حذف رکورد">
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                        </form>
                                    @else
                                        <button class="btn btn-sm btn-outline-secondary rounded-circle" title="رکورد قفل شده است" disabled>
                                            <i class="ri-lock-fill"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="ri-file-search-line fs-32 d-block mb-2 text-secondary"></i>
                                @if(request()->hasAny(['customer_id', 'period_id']))
                                    هیچ رکوردی با این فیلترها یافت نشد.
                                @else
                                    تاکنون هیچ اطلاعات مصرفی در سیستم ثبت نشده است.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($consumptions->hasPages())
            <div class="card-footer border-top-0 bg-white p-3 d-flex justify-content-center">
                {{ $consumptions->appends(request()->query())->links() }}
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.select2').select2({
                placeholder: "جستجوی مشترک...",
                allowClear: true,
                dir: "rtl"
            });
        });
    </script>
@endpush
