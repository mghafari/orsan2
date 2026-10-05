<aside class="app-sidebar sticky" id="sidebar">

    <!-- Start::main-sidebar-header -->
    <div class="main-sidebar-header">
        <a href="{{ url('/') }}" class="header-logo">
            <img src="{{ asset('assets/images/brand-logos/desktop-logo.png') }}" alt="logo" class="desktop-logo">
            <img src="{{ asset('assets/images/brand-logos/toggle-dark.png') }}" alt="logo" class="toggle-dark">
            <img src="{{ asset('assets/images/brand-logos/desktop-dark.png') }}" alt="logo" class="desktop-dark">
            <img src="{{ asset('assets/images/brand-logos/toggle-logo.png') }}" alt="logo" class="toggle-logo">
            <img src="{{ asset('assets/images/brand-logos/toggle-white.png') }}" alt="logo" class="toggle-white">
            <img src="{{ asset('assets/images/brand-logos/desktop-white.png') }}" alt="logo" class="desktop-white">
        </a>
    </div>
    <!-- End::main-sidebar-header -->

    <!-- Start::main-sidebar -->
    <div class="main-sidebar" id="sidebar-scroll">

        <!-- Start::nav -->
        <nav class="main-menu-container nav nav-pills flex-column sub-open">
            <div class="slide-left" id="slide-left">
                <svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24" viewBox="0 0 24 24">
                    <path d="M13.293 6.293 7.586 12l5.707 5.707 1.414-1.414L10.414 12l4.293-4.293z"></path>
                </svg>
            </div>

            <ul class="main-menu">

                <!-- دسته بندی: عمومی -->
                <li class="slide__category"><span class="category-name">اصلی</span></li>

                <li class="slide">
                    <a href="{{ url('/') }}" class="side-menu__item {{ request()->is('/') ? 'active' : '' }}">
                        <i class="ri-dashboard-3-line side-menu__icon fs-18"></i>
                        <span class="side-menu__label">داشبورد</span>
                    </a>
                </li>

                <!-- دسته بندی: عملیات مصرف و خرید -->
                <li class="slide__category"><span class="category-name">پایش مصرف و انرژی</span></li>

                <!-- منوی آبشاری مصارف و خریدها -->
                <li class="slide has-sub {{ request()->routeIs('consumptions.*') ? 'open active' : '' }}">
                    <a href="javascript:void(0);" class="side-menu__item {{ request()->routeIs('consumptions.*') ? 'active' : '' }}">
                        <i class="ri-flashlight-line side-menu__icon fs-18"></i>
                        <span class="side-menu__label">مصارف و خرید برق</span>
                        <i class="ri-arrow-left-s-line side-menu__angle"></i>
                    </a>
                    <ul class="slide-menu child1 {{ request()->routeIs('consumptions.*') ? 'active' : '' }}">
                        <li class="slide">
                            <a href="{{ route('consumptions.index') }}" class="side-menu__item {{ request()->routeIs('consumptions.index') ? 'active' : '' }}">
                                لیست مصارف مشترکین
                            </a>
                        </li>
                        <li class="slide">
                            <a href="{{ route('consumptions.create') }}" class="side-menu__item {{ request()->routeIs('consumptions.create') ? 'active' : '' }}">
                                ثبت مصرف جدید
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- مشترکین صنعتی -->
                <li class="slide">
                    <a href="{{ route('customers.index') }}" class="side-menu__item {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                        <i class="ri-building-line side-menu__icon fs-18"></i>
                        <span class="side-menu__label">مشترکین صنعتی</span>
                    </a>
                </li>

                <!-- دسته بندی: تنظیمات و نرخ‌های پایه -->
                <li class="slide__category"><span class="category-name">تعرفه‌گذاری و پایه‌ها</span></li>

                <!-- دوره‌های صورتحساب و نرخ‌ها -->
                <li class="slide">
                    <a href="{{ route('periods.index') }}" class="side-menu__item {{ request()->routeIs('periods.*') ? 'active' : '' }}">
                        <i class="ri-calendar-2-line side-menu__icon fs-18"></i>
                        <span class="side-menu__label">دوره‌های صورتحساب</span>
                    </a>
                </li>

                <!-- گروه‌های مشترکین -->
                <li class="slide">
                    <a href="{{ route('customer-groups.index') }}" class="side-menu__item {{ request()->routeIs('customer-groups.*') ? 'active' : '' }}">
                        <i class="ri-team-line side-menu__icon fs-18"></i>
                        <span class="side-menu__label">گروه‌های مشترکین</span>
                    </a>
                </li>

                <!-- دیکشنری پارامترها و فرمول‌ها -->
                <li class="slide">
                    <a href="{{ route('term-settings.index') }}" class="side-menu__item {{ request()->routeIs('term-settings.*') ? 'active' : '' }}">
                        <i class="ri-equalizer-line side-menu__icon fs-18"></i>
                        <span class="side-menu__label">پارامترها و تنظیمات فرمول</span>
                    </a>
                </li>

            </ul>

            <div class="slide-right" id="slide-right">
                <svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24" viewBox="0 0 24 24">
                    <path d="M10.707 17.707 16.414 12l-5.707-5.707-1.414 1.414L13.586 12l-4.293 4.293z"></path>
                </svg>
            </div>
        </nav>
        <!-- End::nav -->

    </div>
    <!-- End::main-sidebar -->

</aside>
