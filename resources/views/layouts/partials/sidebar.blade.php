<style>
    /* =========================================================
       استایل مدرن، خوانا و یکدست سایدبار (تم تیره زمردی)
       ========================================================= */

    #sidebar.app-sidebar,
    #sidebar.app-sidebar::before,
    #sidebar.app-sidebar::after {
        background: #0f1d18 !important;
        background-image: none !important;
        border-left: 1px solid rgba(255, 255, 255, 0.07) !important;
        box-shadow: -4px 0 20px rgba(0, 0, 0, 0.15) !important;
    }

    #sidebar .main-sidebar-header {
        container-type: inline-size;
        container-name: sidebar-brand;
        background: #0b1612 !important;
        border-bottom: 1px solid rgba(255, 255, 255, 0.07) !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    #sidebar .sidebar-brand-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .55rem;
        direction: rtl;
        color: #f5faf6;
        text-decoration: none;
    }
    #sidebar .sidebar-brand-mark { width: 25px; height: 43px; color: #6ee7ab; }
    #sidebar .sidebar-brand-name { font-size: 31px; font-weight: 800; line-height: 1.4; }
    @container sidebar-brand (max-width: 7rem) {
        #sidebar .sidebar-brand-name { display: none; }
    }

    #sidebar .slide__category {
        padding: 18px 18px 6px 18px !important;
        margin: 0 !important;
    }

    #sidebar .slide__category .category-name {
        color: #6b877c !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        letter-spacing: 0 !important;
    }

    #sidebar .side-menu__item {
        display: flex !important;
        align-items: center !important;
        color: #cbd5e1 !important;
        margin: 3px 10px !important;
        padding: 9px 12px !important;
        border-radius: 8px !important;
        font-size: 13.5px !important;
        font-weight: 500 !important;
        white-space: nowrap !important;
        border: 1px solid transparent !important;
        transition: all 0.18s ease !important;
    }

    #sidebar .side-menu__item .side-menu__icon {
        color: #6ee7b7 !important;
        opacity: 0.8;
        margin-left: 10px !important;
        font-size: 18px !important;
        transition: all 0.18s ease !important;
    }

    #sidebar .side-menu__item .side-menu__angle {
        margin-right: auto !important;
        margin-left: 0 !important;
        color: #64748b !important;
        font-size: 16px !important;
        transition: transform 0.2s ease !important;
    }

    #sidebar .slide.has-sub.open > .side-menu__item .side-menu__angle {
        transform: rotate(-90deg) !important;
        color: #34d399 !important;
    }

    #sidebar .side-menu__item:hover {
        background: rgba(255, 255, 255, 0.05) !important;
        color: #ffffff !important;
    }

    #sidebar .side-menu__item:hover .side-menu__icon {
        opacity: 1;
        color: #34d399 !important;
    }

    #sidebar .side-menu__item.active,
    #sidebar .slide.has-sub.open > .side-menu__item {
        background: linear-gradient(90deg, rgba(16, 185, 129, 0.12) 0%, rgba(16, 185, 129, 0.24) 100%) !important;
        color: #ffffff !important;
        font-weight: 600 !important;
        border: 1px solid rgba(52, 211, 153, 0.25) !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15) !important;
    }

    #sidebar .side-menu__item.active .side-menu__icon,
    #sidebar .slide.has-sub.open > .side-menu__item .side-menu__icon {
        opacity: 1;
        color: #34d399 !important;
    }

    #sidebar .slide-menu.child1 {
        background: transparent !important;
        margin: 4px 22px 6px 10px !important;
        padding: 2px 10px 2px 0 !important;
        border-right: 1.5px solid rgba(52, 211, 153, 0.28) !important;
        border-radius: 0 !important;
    }

    #sidebar .slide-menu.child1 .side-menu__item {
        margin: 2px 0 !important;
        padding: 7px 10px !important;
        font-size: 13px !important;
        color: #94a3b8 !important;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        border-radius: 6px !important;
    }

    #sidebar .slide-menu.child1 .side-menu__item::before {
        display: none !important;
    }

    #sidebar .slide-menu.child1 .side-menu__item:hover {
        color: #f8fafc !important;
        background: rgba(255, 255, 255, 0.05) !important;
    }

    #sidebar .slide-menu.child1 .side-menu__item.active {
        color: #34d399 !important;
        background: rgba(16, 185, 129, 0.12) !important;
        font-weight: 600 !important;
    }

    #sidebar .main-sidebar::-webkit-scrollbar {
        width: 4px;
    }
    #sidebar .main-sidebar::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.12);
        border-radius: 4px;
    }
</style>

