<?php

use App\Http\Controllers\Ba\BankAccountController;
use App\Http\Controllers\Ba\BankTransactionController;
use App\Http\Controllers\Ba\DashboardController;
use App\Http\Controllers\Ba\UserAccountController;
use Illuminate\Support\Facades\Route;

// 1. Dashboard Route
Route::controller(DashboardController::class)->group(function () {
   Route::get('/dashboard', 'index')->name('dashboard');
});

// 2. User Bank & UPI Routes
Route::prefix('user-banks')->name('user-banks.')->controller(UserAccountController::class)->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('datatable', 'datatable')->name('datatable');
   Route::post('store', 'store')->name('store');
   Route::put('update/{id}', 'update')->name('update');
   Route::post('update-status', 'updateStatus')->name('update-status');
   Route::delete('delete/{id}', 'destroy')->name('destroy');
   Route::get('export/pdf', 'exportPdf')->name('export.pdf');
});

// 3. Bank Accounts Routes
Route::controller(BankAccountController::class)->prefix('accounts')->name('accounts.')->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::post('/store', 'store')->name('store');
   Route::put('/update/{id}', 'update')->name('update');
   Route::delete('/delete/{id}', 'destroy')->name('destroy');
   Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});

// 4. Bank Transactions / Ledger Routes
Route::controller(BankTransactionController::class)->prefix('transactions')->name('transactions.')->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::post('/store', 'store')->name('store');
   Route::delete('/delete/{id}', 'destroy')->name('destroy');
   Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});
