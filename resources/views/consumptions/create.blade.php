@extends('layouts.master')

@section('title', isset($consumption) ? 'ویرایش مصرف دوره' : 'ثبت مصرف جدید مشترک')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .text-custom-brown { color: #8b5a2b !important; }
        .text-custom-green { color: #1a4d2e !important; }
        .bg-custom-green { background-color: #1a4d2e !important; color: #fff !important; }
        .btn-custom-green { background-color: #1a4d2e; color: #fff; border: none; transition: all 0.2s; }
        .btn-custom-green:hover { background-color: #133a22; color: #fff; box-shadow: 0 4px 10px rgba(26,77,46,0.25); }
        .section-title { font-size: 1.05rem; font-weight: 700; color: #1a4d2e; border-bottom: 2px solid #8b5a2b; padding-bottom: 0.5rem; margin-bottom: 1.25rem; }
        .purchase-item { border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; background-color: #ffffff; margin-bottom: 1rem; }
        .purchase-item[data-editing="0"] input,
        .purchase-item[data-editing="0"] select { background-color: #f8fafc; border-color: #e2e8f0; pointer-events: none; }
        .total-consumption-box { background: linear-gradient(135deg, #1a4d2e 0%, #133a22 100%); color: white; border-radius: 8px; padding: 1rem 1.5rem; box-shadow: 0 4px 15px rgba(26,77,46,0.15); }

             /* کلاس درخشش سبز فعال روی اینپوت‌ها و Select2 */
         .ai-glow-active {
             background-color: #bbf7d0 !important;
             border-color: #059669 !important;
             box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.3) !important;
             transition: all 0.25s ease-in-out !important;
         }

        /* بازگشت نرم و تدریجی به حالت عادی */
        .ai-glow-fade {
            transition: background-color 1.8s ease, border-color 1.8s ease, box-shadow 1.8s ease !important;
        }

        /* استایل اختصاصی Toast هماهنگ با پالت سبز و قهوه‌ای */
        .ai-toast-popup {
            border-right: 5px solid #143d2b !important;
            border-radius: 10px !important;
            box-shadow: 0 10px 25px rgba(20, 61, 43, 0.15) !important;
            font-family: 'Vazirmatn', Tahoma, sans-serif !important;
        }
    </style>


@endpush

@section('content')
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <h1 class="page-title fw-bold fs-20 mb-1 text-custom-brown">
            <i class="ri-flashlight-line align-middle me-1"></i> {{ isset($consumption) ? 'ویرایش مصرف مشترک' : 'ثبت مصرف جدید مشترک' }}
        </h1>
    </div>

    <!-- ماژول هوش مصنوعی -->
    @include('consumptions.partials._ai_uploader')

    <form action="{{ isset($consumption) ? route('consumptions.update', $consumption) : route('consumptions.store') }}" method="POST" id="consumption-form">
        @csrf
        @if(isset($consumption)) @method('PUT') @endif

        @include('consumptions.partials._customer_period')
        @include('consumptions.partials._meter_readings')
        @include('consumptions.partials._financials')
        @include('consumptions.partials._purchases')

        <div class="text-end mb-5">
            <button type="submit" class="btn btn-lg btn-custom-green px-5 shadow">
                <i class="ri-save-3-line align-middle me-1"></i> ثبت نهایی
            </button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    @include('consumptions.partials._scripts')
@endpush
