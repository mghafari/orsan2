<header class="app-header sticky" id="header">
    <div class="main-header-container container-fluid">
        <div class="header-content-left">
            <div class="header-element mx-lg-0 mx-2">
                <a aria-label="Hide Sidebar" class="sidemenu-toggle header-link animated-arrow hor-toggle horizontal-navtoggle" data-bs-toggle="sidebar" href="javascript:void(0);"><span></span></a>
            </div>
            <div class="header-element header-search d-md-block d-none my-auto">
                <input type="text" class="header-search-bar form-control" placeholder="جستجوی شناسه قبض یا فاکتور..." autocomplete="off">
            </div>
        </div>

        <ul class="header-content-right">
            <!-- دارک مود -->
            <li class="header-element header-theme-mode">
                <a href="javascript:void(0);" class="header-link layout-setting">
                    <span class="light-layout"><i class="ri-moon-clear-line fs-20"></i></span>
                    <span class="dark-layout"><i class="ri-sun-line fs-20"></i></span>
                </a>
            </li>

            <!-- پروفایل کاربری -->
            <li class="header-element dropdown">
                <a href="javascript:void(0);" class="header-link dropdown-toggle" id="mainHeaderProfile" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="d-flex align-items-center">
                        <div>
                            <div class="avatar avatar-sm bg-orange rounded-circle text-white fw-bold">
                                {{ auth()->check() ? mb_substr(auth()->user()->name ?? 'U', 0, 1) : 'U' }}
                            </div>
                        </div>
                    </div>
                </a>
                <ul class="main-header-dropdown dropdown-menu pt-0 overflow-hidden header-profile-dropdown dropdown-menu-end">
                    <li>
                        <div class="dropdown-item text-center border-bottom pb-3">
                            <span class="fw-bold d-block">{{ auth()->user()->name ?? auth()->user()->mobile ?? 'کاربر' }}</span>
                            <span class="d-block fs-12 text-muted">

                            </span>
                        </div>
                    </li>
                    <li><a class="dropdown-item d-flex align-items-center" href="#"><i class="ri-user-settings-line me-2 fs-16 text-muted"></i>تنظیمات حساب</a></li>
                    <li class="border-top bg-light">
                        <!-- خروج استاندارد لاراول -->
                        <form method="POST" action="/logout" class="m-0">
                            @csrf
                            <button type="submit" class="dropdown-item d-flex align-items-center text-danger w-100 border-0 bg-transparent">
                                <i class="ri-logout-circle-r-line me-2 fs-16"></i>خروج از سیستم
                            </button>
                        </form>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</header>
