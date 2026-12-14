<?php

use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\LoginAttemptController;
use App\Http\Middleware\RecordLoginAttempt;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\OtpLoginController;
use App\Http\Controllers\ConsumptionController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerGroupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\ProcurementAdvisorController;
use App\Http\Controllers\Report\BillController;
use App\Http\Controllers\Report\PeriodicReportController;
use App\Http\Controllers\TermSettingController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Finance\FinanceAdjustmentController;


// صفحه نمایش خطای عدم اعتبار یا انقضای پکیج (خارج از میدلور active.package)
Route::middleware(['auth'])->get('/subscription-expired', function () {
    $latestPackage = auth()->user()->packages()->with('package')->first();
    return view('admin.packages.expired', compact('latestPackage'));
})->name('subscription.expired');

// =========================================================================
// بخش‌های عملیاتی سامانه (نیازمند ورود به سیستم + داشتن پکیج فعال)
// =========================================================================
Route::middleware(['auth', 'active.package'])->group(function () {

    // داشبورد اصلی
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ---------------------------------------------------------------------
    // ۱. مدیریت مصارف و خرید برق
    // ---------------------------------------------------------------------
    Route::middleware(['permission:consumptions.create'])->group(function () {
        Route::get('consumptions/check-duplicate', [ConsumptionController::class, 'checkDuplicate'])
            ->name('consumptions.check-duplicate');

        Route::resource('consumptions', ConsumptionController::class)
            ->only(['create', 'store', 'edit', 'update']);

        Route::prefix('ajax')->name('ajax.')->group(function () {
            Route::get('/period-rates', [ConsumptionController::class, 'getDynamicRates'])->name('period.rates');
            Route::post('/extract-bill', [ConsumptionController::class, 'extractBill'])->name('extract.bill');
        });
    });

    Route::middleware(['permission:consumptions.delete'])->group(function () {
        Route::delete('consumptions/{consumption}', [ConsumptionController::class, 'destroy'])
            ->name('consumptions.destroy');
    });

    Route::middleware(['permission:consumptions.view'])->group(function () {
        Route::resource('consumptions', ConsumptionController::class)
            ->only(['index', 'show']);
    });

    // ---------------------------------------------------------------------
    // ۲. مدیریت مشترکین صنعتی
    // ---------------------------------------------------------------------
    Route::middleware(['permission:customers.manage'])->group(function () {
        Route::resource('customers', CustomerController::class)
            ->only(['create', 'store', 'edit', 'update', 'destroy']);
    });

    Route::middleware(['permission:customers.view'])->group(function () {
        Route::resource('customers', CustomerController::class)
            ->only(['index', 'show']);

        Route::get('customers/{customer}/consumption-periods', [CustomerController::class, 'consumptionPeriods'])
            ->name('customers.consumption-periods');
    });

    // ---------------------------------------------------------------------
    // ۳. گزارش‌ها، صورتحساب و مشاور بهینه‌سازی خرید
    // ---------------------------------------------------------------------
    Route::prefix('reports')->name('reports.')->group(function () {
        // Route::middleware(['permission:reports.bill'])->group(function () {
        Route::get('/bill', [BillController::class, 'bill'])->name('bill');
        Route::get('/bill/pdf', [BillController::class, 'billPdf'])->name('bill.pdf');
        Route::get('/bill/excel', [BillController::class, 'billExcel'])->name('bill.excel');
        Route::get('/consum', [BillController::class, 'consum'])->name('consum');
        // });

        Route::middleware(['permission:reports.periodic'])->group(function () {
            Route::get('/periodic', [PeriodicReportController::class, 'index'])->name('periodic.index');
            Route::get('/periodic/pdf', [PeriodicReportController::class, 'pdf'])->name('periodic.pdf');
        });
    });

    Route::middleware(['permission:procurement.access'])
        ->prefix('procurement-advisor')
        ->name('procurement.')
        ->group(function () {
            Route::get('/', [ProcurementAdvisorController::class, 'index'])->name('index');
            Route::get('/setup', [ProcurementAdvisorController::class, 'fetchPeriodSetup'])->name('setup');
            Route::post('/optimize', [ProcurementAdvisorController::class, 'optimize'])->name('optimize');
            Route::get('/optimize/{resultId?}', [ProcurementAdvisorController::class, 'index'])->whereUuid('resultId')->name('result');
            Route::get('/compare', [ProcurementAdvisorController::class, 'compareIndex'])->name('compare');
            Route::get('/compare/{resultId}', [ProcurementAdvisorController::class, 'compareIndex'])->whereUuid('resultId')->name('compare.result');
            Route::post('/compare', [ProcurementAdvisorController::class, 'compareRun'])->name('compare.run');
        });

    // ---------------------------------------------------------------------
    // ۴. تعرفه‌گذاری، دوره‌ها و تنظیمات پایه
    // ---------------------------------------------------------------------
    Route::middleware(['permission:periods.manage'])->group(function () {
        Route::resource('periods', PeriodController::class);
        Route::get('periods/{period}/rates', [PeriodController::class, 'rates'])->name('periods.rates');
        Route::post('periods/{period}/rates', [PeriodController::class, 'storeRates'])->name('periods.rates.store');

        Route::resource('customer-groups', CustomerGroupController::class)->except(['create', 'edit']);
    });

    Route::middleware(['permission:term_settings.manage'])->group(function () {
        Route::resource('term-settings', TermSettingController::class)->except(['create', 'edit']);
    });
});

