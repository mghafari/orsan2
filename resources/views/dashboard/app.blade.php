<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'داشبورد مدیریت') | نرم‌افزار اُرسان</title>

    <!-- فونت وزیرمتن -->
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css" rel="stylesheet" type="text/css" />
    <!-- Bootstrap 5.3 RTL -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --sidebar-width: 260px;
            --sidebar-bg: #0f172a;
            --sidebar-hover: #1e293b;
            --primary-accent: #0284c7;
            --body-bg: #f1f5f9;
        }

        body {
            font-family: 'Vazirmatn', sans-serif;
            background-color: var(--body-bg);
            color: #1e293b;
            overflow-x: hidden;
        }

        /* استایل سایدبار */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            right: 0;
            background-color: var(--sidebar-bg);
            color: #cbd5e1;
            transition: all 0.3s ease;
            z-index: 1040;
            display: flex;
            flex-direction: column;
        }

        .sidebar-brand {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: #fff;
            text-decoration: none;
        }

        .sidebar-brand .brand-icon {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, #0284c7, #38bdf8);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }

        .sidebar-menu {
            padding: 1rem 0.75rem;
            flex-grow: 1;
            overflow-y: auto;
        }

        .menu-label {
            font-size: 0.75rem;
            color: #64748b;
            padding: 0.75rem 0.75rem 0.25rem;
            font-weight: 600;
        }

        .sidebar .nav-link {
            color: #cbd5e1;
            padding: 0.65rem 0.9rem;
            border-radius: 8px;
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9rem;
            transition: all 0.2s;
        }

        .sidebar .nav-link:hover {
            background-color: var(--sidebar-hover);
            color: #fff;
        }

        .sidebar .nav-link.active {
            background-color: var(--primary-accent);
            color: #fff;
            font-weight: 500;
        }

        /* محتوای اصلی */
        .main-wrapper {
            margin-right: var(--sidebar-width);
            transition: all 0.3s ease;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            background-color: #fff;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.75rem 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 1px 2px rgba(0, 0, 0, 0.02);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        @media (max-width: 991.98px) {
            .sidebar {
                right: calc(var(--sidebar-width) * -1);
            }
            .sidebar.show {
                right: 0;
            }
            .main-wrapper {
                margin-right: 0;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

<!-- سایدبار -->
<aside class="sidebar" id="sidebar">
    <a href="{{ url('/dashboard') }}" class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-lightning-charge-fill text-white"></i>
        </div>
        <div>
            <div class="fw-bold fs-5 lh-1">اُرسان</div>
            <small class="text-info" style="font-size: 0.72rem;">سامانه پایش و مدیریت انرژی</small>
        </div>
    </a>

    <div class="sidebar-menu">
        <div class="menu-label">عملیات اصلی</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a href="{{ url('/dashboard') }}" class="nav-link {{ request()->is('dashboard*') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>پیشخوان مدیریتی</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" class="nav-link {{ request()->is('clients*') ? 'active' : '' }}">
                    <i class="bi bi-buildings"></i>
                    <span>مشترکین و قراردادها</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" class="nav-link {{ request()->is('consumptions*') ? 'active' : '' }}">
                    <i class="bi bi-activity"></i>
                    <span>پایش مصرف دوره‌ای</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" class="nav-link {{ request()->is('billing*') ? 'active' : '' }}">
                    <i class="bi bi-receipt-cutoff"></i>
                    <span>محاسبه قبوض و تعرفه</span>
                </a>
            </li>
        </ul>

        <div class="menu-label mt-2">فروش و تحلیل</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a href="#" class="nav-link {{ request()->is('crm*') ? 'active' : '' }}">
                    <i class="bi bi-people-fill"></i>
                    <span>مدیریت سرنخ‌ها (CRM)</span>
                    <span class="badge bg-info text-dark ms-auto rounded-pill">{{ $newLeadsCount ?? 4 }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" class="nav-link {{ request()->is('reports*') ? 'active' : '' }}">
                    <i class="bi bi-bar-chart-line-fill"></i>
                    <span>گزارش‌های تحلیلی</span>
                </a>
            </li>
        </ul>

        <div class="menu-label mt-2">پیکربندی</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a href="#" class="nav-link">
                    <i class="bi bi-sliders"></i>
                    <span>تنظیمات تعرفه و سیستم</span>
                </a>
            </li>
        </ul>
    </div>

    <div class="p-3 border-top border-secondary border-opacity-25">
        <div class="d-flex align-items-center justify-content-between small text-secondary">
            <span>وضعیت سرویس قرائت:</span>
            <span class="badge bg-success bg-opacity-25 text-success">متصل</span>
        </div>
    </div>
</aside>

<!-- بدنه اصلی -->
<div class="main-wrapper">
    <!-- نوار بالایی -->
    <header class="topbar d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-light d-lg-none" id="sidebarToggle">
                <i class="bi bi-list fs-5"></i>
            </button>
            <h5 class="mb-0 fw-bold text-dark">@yield('page-title', 'پیشخوان')</h5>
        </div>

        <div class="d-flex align-items-center gap-3">
            <!-- انتخاب دوره زمانی -->
            <select class="form-select form-select-sm d-none d-md-block" style="width: 170px;">
                <option selected>دوره جاری (آبان ۱۴۰۵)</option>
                <option>دوره قبل (مهر ۱۴۰۵)</option>
                <option>سه‌ماهه تابستان ۱۴۰۵</option>
            </select>

            <!-- اعلان‌ها -->
            <div class="dropdown">
                <button class="btn btn-light position-relative rounded-circle p-2" data-bs-toggle="dropdown">
                    <i class="bi bi-bell"></i>
                    <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle"></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 p-2" style="width: 280px;">
                    <li class="dropdown-header fw-bold">اعلان‌های سامانه</li>
                    <li><a class="dropdown-item rounded small py-2" href="#">پیک مصرف در خط تولید فولاد زاگرس ثبت شد</a></li>
                    <li><a class="dropdown-item rounded small py-2" href="#">۱۲ صورت‌حساب دوره جدید آماده تایید است</a></li>
                </ul>
            </div>

            <!-- پروفایل کاربر -->
            <div class="dropdown">
                <button class="btn btn-light d-flex align-items-center gap-2 rounded-pill px-3 py-1" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle fs-5 text-primary"></i>
                    <span class="small fw-medium d-none d-sm-inline">{{ auth()->user()->name ?? 'مدیر سیستم' }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                    <li><a class="dropdown-item small" href="#"><i class="bi bi-person me-2"></i>حساب کاربری</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="">
                            @csrf
                            <button type="submit" class="dropdown-item small text-danger">
                                <i class="bi bi-box-arrow-right me-2"></i>خروج
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <!-- محتوای متغیر صفحات -->
    <main class="p-3 p-md-4 flex-grow-1">
        @yield('content')
    </main>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script>
    document.getElementById('sidebarToggle')?.addEventListener('click', function () {
        document.getElementById('sidebar').classList.toggle('show');
    });
</script>
@stack('scripts')
</body>
</html>
