@extends('layouts.master')
@section('title', 'تعریف دوره جدید')

@section('content')
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <h1 class="page-title fw-semibold fs-18 mb-0" style="color: #8b5a2b;">تعریف دوره زمانی جدید</h1>
        <div class="ms-md-1 ms-0">
            <a href="{{ route('periods.index') }}" class="btn btn-light btn-wave border">بازگشت به لیست</a>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-6 col-lg-8 col-md-12 mx-auto">
            <div class="card custom-card shadow-sm border-0">
                <div class="card-body p-4">
                    <form action="{{ route('periods.store') }}" method="POST">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-medium" style="color: #8b5a2b;">ماه <span class="text-danger">*</span></label>
                                <select name="month" class="form-select" required>
                                    <option value="">-- انتخاب ماه --</option>
                                    @php
                                        $months = [1=>'فروردین', 2=>'اردیبهشت', 3=>'خرداد', 4=>'تیر', 5=>'مرداد', 6=>'شهریور', 7=>'مهر', 8=>'آبان', 9=>'آذر', 10=>'دی', 11=>'بهمن', 12=>'اسفند'];
                                    @endphp
                                    @foreach($months as $key => $monthName)
                                        <option value="{{ $key }}" {{ old('month') == $key ? 'selected' : '' }}>{{ $monthName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-medium" style="color: #8b5a2b;">سال <span class="text-danger">*</span></label>
                                <input type="number" name="year" class="form-control" value="{{ old('year', 1405) }}" min="1400" max="1499" required>
                            </div>
                            <div class="col-12 mb-4">
                                <label class="form-label fw-medium" style="color: #8b5a2b;">وضعیت دوره</label>
                                <select name="status" class="form-select">
                                    <option value="1" {{ old('status') == '1' ? 'selected' : '' }}>فعال (قابل محاسبه)</option>
                                    <option value="-1" {{ old('status') == '-1' ? 'selected' : '' }}>غیرفعال (بایگانی)</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-lg w-100 shadow-sm" style="background-color: #1a4d2e; color: white;">
                            ثبت دوره
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