// =========================================================================
// پنل مدیریت کاربران، سطوح دسترسی و پکیج‌ها
// =========================================================================
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('login-attempts', [LoginAttemptController::class, 'index'])
        ->middleware(['role:super_admin', 'permission:login_attempts.view'])->name('login-attempts.index');
    Route::middleware(['permission:users.manage'])->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::post('users/{user}/sync-customers', [UserController::class, 'syncCustomers'])->name('users.sync-customers');
    });

    Route::middleware(['permission:packages.manage'])->group(function () {
        Route::post('users/{user}/assign-package', [UserController::class, 'assignPackage'])->name('users.assign-package');
        Route::resource('packages', PackageController::class)->except(['show', 'create', 'edit']);
    });

    Route::middleware(['permission:roles.manage'])->group(function () {
        Route::get('roles-permissions', [RolePermissionController::class, 'index'])->name('roles.index');
        Route::post('roles-permissions/{role}', [RolePermissionController::class, 'update'])->name('roles.update');
    });
});

// مسیرهای ورود با رمز یکبار مصرف پیامکی (مهمان)
Route::middleware('guest')->group(function () {
    Route::get('/login', [OtpLoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login/send-otp', [OtpLoginController::class, 'sendOtp'])
        ->middleware([RecordLoginAttempt::class, 'throttle:6,1'])
        ->name('login.send-otp');
    Route::post('/login/verify-otp', [OtpLoginController::class, 'verifyOtp'])
        ->middleware([RecordLoginAttempt::class, 'throttle:10,1'])
        ->name('login.verify-otp');
});


Route::prefix('finance/adjustments')->name('finance.adjustments.')->group(function () {
    Route::get('/', [FinanceAdjustmentController::class, 'index'])->name('index');
    Route::post('/customers/{customer}/rules', [FinanceAdjustmentController::class, 'storeRule'])->name('rules.store');
    Route::post('/customers/{customer}/ledger', [FinanceAdjustmentController::class, 'storeLedgerEntry'])->name('ledger.store');
    Route::post('/customers/{customer}/payments', [FinanceAdjustmentController::class, 'storePayment'])->name('payments.store');
    Route::post('/customers/{customer}/calculate', [FinanceAdjustmentController::class, 'calculateAdjustment'])->name('calculate');
    Route::delete('/payments/{payment}', [FinanceAdjustmentController::class, 'destroyPayment'])->name('payments.destroy');
});


Route::prefix('finance/adjustments')->name('finance.adjustments.')->group(function () {
    Route::get('/', [FinanceAdjustmentController::class, 'index'])->name('index');
    Route::get('/print', [FinanceAdjustmentController::class, 'print'])->name('print');

    // قوانین و ضرایب دوره‌ای
    Route::post('/customers/{customer}/rules', [FinanceAdjustmentController::class, 'storeRule'])->name('rules.store');
    Route::put('/rules/{rule}', [FinanceAdjustmentController::class, 'updateRule'])->name('rules.update');
    Route::delete('/rules/{rule}', [FinanceAdjustmentController::class, 'destroyRule'])->name('rules.destroy');

    // دفتر کل صورتحساب‌ها و اصلاحیه‌های بستانکار
    Route::post('/customers/{customer}/ledger', [FinanceAdjustmentController::class, 'storeLedgerEntry'])->name('ledger.store');
    Route::put('/ledger/{entry}', [FinanceAdjustmentController::class, 'updateLedgerEntry'])->name('ledger.update');
    Route::post('/customers/{customer}/credits', [FinanceAdjustmentController::class, 'storeCreditAdjustment'])->name('credits.store');
    Route::delete('/ledger/{entry}', [FinanceAdjustmentController::class, 'destroyLedgerEntry'])->name('ledger.destroy');

    // پرداخت‌ها و محاسبات تعدیل
    Route::post('/customers/{customer}/payments', [FinanceAdjustmentController::class, 'storePayment'])->name('payments.store');
    Route::put('/payments/{payment}', [FinanceAdjustmentController::class, 'updatePayment'])->name('payments.update');
    Route::delete('/payments/{payment}', [FinanceAdjustmentController::class, 'destroyPayment'])->name('payments.destroy');
    Route::post('/customers/{customer}/calculate', [FinanceAdjustmentController::class, 'calculateAdjustment'])->name('calculate');
    Route::post('/customers/{customer}/recalculate-all', [FinanceAdjustmentController::class, 'recalculateAll'])->name('recalculate_all');
});



// مسیر خروج از حساب کاربری
Route::post('/logout', [OtpLoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
