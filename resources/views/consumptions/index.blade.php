@extends('layouts.master')

@section('title', 'لیست مصارف و خریدهای ثبت‌شده')

@push('styles')
    <style>
        :root {
            --orsan-green: #143d2b;
            --orsan-green-hover: #0e2c1f;
            --orsan-green-soft: #e8f5e9;
            --orsan-brown: #4e342e;
            --orsan-brown-soft: #efebe9;
            --orsan-gold: #c5a059;
        }

        .text-orsan-green { color: var(--orsan-green) !important; }
        .text-orsan-brown { color: var(--orsan-brown) !important; }

        .btn-orsan-green {
            background: linear-gradient(135deg, #143d2b 0%, #1d583e 100%);
            color: #ffffff !important;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .btn-orsan-green:hover {
            background: linear-gradient(135deg, #0f2f21 0%, #164631 100%);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(20, 61, 43, 0.22);
        }

        /* کارت فیلتر */
        .filter-card-orsan {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-right: 4px solid var(--orsan-green) !important;
            border-radius: 12px;
        }

        /* جدول شکیل اُرسان */
        .table-orsan-list thead th {
            background-color: var(--orsan-green);
            color: #ffffff;
            font-weight: 700;
            font-size: 12.5px;
            padding: 13px 12px;
            border: none;
            white-space: nowrap;
        }
        .table-orsan-list tbody tr {
            transition: background-color 0.15s ease;
        }
        .table-orsan-list tbody tr:hover {
            background-color: #f8faf9;
        }
        .table-orsan-list tbody td {
            padding: 12px;
            border-color: #eef2f6;
            font-size: 13px;
        }

        .num-tabular {
            direction: ltr;
            display: inline-block;
            font-variant-numeric: tabular-nums;
        }

        .energy-pill {
            background-color: var(--orsan-green-soft);
            color: var(--orsan-green);
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12.5px;
        }

        .demand-pill {
            background-color: var(--orsan-brown-soft);
            color: var(--orsan-brown);
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12.5px;
        }

        /* دکمه‌های عملیات جدول */
        .action-btn {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: all 0.18s ease;
        }
        .action-btn:hover:not(:disabled) {
            transform: translateY(-2px);
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid py-3" dir="rtl">

        {{-- هدر صفحه --}}
        <div class="d-md-flex d-block align-items-center justify-content-between mb-4">
            <div>
                <h1 class="page-title fw-bold fs-19 mb-1 text-orsan-green">
                    <i class="ri-flashlight-line align-middle me-1 text-orsan-brown"></i>
                    لیست مصارف و خریدهای برق مشترکین
                </h1>
                <p class="text-muted fs-12 mb-0">
                    مدیریت قرائت کنتور، قراردادهای خرید بورس و دوجانبه و ممیزی صورتحساب‌های دوره‌ای
                </p>
            </div>

            @can('consumptions.create')
                <div class="mt-3 mt-md-0">
                    <a href="{{ route('consumptions.create', request()->only('customer_id')) }}"
                       class="btn btn-orsan-green px-4 py-2 shadow-sm">
                        <i class="ri-add-circle-line align-middle me-1 fs-16"></i>
                        ثبت مصرف جدید
                    </a>
                </div>
            @endcan
        </div>

        {{-- بخش فیلترها (بدون تداخل و مجهز به جستجوی زنده Choices.js) --}}
        <div class="card custom-card filter-card-orsan shadow-sm mb-4">
            <div class="card-body p-3">
                <form action="{{ route('consumptions.index') }}" method="GET">
                    <div class="row align-items-end g-3">
                        <div class="col-lg-5 col-md-5">
                            <label class="form-label fs-12 fw-bold text-dark mb-1">
                                <i class="ri-building-2-line text-orsan-green me-1"></i> مشترک صنعتی:
                            </label>
                            <select name="customer_id" class="form-select">
                                <option value="">همه مشترکین مجاز...</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}" {{ (string) request('customer_id') === (string) $customer->id ? 'selected' : '' }}>
                                        {{ $customer->name }} {{ $customer->bill_identifier ? "({$customer->bill_identifier})" : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-4 col-md-4">
                            <label class="form-label fs-12 fw-bold text-dark mb-1">
                                <i class="ri-calendar-2-line text-orsan-brown me-1"></i> دوره صورتحساب:
                            </label>
                            <select name="period_id" class="form-select searchable-select">
                                <option value="">همه دوره‌ها...</option>
                                @foreach($periods as $period)
                                    <option value="{{ $period->id }}" {{ (string) request('period_id') === (string) $period->id ? 'selected' : '' }}>
                                        {{ $period->name ?? ($period->month_name . ' ' . $period->year) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-lg-3 col-md-3">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-orsan-green flex-fill py-2">
                                    <i class="ri-filter-3-line align-middle me-1"></i> اعمال فیلتر
                                </button>
                                @if(request()->hasAny(['customer_id', 'period_id']))
                                    <a href="{{ route('consumptions.index') }}"
                                       class="btn btn-outline-danger py-2 px-3"
                                       title="حذف فیلترها">
                                        <i class="ri-close-line align-middle"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- جدول رکوردهای مصرفی --}}
        <div class="card custom-card shadow-sm border-0 overflow-hidden" style="border-radius: 12px;">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div class="card-title fw-bold mb-0 text-orsan-green fs-14">
                    <i class="ri-table-line me-1 align-middle"></i> رکوردهای ثبت‌شده
                </div>
                <span class="badge bg-light text-dark border px-3 py-2 fs-12">
                    تعداد کل رکوردها: <strong>{{ number_format($consumptions->total()) }}</strong>
                </span>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 text-nowrap table-orsan-list">
                        <thead>
                        <tr>
                            <th class="text-center" style="width: 55px;">ردیف</th>
                            <th>نام مشترک صنعتی</th>
                            <th class="text-center">دوره صورتحساب</th>
                            <th class="text-center">دیماند مصرفی (kW)</th>
                            <th class="text-center">مجموع انرژی اکتیو (kWh)</th>

                            <th class="text-center" style="width: 165px;">عملیات</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($consumptions as $consumption)
                            @php
                                $totalActiveUse = (float) $consumption->all_mid_use
                                    + (float) $consumption->all_pik_use
                                    + (float) $consumption->all_low_use
                                    + (float) $consumption->all_friday_use;
                            @endphp
                            <tr>
                                <td class="text-center text-muted fw-semibold">
                                    {{ $consumptions->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    <div class="fw-bold text-dark">{{ $consumption->customer->name ?? 'نامشخص' }}</div>
                                    @if($consumption->customer && $consumption->customer->bill_identifier)
                                        <span class="fs-11 text-muted d-block mt-1">
                                                شناسه قبض: <span dir="ltr">{{ $consumption->customer->bill_identifier }}</span>
                                            </span>
                                    @endif
                                </td>

                                <td class="text-center">
                                    @if($consumption->period)
                                        <span class="badge bg-light text-dark border px-3 py-1.5 fs-12 fw-semibold">
                                                {{ $consumption->period->name ?? ($consumption->period->month_name . ' ' . $consumption->period->year) }}
                                            </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger">دوره نامشخص</span>
                                    @endif
                                </td>

                                <td class="text-center">
                                        <span class="demand-pill num-tabular">
                                            {{ number_format($consumption->use_power, 0) }}
                                        </span>
                                </td>

                                <td class="text-center">
                                        <span class="energy-pill num-tabular">
                                            {{ number_format($totalActiveUse, 0) }}
                                        </span>
                                </td>



                                <td class="text-center">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        {{-- آنالیز صورتحساب و مغایرت‌گیری --}}
                                        @can('reports.bill')
                                            <a href="{{ route('reports.bill', ['customer_id' => $consumption->customer_id, 'period_id' => $consumption->period_id]) }}"
                                               class="btn btn-sm btn-outline-success action-btn"
                                               title="آنالیز صورتحساب و مغایرت‌گیری">
                                                <i class="ri-scales-3-line fs-15"></i>
                                            </a>
                                        @endcan

                                        @if(!$consumption->is_locked)
                                            @can('consumptions.create')
                                                <a href="{{ route('consumptions.edit', $consumption->id) }}"
                                                   class="btn btn-sm btn-outline-primary action-btn"
                                                   title="ویرایش مقادیر">
                                                    <i class="ri-edit-line fs-15"></i>
                                                </a>
                                            @endcan

                                            @can('consumptions.delete')
                                                <form action="{{ route('consumptions.destroy', $consumption->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger action-btn"
                                                            onclick="return confirm('آیا از حذف کامل این رکورد مصرفی مطمئن هستید؟')"
                                                            title="حذف رکورد">
                                                        <i class="ri-delete-bin-line fs-15"></i>
                                                    </button>
                                                </form>
                                            @endcan
                                        @else
                                            <button type="button"
                                                    class="btn btn-sm btn-light text-muted border action-btn"
                                                    title="رکورد قفل شده است"
                                                    disabled>
                                                <i class="ri-lock-fill fs-14"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="ri-file-search-line fs-36 d-block mb-2 text-secondary opacity-50"></i>
                                    <div class="fw-bold text-dark mb-1">رکوردی یافت نشد</div>
                                    <span class="fs-12">
                                            @if(request()->hasAny(['customer_id', 'period_id']))
                                            هیچ رکوردی با فیلترهای انتخاب‌شده مطابقت ندارد.
                                        @else
                                            تاکنون هیچ اطلاعات مصرفی برای مشترکین زیرمجموعه شما ثبت نشده است.
                                        @endif
                                        </span>
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($consumptions->hasPages())
                <div class="card-footer border-top bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="text-muted fs-12">
                        نمایش {{ $consumptions->firstItem() }} تا {{ $consumptions->lastItem() }} از {{ $consumptions->total() }} رکورد
                    </span>
                    <div>
                        {{ $consumptions->appends(request()->query())->links() }}
                    </div>
                </div>
            @endif
        </div>

    </div>
@endsection