<aside class="app-sidebar sticky" id="sidebar">

    <!-- Start::main-sidebar-header -->
    <div class="main-sidebar-header">
        <a href="{{ url('/') }}" class="sidebar-brand-link" aria-label="اُرسان، صفحهٔ اصلی">
            <svg class="sidebar-brand-mark" viewBox="0 0 32 58" aria-hidden="true" focusable="false">
                <path fill="currentColor" d="M14 1C8 14 2 29 3 40c.4 6 3 11 8 15-4-6-6-12-5-19 1-9 5-17 9-23 7 11 12 24 10 34 5-13 0-29-11-46Z"/>
                <path d="M18 3c10 18 18 40 5 53" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
            <span class="sidebar-brand-name">اُرسان</span>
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
                @canany(['consumptions.view', 'consumptions.create', 'customers.view'])
                    <li class="slide__category"><span class="category-name">پایش مصرف و انرژی</span></li>

                    <!-- منوی آبشاری مصارف و خریدها -->
                    @canany(['consumptions.view', 'consumptions.create'])
                        <li class="slide has-sub {{ request()->routeIs('consumptions.*') ? 'open active' : '' }}">
                            <a href="javascript:void(0);" class="side-menu__item {{ request()->routeIs('consumptions.*') ? 'active' : '' }}">
                                <i class="ri-flashlight-line side-menu__icon fs-18"></i>
                                <span class="side-menu__label">مصارف و خرید برق</span>
                                <i class="ri-arrow-left-s-line side-menu__angle"></i>
                            </a>
                            <ul class="slide-menu child1 {{ request()->routeIs('consumptions.*') ? 'active' : '' }}">
                                @can('consumptions.view')
                                    <li class="slide">
                                        <a href="{{ route('consumptions.index') }}" class="side-menu__item {{ request()->routeIs('consumptions.index') ? 'active' : '' }}">
                                            لیست مصارف مشترکین
                                        </a>
                                    </li>
                                @endcan
                                @can('consumptions.create')
                                    <li class="slide">
                                        <a href="{{ route('consumptions.create') }}" class="side-menu__item {{ request()->routeIs('consumptions.create') ? 'active' : '' }}">
                                            ثبت مصرف جدید
                                        </a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endcanany

                <!-- مشترکین صنعتی -->
                    @can('customers.view')
                        <li class="slide">
                            <a href="{{ route('customers.index') }}" class="side-menu__item {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                                <i class="ri-building-line side-menu__icon fs-18"></i>
                                <span class="side-menu__label">مشترکین صنعتی</span>
                            </a>
                        </li>
                    @endcan
                @endcanany

            <!-- دسته بندی: تحلیل، گزارشات و مشاوره -->
                @canany(['procurement.access', 'reports.bill', 'reports.periodic'])
                    <li class="slide__category"><span class="category-name">گزارش‌ها و مشاوره خرید</span></li>

                    <!-- مشاور بهینه‌سازی خرید برق -->
                    @can('procurement.access')
                        @php($procurementOpen = request()->routeIs('procurement.*'))
                        <li class="slide has-sub {{ $procurementOpen ? 'open active' : '' }}">
                            <a href="javascript:void(0);" class="side-menu__item {{ $procurementOpen ? 'active' : '' }}">
                                <i class="ri-scales-3-line side-menu__icon fs-18"></i>
                                <span class="side-menu__label">مشاور خرید برق</span>
                                <i class="ri-arrow-left-s-line side-menu__angle"></i>
                            </a>
                            <ul class="slide-menu child1 {{ $procurementOpen ? 'active' : '' }}">
                                <li class="slide">
                                    <a href="{{ route('procurement.index') }}" class="side-menu__item {{ request()->routeIs('procurement.index', 'procurement.result', 'procurement.optimize') ? 'active' : '' }}">
                                        مشاوره بر اساس نوع خرید
                                    </a>
                                </li>
                                <li class="slide">
                                    <a href="{{ route('procurement.compare') }}" class="side-menu__item {{ request()->routeIs('procurement.compare*') ? 'active' : '' }}">
                                        مقایسهٔ سناریوهای خرید
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endcan

                <!-- منوی آبشاری گزارش‌ها و صورتحساب -->
                    @canany(['reports.bill', 'reports.periodic'])
                        <li class="slide has-sub {{ request()->routeIs('reports.*') ? 'open active' : '' }}">
                            <a href="javascript:void(0);" class="side-menu__item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                                <i class="ri-file-chart-line side-menu__icon fs-18"></i>
                                <span class="side-menu__label">گزارش‌ها و صورتحساب</span>
                                <i class="ri-arrow-left-s-line side-menu__angle"></i>
                            </a>
                            <ul class="slide-menu child1 {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                                @can('reports.bill')
                                    <li class="slide">
                                        <a href="{{ route('reports.bill') }}" class="side-menu__item {{ request()->routeIs('reports.bill*') ? 'active' : '' }}">
                                            صدور و مشاهده صورتحساب
                                        </a>
                                    </li>
                                @endcan
                                @can('reports.periodic')
                                    <li class="slide">
                                        <a href="{{ route('reports.periodic.index') }}" class="side-menu__item {{ request()->routeIs('reports.periodic.*') ? 'active' : '' }}">
                                            گزارش دوره‌ای مصارف
                                        </a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endcanany
                @endcanany

            <!-- دسته بندی: مدیریت مالی، پرداخت‌ها و تعدیل -->
                @canany(['reports.bill', 'finance.adjustments'])
                    <li class="slide__category"><span class="category-name">مدیریت مالی و پرداخت‌ها</span></li>

                    <li class="slide">
                        <a href="{{ route('finance.adjustments.index') }}" class="side-menu__item {{ request()->routeIs('finance.adjustments.*') ? 'active' : '' }}">
                            <i class="ri-wallet-3-line side-menu__icon fs-18"></i>
                            <span class="side-menu__label">پرداخت‌ها و تعدیل بهای برق</span>
                        </a>
                    </li>
                @endcanany

            <!-- دسته بندی: تنظیمات و نرخ‌های پایه -->
                @canany(['periods.manage', 'term_settings.manage'])
                    <li class="slide__category"><span class="category-name">تعرفه‌گذاری و پایه‌ها</span></li>

                    @can('periods.manage')
                        <li class="slide">
                            <a href="{{ route('periods.index') }}" class="side-menu__item {{ request()->routeIs('periods.*') ? 'active' : '' }}">
                                <i class="ri-calendar-2-line side-menu__icon fs-18"></i>
                                <span class="side-menu__label">دوره‌های صورتحساب</span>
                            </a>
                        </li>

                        <li class="slide">
                            <a href="{{ route('customer-groups.index') }}" class="side-menu__item {{ request()->routeIs('customer-groups.*') ? 'active' : '' }}">
                                <i class="ri-team-line side-menu__icon fs-18"></i>
                                <span class="side-menu__label">گروه‌های مشترکین</span>
                            </a>
                        </li>
                    @endcan

                    @can('term_settings.manage')
                        <li class="slide">
                            <a href="{{ route('term-settings.index') }}" class="side-menu__item {{ request()->routeIs('term-settings.*') ? 'active' : '' }}">
                                <i class="ri-equalizer-line side-menu__icon fs-18"></i>
                                <span class="side-menu__label">پارامترها و تنظیمات فرمول</span>
                            </a>
                        </li>
                    @endcan
                @endcanany

            <!-- دسته بندی: مدیریت سیستم و دسترسی‌ها -->
                @canany(['users.manage', 'roles.manage', 'packages.manage'])
                    <li class="slide__category"><span class="category-name">مدیریت سیستم و دسترسی‌ها</span></li>

                    @role('super_admin')
                    <li class="slide">
                        <a href="{{ route('admin.login-attempts.index') }}" class="side-menu__item {{ request()->routeIs('admin.login-attempts.index') ? 'active' : '' }}">
                            <i class="ri-login-box-line side-menu__icon fs-18"></i>
                            <span class="side-menu__label">گزارش ورود کاربران</span>
                        </a>
                    </li>
                    @endrole

                    @can('users.manage')
                        <li class="slide">
                            <a href="{{ route('admin.users.index') }}" class="side-menu__item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                                <i class="ri-user-settings-line side-menu__icon fs-18"></i>
                                <span class="side-menu__label">مدیریت کاربران و مشترکین</span>
                            </a>
                        </li>
                    @endcan

                    @can('roles.manage')
                        <li class="slide">
                            <a href="{{ route('admin.roles.index') }}" class="side-menu__item {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">
                                <i class="ri-shield-keyhole-line side-menu__icon fs-18"></i>
                                <span class="side-menu__label">سطوح دسترسی نقش‌ها</span>
                            </a>
                        </li>
                    @endcan

                    @can('packages.manage')
                        <li class="slide">
                            <a href="{{ route('admin.packages.index') }}" class="side-menu__item {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}">
                                <i class="ri-vip-crown-2-line side-menu__icon fs-18"></i>
                                <span class="side-menu__label">پکیج‌های نرم‌افزاری</span>
                            </a>
                        </li>
                    @endcan
                @endcanany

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
