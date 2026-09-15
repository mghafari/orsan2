<?php
use App\Http\Controllers\TariffController;
use App\Http\Controllers\CustomerController;

use Illuminate\Support\Facades\Route;
Route::resource('tariffs', TariffController::class);
Route::resource('customers', CustomerController::class);

Route::get('/', function () {

});


