@extends('layouts.master')

@section('title', 'مدیریت مشترکین برق')

@push('styles')
    <style>
        .text-custom-brown { color: #8b5a2b !important; }
        .bg-custom-green { background-color: #1a4d2e !important; color: #fff !important; }
        .btn-custom-green { background-color: #1a4d2e; color: #fff; transition: all 0.3s; border: none; }
        .btn-custom-green:hover { background-color: #133a22; color: #fff; box-shadow: 0 4px 8px rgba(26, 77, 46, 0.2); transform: translateY(-1px); }
        .table-custom-header th { color: #1a4d2e; font-weight: 600; border-bottom: 2px solid #8b5a2b !important; background-color: #f9fbf9; }
        .action-btn { transition: all 0.2s; display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; padding: 0; }
        .action-btn:hover { transform: scale(1.1); }
    </style>
@endpush

@section('content')
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <div>
            <h1 class="page-title fw-bold fs-20 mb-1 text-custom-brown">
                <i class="ri-building-4-line align-middle me-1"></i> لیست مشترکین و کارخانه‌ها
            </h1>
            <p class="text-muted fs-13 mb-0">مدیریت اطلاعات پایه، دیماند و گروه‌های مشترکین</p>
        </div>
        <div class="ms-md-1 ms-0 mt-3 mt-md-0">
            <a href="{{ route('customers.create') }}" class="btn btn-custom-green btn-wave shadow-sm">
                <i class="ri-add-line align-middle me-1"></i> ثبت مشترک جدید
            </a>
        </div>
    </div>

    <!-- باکس فیلتر و جستجو -->
    <div class="card custom-card shadow-sm mb-4 border-0">
        <div class="card-body p-3">
            <form action="{{ route('customers.index') }}" method="GET" class="row g-3 align-items-end">

                <!-- جستجوی متنی -->
                <div class="col-lg-4 col-md-6">
                    <label class="form-label fs-13 text-muted fw-medium">جستجو (نام، کنتور، قبض)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="ri-search-line text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-start-0" value="{{ request('search') }}" placeholder="عبارت مورد نظر...">
                    </div>
                </div>

                <!-- فیلتر ولتاژ -->
                <div class="col-lg-3 col-md-6">
                    <label class="form-label fs-13 text-muted fw-medium">سطح ولتاژ</label>
                    <select name="voltage_level" class="form-select">
                        <option value="">همه موارد</option>
                        <option value="فوق توزیع" {{ request('voltage_level') == 'فوق توزیع' ? 'selected' : '' }}>فوق توزیع</option>
                        <option value="متوسط" {{ request('voltage_level') == 'متوسط' ? 'selected' : '' }}>متوسط</option>
                        <option value="ضعیف" {{ request('voltage_level') == 'ضعیف' ? 'selected' : '' }}>ضعیف</option>
                    </select>
                </div>

                <!-- فیلتر گروه‌های جدید -->
                <div class="col-lg-3 col-md-6">
                    <label class="form-label fs-13 text-muted fw-medium">گروه مشترک</label>
                    <select name="group_id" class="form-select">
                        <option value="">همه گروه‌ها</option>
                        @foreach($groups as $group)
                            <option value="{{ $group->id }}" {{ request('group_id') == $group->id ? 'selected' : '' }}>
                                {{ $group->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- دکمه‌های عملیات -->
                <div class="col-lg-2 col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-custom-green flex-fill shadow-sm">
                        اعمال
                    </button>
                    <a href="{{ route('customers.index') }}" class="btn btn-light border flex-fill" data-bs-toggle="tooltip" title="پاک کردن فیلترها">
                        <i class="ri-refresh-line align-middle"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- جدول نمایش اطلاعات -->
    <div class="row">
        <div class="col-xl-12">
            <div class="card custom-card shadow-sm border-0 overflow-hidden">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap align-middle mb-0">
                            <thead class="table-custom-header">
                            <tr>
                                <th scope="col" class="text-center" style="width: 50px;">#</th>
                                <th scope="col">نام مشترک</th>
                                <th scope="col">گروه‌ها</th>
                                <th scope="col">قدرت قراردادی</th>
                                <th scope="col">ولتاژ</th>
                                <th scope="col">شناسه قبض</th>
                                <th scope="col" class="text-center" style="width: 120px;">عملیات</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($customers as $customer)
                                <tr>
                                    <td class="text-center text-muted fw-medium">
                                        {{ $loop->iteration + ( ($customers->currentPage() - 1) * $customers->perPage() ) }}
                                    </td>
                                    <td class="fw-bold text-dark fs-14">{{ $customer->name }}</td>
                                    <td>
                                        @if($customer->groups->count() > 0)
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach($customer->groups as $group)
                                                    <span class="badge bg-light text-dark border fs-11">
                                                        {{ $group->name }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-muted fs-12">بدون گروه</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($customer->contracted_demand)
                                            <span class="fw-bold">{{ number_format($customer->contracted_demand) }}</span> <span class="text-muted fs-11">kW</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>
                                        @if($customer->voltage_level == 'فوق توزیع')
                                            <span class="badge bg-danger-transparent text-danger px-2 py-1">فوق توزیع</span>
                                        @elseif($customer->voltage_level == 'متوسط')
                                            <span class="badge bg-warning-transparent text-warning px-2 py-1">متوسط</span>
                                        @elseif($customer->voltage_level == 'ضعیف')
                                            <span class="badge bg-success-transparent text-success px-2 py-1">ضعیف</span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="text-muted fs-13" dir="ltr">{{ $customer->bill_identifier ?? '-' }}</td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-2">
                                            <a href="{{ route('customers.edit', $customer->id) }}" class="btn btn-sm btn-outline-info action-btn rounded-circle" data-bs-toggle="tooltip" title="ویرایش">
                                                <i class="ri-edit-line fs-15"></i>
                                            </a>
                                            <form action="{{ route('customers.destroy', $customer->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger action-btn rounded-circle" onclick="return confirm('آیا از حذف این مشترک مطمئن هستید؟')" data-bs-toggle="tooltip" title="حذف">
                                                    <i class="ri-delete-bin-line fs-15"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7">
                                        <div class="text-center p-5">
                                            <i class="ri-building-line" style="font-size: 4rem; color: #e9ecef;"></i>
                                            <h5 class="mt-3 fw-bold text-custom-brown">هیچ مشترکی یافت نشد!</h5>
                                            <p class="text-muted fs-13">شما هنوز هیچ مشترک یا کارخانه‌ای در سیستم ثبت نکرده‌اید.</p>
                                            <a href="{{ route('customers.create') }}" class="btn btn-sm btn-custom-green mt-2 px-4">
                                                ثبت اولین مشترک
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if($customers->hasPages())
                    <div class="card-footer border-top-0 bg-white p-3">
                        <div class="d-flex justify-content-center">
                            {{ $customers->links() }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            });
        });
    </script>
@endpush
