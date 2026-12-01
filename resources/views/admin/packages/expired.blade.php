@extends('layouts.master')
@section('title', 'عدم اعتبار پکیج نرم‌افزاری')

@section('content')
    <div class="container py-5" dir="rtl">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card custom-card shadow-sm border-0 text-center p-4" style="border-top: 4px solid #dc2626;">
                    <div class="card-body">
                        <i class="ri-timer-flash-line text-danger" style="font-size: 52px;"></i>
                        <h5 class="fw-bold text-dark mt-3">اعتبار پکیج نرم‌افزاری شما به پایان رسیده است</h5>
                        <p class="text-muted fs-13 mt-2">
                            @if($latestPackage)
                                پکیج <strong>«{{ $latestPackage->package->name }}»</strong> در تاریخ
                                <strong>{{ $latestPackage->expires_at->format('Y/m/d') }}</strong> منقضی شده است.
                            @else
                                هنوز هیچ پکیج نرم‌افزاری فعالی برای حساب کاربری شما تعریف نشده است.
                            @endif
                            برای تمدید یا فعال‌سازی اشتراک جدید، لطفاً با مدیر ارشد سیستم تماس بگیرید.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
