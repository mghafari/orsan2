@extends('layouts.master')
@section('title', 'مدیریت دوره‌های زمانی')

@section('content')
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <div>
            <h1 class="page-title fw-bold fs-20 mb-1" style="color: #8b5a2b;">
                <i class="ri-calendar-2-line align-middle me-1"></i> لیست دوره‌ها و ماه‌ها
            </h1>
            <p class="text-muted fs-13 mb-0">ایجاد دوره‌های جدید و ثبت نرخ‌های داینامیک برق</p>
        </div>
        <div class="ms-md-1 ms-0 mt-3 mt-md-0">
            <a href="{{ route('periods.create') }}" class="btn btn-wave shadow-sm" style="background-color: #1a4d2e; color: white;">
                <i class="ri-add-line align-middle me-1"></i> ثبت دوره جدید
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-12">
            <div class="card custom-card shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap align-middle mb-0">
                            <thead style="background-color: #f9fbf9; border-bottom: 2px solid #8b5a2b;">
                            <tr>
                                <th scope="col" class="text-center" style="width: 50px;">#</th>
                                <th scope="col">نام دوره</th>
                                <th scope="col">سال</th>
                                <th scope="col">وضعیت</th>
                                <th scope="col" class="text-center">عملیات و ثبت نرخ</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($periods as $period)
                                <tr>
                                    <td class="text-center text-muted">{{ $loop->iteration }}</td>
                                    <td class="fw-bold text-dark fs-15">{{ $period->month_name }}</td>
                                    <td class="fw-medium text-muted fs-14" dir="ltr">{{ $period->year }}</td>
                                    <td>
                                        @if($period->status == 1)
                                            <span class="badge bg-success-transparent text-success px-2 py-1">فعال</span>
                                        @else
                                            <span class="badge bg-danger-transparent text-danger px-2 py-1">غیرفعال</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <!-- دکمه جادویی ثبت نرخ‌ها -->
                                        <a href="{{ route('periods.rates', $period->id) }}" class="btn btn-sm btn-wave rounded-pill px-3 shadow-sm me-2" style="background-color: #1a4d2e; color: white;">
                                            <i class="ri-money-dollar-circle-line align-middle me-1"></i> مدیریت نرخ‌ها
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center p-5">
                                        <h5 class="text-muted">هنوز هیچ دوره‌ای ثبت نشده است.</h5>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($periods->hasPages())
                    <div class="card-footer border-top-0 bg-white p-3">
                        {{ $periods->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
