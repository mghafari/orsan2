@extends('layouts.master')
@section('title', 'مدیریت نرخ‌های دوره')

@push('styles')
    <style>
        .nav-tabs-custom .nav-link {
            color: #6c757d;
            border: none;
            border-bottom: 3px solid transparent;
            padding: 12px 20px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .nav-tabs-custom .nav-link:hover { color: #8b5a2b; }
        .nav-tabs-custom .nav-link.active {
            color: #1a4d2e;
            border-bottom: 3px solid #1a4d2e;
            background: transparent;
            font-weight: bold;
        }
        .input-rate { border-radius: 8px; border: 1px solid #dee2e6; }
        .input-rate:focus { border-color: #1a4d2e; box-shadow: 0 0 0 0.25rem rgba(26, 77, 46, 0.1); }
    </style>
@endpush

@section('content')
    <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
        <div>
            <h1 class="page-title fw-bold fs-20 mb-1" style="color: #8b5a2b;">
                ثبت نرخ‌ها برای دوره: <span class="text-dark">{{ $period->month_name }} {{ $period->year }}</span>
            </h1>
            <p class="text-muted fs-13 mb-0">پارامترهای مالی را به تفکیک هر گروه وارد کنید.</p>
        </div>
        <div class="ms-md-1 ms-0 mt-3 mt-md-0">
            <a href="{{ route('periods.index') }}" class="btn btn-light btn-wave border">بازگشت به دوره‌ها</a>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card custom-card shadow-sm border-0">
                <!-- منوی تب‌ها -->
                <div class="card-header border-bottom-0 pb-0">
                    <ul class="nav nav-tabs nav-tabs-custom flex-nowrap overflow-auto" role="tablist">
                        @foreach($groups as $group)
                            <li class="nav-item" role="presentation">
                                <a href="{{ route('periods.rates', ['period' => $period->id, 'group_id' => $group->id]) }}"
                                   class="nav-link text-nowrap {{ $selectedGroupId == $group->id ? 'active' : '' }}">
                                    {{ $group->name }}
                                    <span class="badge bg-light text-muted border ms-2 fs-10">اولویت: {{ $group->priority }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <!-- فرم ورود مقادیر -->
                <div class="card-body p-4 bg-light rounded-bottom">

                    @php
                        $currentGroup = $groups->firstWhere('id', $selectedGroupId);
                    @endphp

                    <div class="alert alert-info border-0 shadow-sm mb-4 d-flex align-items-center">
                        <i class="ri-information-line fs-20 me-2"></i>
                        <div>
                            در حال ویرایش نرخ‌های اختصاصی گروه <strong>«{{ $currentGroup->name ?? 'نامشخص' }}»</strong> هستید.
                            اگر فیلدی را خالی بگذارید، سیستم به طور خودکار نرخ را از گروه‌های پایه (با اولویت کمتر) می‌خواند.
                        </div>
                    </div>

                    <form action="{{ route('periods.rates.store', $period->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="group_id" value="{{ $selectedGroupId }}">

                        @if($currentGroup)
                            <div class="mb-4 d-flex flex-wrap align-items-center gap-2">
                                <button type="button" id="copy-previous-rates" class="btn btn-outline-success btn-wave"
                                        @disabled($previousTerms === [])>
                                    <i class="ri-file-copy-line align-middle me-1" aria-hidden="true"></i> کپی از دوره قبلی
                                </button>
                                <span id="copy-previous-rates-status" class="text-muted fs-13" role="status">
                                    @if(!$previousPeriod)
                                        دوره قبلی ثبت نشده است.
                                    @elseif($previousTerms === [])
                                        برای این گروه در {{ $previousPeriod->month_name }} {{ $previousPeriod->year }} نرخ قابل کپی ثبت نشده است.
                                    @else
                                        دوره مبدأ {{ $previousPeriod->month_name }} {{ $previousPeriod->year }}
                                    @endif
                                </span>
                            </div>
                        @endif

                        <div class="row g-4">
                            @foreach($termSettings as $setting)
                                <div class="col-xl-3 col-lg-4 col-md-6">
                                    <div class="p-3 bg-white border rounded shadow-sm h-100">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1 d-block text-truncate" title="{{ $setting->name }}">
                                            {{ $setting->name }}
                                        </label>
                                        <div class="text-muted fs-11 mb-2 font-monospace">{{ $setting->key_name }}</div>

                                        <input type="number" step="any"
                                               name="terms[{{ $setting->id }}]"
                                               class="form-control form-control-sm input-rate"
                                               value="{{ old('terms.'.$setting->id, $existingTerms[$setting->id] ?? '') }}"
                                               @if(array_key_exists($setting->id, $previousTerms))
                                                   data-previous-rate="{{ $previousTerms[$setting->id] }}"
                                               @endif
                                               placeholder="مقدار را وارد کنید..." dir="ltr">
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                            <button type="submit" class="btn btn-lg px-5 shadow-sm" style="background-color: #1a4d2e; color: white;">
                                <i class="ri-save-line align-middle me-1"></i> ذخیره تغییرات گروه {{ $currentGroup->name ?? '' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const copyPreviousRatesButton = document.getElementById('copy-previous-rates');

        copyPreviousRatesButton?.addEventListener('click', () => {
            for (const input of copyPreviousRatesButton.form.querySelectorAll('[data-previous-rate]')) {
                input.value = input.dataset.previousRate;
            }

            document.getElementById('copy-previous-rates-status').textContent =
                'نرخ‌ها در فرم کپی شدند. برای ثبت، تغییرات گروه را ذخیره کنید.';
        });
    </script>
@endpush
