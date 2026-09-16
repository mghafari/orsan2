<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\CustomerGroupController;

use Illuminate\Support\Facades\Route;

Route::resource('customers', CustomerController::class);

// مسیرهای اصلی مدیریت دوره‌ها
Route::resource('periods', PeriodController::class);
Route::resource('customer-groups', CustomerGroupController::class)->except(['create', 'edit']);

// مسیرهای اختصاصی برای فرم قیمت‌گذاری داینامیک
Route::get('periods/{period}/rates', [PeriodController::class, 'rates'])->name('periods.rates');
Route::post('periods/{period}/rates', [PeriodController::class, 'storeRates'])->name('periods.rates.store');

Route::get('/', function () {

});


