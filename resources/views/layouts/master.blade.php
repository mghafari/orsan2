<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
    @include('layouts.partials.pwa')

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <title>@yield('title', 'ORSAN')</title>

    <link rel="icon"
          href="{{ asset('assets/images/brand-logos/favicon.ico') }}"
          type="image/x-icon">

    <!-- Choices -->
    <script src="{{ asset('assets/libs/choices.js/public/assets/scripts/choices.min.js') }}"></script>

    <!-- Main Theme -->
    <script src="{{ asset('assets/js/main.js') }}"></script>

    <!-- Bootstrap -->
    <link href="{{ asset('assets/libs/bootstrap/css/bootstrap.rtl.min.css') }}"
          rel="stylesheet">

    <!-- Styles -->
    <link href="{{ asset('assets/css/styles.css') }}"
          rel="stylesheet">

    <!-- Icons -->
    <link href="{{ asset('assets/css/icons.css') }}"
          rel="stylesheet">

    <!-- Waves -->
    <link href="{{ asset('assets/libs/node-waves/waves.min.css') }}"
          rel="stylesheet">

    <!-- Simplebar -->
    <link href="{{ asset('assets/libs/simplebar/simplebar.min.css') }}"
          rel="stylesheet">

    <!-- Flatpickr -->
    <link href="{{ asset('assets/libs/flatpickr/flatpickr.min.css') }}"
          rel="stylesheet">

    <!-- Pickr -->
    <link href="{{ asset('assets/libs/@simonwep/pickr/themes/nano.min.css') }}"
          rel="stylesheet">

    <!-- Choices -->
    <link href="{{ asset('assets/libs/choices.js/public/assets/styles/choices.min.css') }}"
          rel="stylesheet">

    <!-- AutoComplete -->
    <link href="{{ asset('assets/libs/@tarekraafat/autocomplete.js/css/autoComplete.css') }}"
          rel="stylesheet">

    <!-- Swiper -->
    <link href="{{ asset('assets/libs/swiper/swiper-bundle.min.css') }}"
          rel="stylesheet">

    <link rel="stylesheet"
          href="{{ asset('assets/vendor/toastr/toastr.min.css') }}">

    <!-- استایل اختصاصی دراپ‌داون‌های قابل جستجو (Choices.js RTL) -->
    <style>
        .choices {
            margin-bottom: 0;
            font-family: inherit;
            direction: rtl;
            text-align: right;
        }
        .choices__inner {
            min-height: 38px;
            padding: 4px 12px 4px 32px !important;
            background-color: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            font-size: 13px;
            display: flex;
            align-items: center;
        }
        .is-focused .choices__inner,
        .is-open .choices__inner {
            border-color: #143d2b;
            box-shadow: 0 0 0 0.2rem rgba(20, 61, 43, 0.15);
        }
        .choices[data-type*="select-one"]::after {
            right: auto;
            left: 11.5px;
        }
        .choices[data-type*="select-one"] .choices__button {
            right: auto;
            left: 26px;
        }
        .choices__list--dropdown {
            z-index: 1055 !important;
            border-color: #cbd5e1;
            border-radius: 0.375rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        .choices__list--dropdown .choices__input {
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            font-size: 12.5px;
            padding: 8px 12px;
            text-align: right;
        }
        .choices__list--dropdown .choices__item {
            font-size: 13px;
            padding: 8px 12px;
            text-align: right;
        }
        .choices__list--dropdown .choices__item--selectable.is-highlighted {
            background-color: #e8f5e9;
            color: #143d2b;
            font-weight: 600;
        }
    </style>

    @stack('styles')

</head>

<body>
<!-- Loader -->
<div id="loader" class="d-flex align-items-center justify-content-center position-fixed top-0 start-0 w-100 h-100 bg-white" style="z-index: 99999;">
    <div class="spinner-border text-success" role="status">
        <span class="visually-hidden">در حال بارگذاری...</span>
    </div>
</div>
<!-- /Loader -->

<div class="page">

    @include('layouts.partials.header')

    @include('layouts.partials.sidebar')

    <div class="main-content app-content">

        <div class="container-fluid">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')

        </div>

    </div>

    <!-- Scroll To Top -->
    <div class="scrollToTop">
        <span class="arrow"><i class="ri-arrow-up-s-fill fs-20"></i></span>
    </div>
    <div id="back-to-top"></div>
    <!-- /Scroll To Top -->
</div>


<!-- Popper JS -->
<script src="{{ asset('assets/libs/@popperjs/core/umd/popper.min.js') }}"></script>
<!-- jquery -->
<script src="{{ asset('assets/js/jquery-3.7.1.min.js') }}"></script>
<!-- persianDatepicker -->
<script src="{{ asset('assets/js/persianDatepicker.min.js') }}"></script>

<!-- Bootstrap JS -->
<script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

<!-- Node Waves JS -->
<script src="{{ asset('assets/libs/node-waves/waves.min.js') }}"></script>

<!-- Simplebar JS -->
<script src="{{ asset('assets/libs/simplebar/simplebar.min.js') }}"></script>
<script src="{{ asset('assets/js/simplebar.js') }}"></script>

<!-- Auto Complete JS -->
<script src="{{ asset('assets/libs/@tarekraafat/autocomplete.js/autoComplete.min.js') }}"></script>

<!-- Color Picker JS -->
<script src="{{ asset('assets/libs/@simonwep/pickr/pickr.es5.min.js') }}"></script>

<!-- Flatpickr JS -->
<script src="{{ asset('assets/libs/flatpickr/flatpickr.min.js') }}"></script>

<!-- ApexCharts -->
<script src="{{ asset('assets/libs/apexcharts/apexcharts.min.js') }}"></script>

<!-- Swiper -->
<script src="{{ asset('assets/libs/swiper/swiper-bundle.min.js') }}"></script>

<!-- Sticky -->
<script src="{{ asset('assets/js/sticky.js') }}"></script>

<!-- Menu -->
<script src="{{ asset('assets/js/defaultmenu.min.js') }}"></script>

<!-- Custom -->
<script src="{{ asset('assets/js/custom.js') }}"></script>

<!-- Toastr -->
<script src="{{ asset('assets/vendor/toastr/toastr.min.js') }}"></script>
<script>
    toastr.options = {
        "closeButton": true,
        "progressBar": true,
        "positionClass": "toast-top-left",
        "timeOut": "3000"
    };
</script>

@if(session('success'))
    <script>toastr.success("{{ session('success') }}");</script>
@endif

@if(session('error'))
    <script>toastr.error("{{ session('error') }}");</script>
@endif

@if(session('warning'))
    <script>toastr.warning("{{ session('warning') }}");</script>
@endif

@if(session('info'))
    <script>toastr.info("{{ session('info') }}");</script>
@endif

<!-- فعال‌سازی خودکار جستجو روی تمام سلکت‌باکس‌های انتخاب مشترک -->
<script>
    window.initSearchableSelects = function (container = document) {
        if (typeof Choices === 'undefined') return;

        container.querySelectorAll('select.searchable-select, select[name="customer_id"]').forEach((selectEl) => {
            if (selectEl.dataset.choicesInitialized === 'true') return;

            const choicesInstance = new Choices(selectEl, {
                searchEnabled: true,
                shouldSort: false,
                allowHTML: false,
                removeItemButton: selectEl.multiple,
                itemSelectText: '',
                noResultsText: 'موردی یافت نشد',
                noChoicesText: 'گزینه‌ای موجود نیست',
            });

            selectEl.choicesInstance = choicesInstance;
            selectEl.dataset.choicesInitialized = 'true';
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.initSearchableSelects();
    });
</script>

@stack('scripts')

</body>

</html>
