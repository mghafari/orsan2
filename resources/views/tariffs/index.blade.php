@extends('layouts.master')

@section('title', 'مدیریت تعرفه‌ها')

@push('styles')
    <style>
        /* ترکیب رنگی اختصاصی */
        .text-custom-brown { color: #8b5a2b !important; }
        .bg-custom-green { background-color: #1a4d2e !important; color: #fff !important; }

        /* استایل دکمه اصلی */
        .btn-custom-green { background-color: #1a4d2e; color: #fff; transition: all 0.3s; border: none; }
        .btn-custom-green:hover { background-color: #133a22; color: #fff; box-shadow: 0 4px 8px rgba(26, 77, 46, 0.2); transform: translateY(-1px); }

        /* استایل جدول */
        .table-custom-header th { color: #1a4d2e; font-weight: 600; border-bottom: 2px solid #8b5a2b !important; background-color: #f9fbf9; }
        .badge-brown { background-color: rgba(139, 90, 43, 0.1); color: #8b5a2b; border: 1px solid rgba(139, 90, 43, 0.2); }

        /* انیمیشن دکمه‌های عملیات */
        .action-btn { transition: all 0.2s; display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; padding: 0; }
        .action-btn:hover { transform: scale(1.1); }
    </style>
@endpush

@section('content')
    <!-- بخش هدر صفحه -->
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <div>
            <h1 class="page-title fw-bold fs-20 mb-1 text-custom-brown">
                <i class="ri-file-list-3-line align-middle me-1"></i> لیست تعرفه‌های برق
            </h1>
            <p class="text-muted fs-13 mb-0">مدیریت و قیمت‌گذاری پایه برای انواع تعرفه‌های مصرفی</p>
        </div>
        <div class="ms-md-1 ms-0 mt-3 mt-md-0">
            <a href="{{ route('tariffs.create') }}" class="btn btn-custom-green btn-wave shadow-sm">
                <i class="ri-add-line align-middle me-1"></i> ثبت تعرفه جدید
            </a>
        </div>
    </div>

    <!-- کارت اصلی جدول -->
    <div class="row">
        <div class="col-xl-12">
            <div class="card custom-card shadow-sm border-0 overflow-hidden">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover text-nowrap align-middle mb-0">
                            <thead class="table-custom-header">
                            <tr>
                                <th scope="col" class="text-center" style="width: 50px;">#</th>
                                <th scope="col">کد تعرفه</th>
                                <th scope="col">نام تعرفه</th>
                                <th scope="col">ضریب ECA</th>
                                <th scope="col" class="text-center" style="width: 120px;">عملیات</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($tariffs as $tariff)
                                <tr>
                                    <td class="text-center text-muted fw-medium">
                                        {{ $loop->iteration + ( ($tariffs->currentPage() - 1) * $tariffs->perPage() ) }}
                                    </td>
                                    <td>
                                    <span class="badge badge-brown px-2 py-1 fs-12 fw-medium rounded-pill">
                                        <i class="ri-barcode-box-line align-middle me-1"></i>{{ $tariff->code }}
                                    </span>
                                    </td>
                                    <td class="fw-bold text-dark fs-14">{{ $tariff->name }}</td>
                                    <td>
                                        @if($tariff->eca_coefficient)
                                            <span class="text-success fw-bold fs-14" style="letter-spacing: 1px;">
                                            {{ number_format($tariff->eca_coefficient, 4) }}
                                        </span>
                                        @else
                                            <span class="text-muted fs-12">ندارد</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-2">
                                            <a href="{{ route('tariffs.edit', $tariff->id) }}" class="btn btn-sm btn-outline-info action-btn rounded-circle" data-bs-toggle="tooltip" title="ویرایش تعرفه">
                                                <i class="ri-edit-line fs-15"></i>
                                            </a>
                                            <form action="{{ route('tariffs.destroy', $tariff->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger action-btn rounded-circle" onclick="return confirm('آیا از حذف این تعرفه مطمئن هستید؟')" data-bs-toggle="tooltip" title="حذف تعرفه">
                                                    <i class="ri-delete-bin-line fs-15"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <!-- حالت خالی (بدون داده) -->
                                <tr>
                                    <td colspan="5">
                                        <div class="text-center p-5">
                                            <i class="ri-inbox-archive-line" style="font-size: 4rem; color: #e9ecef;"></i>
                                            <h5 class="mt-3 fw-bold text-custom-brown">هیچ تعرفه‌ای یافت نشد!</h5>
                                            <p class="text-muted fs-13">شما هنوز هیچ تعرفه برقی در سیستم ثبت نکرده‌اید.</p>
                                            <a href="{{ route('tariffs.create') }}" class="btn btn-sm btn-custom-green mt-2 px-4">
                                                ثبت اولین تعرفه
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- بخش صفحه‌بندی -->
                @if($tariffs->hasPages())
                    <div class="card-footer border-top-0 bg-white p-3">
                        <div class="d-flex justify-content-center">
                            {{ $tariffs->links() }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // فعال‌سازی Tooltip های بوت‌استرپ برای نمایش راهنمای دکمه‌ها
        document.addEventListener("DOMContentLoaded", function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            });
        });
    </script>
@endpush
