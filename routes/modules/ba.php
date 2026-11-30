<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ba\DashboardController;
use App\Http\Controllers\Ba\BankAccountController;

// 1. Dashboard Route
Route::controller(DashboardController::class)->group(function () {
   Route::get('/dashboard', 'index')->name('dashboard');
});

// 2. Bank Accounts Routes
Route::controller(BankAccountController::class)->prefix('accounts')->name('accounts.')->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::post('/store', 'store')->name('store');
   Route::put('/update/{id}', 'update')->name('update');
   Route::delete('/delete/{id}', 'destroy')->name('destroy');
   Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});
