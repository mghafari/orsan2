<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\CustomerGroupController;
use App\Http\Controllers\ConsumptionController;
use App\Http\Controllers\TermSettingController;
use App\Http\Controllers\Report\BillController;
use App\Http\Controllers\ProcurementAdvisorController;



use Illuminate\Support\Facades\Route;
Route::get('consumptions/check-duplicate', [App\Http\Controllers\ConsumptionController::class, 'checkDuplicate'])
    ->name('consumptions.check-duplicate');

Route::resource('customers', CustomerController::class);

// مسیرهای اصلی مدیریت دوره‌ها
Route::resource('periods', PeriodController::class);
Route::resource('customer-groups', CustomerGroupController::class)->except(['create', 'edit']);


Route::resource('consumptions', ConsumptionController::class);



Route::resource('term-settings', TermSettingController::class)->except(['create', 'edit']);

// مسیرهای اختصاصی برای فرم قیمت‌گذاری داینامیک
Route::get('periods/{period}/rates', [PeriodController::class, 'rates'])->name('periods.rates');
Route::post('periods/{period}/rates', [PeriodController::class, 'storeRates'])->name('periods.rates.store');

Route::get('/', function () {

});

Route::prefix('ajax')->name('ajax.')->group(function () {


    Route::get('/period-rates', [ConsumptionController::class, 'getDynamicRates'])->name('period.rates');


});

Route::prefix('ajax')->name('ajax.')->group(function () {
    Route::get('/period-rates', [ConsumptionController::class, 'getDynamicRates'])->name('period.rates');
    // روت جدید استخراج اطلاعات صورتحساب با AI
    Route::post('/extract-bill', [ConsumptionController::class, 'extractBill'])->name('extract.bill');
});

Route::prefix('reports')->name('reports.')->group(function () {
    // ۱. نمایش صورتحساب و فرم انتخاب دوره
    Route::get('/bill', [BillController::class, 'bill'])->name('bill');

    // ۲. گزارش روند و مقایسه مصرف دوره‌ها
    Route::get('/consum', [BillController::class, 'consum'])->name('consum');

    // ۳. خروجی PDF صورتحساب
    Route::get('/bill/pdf', [BillController::class, 'exportPdfBill'])->name('bill.pdf');
});
Route::get('customers/{customer}/consumption-periods', [CustomerController::class, 'consumptionPeriods'])
    ->name('customers.consumption-periods');

Route::get('/reports/bill/pdf', [\App\Http\Controllers\Report\BillController::class, 'exportPdf'])->name('reports.bill.pdf');



Route::prefix('procurement-advisor')->name('procurement.')->group(function () {
    Route::get('/', [ProcurementAdvisorController::class, 'index'])->name('index');
    Route::get('/setup', [ProcurementAdvisorController::class, 'fetchPeriodSetup'])->name('setup');
    Route::post('/optimize', [ProcurementAdvisorController::class, 'optimize'])->name('optimize');
});


