<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ba\DashboardController;
use App\Http\Controllers\Ba\UserBankController;
use App\Http\Controllers\Ba\BankAccountController;
use App\Http\Controllers\Ba\BankTransactionController;

// 1. Dashboard Route
Route::controller(DashboardController::class)->group(function () {
   Route::get('/dashboard', 'index')->name('dashboard');
});

Route::prefix('user-banks')->name('user-banks.')->controller(UserBankController::class)->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('datatable', 'datatable')->name('datatable');
   Route::post('store', 'store')->name('store');
   Route::put('update/{id}', 'update')->name('update');
   Route::post('update-status', 'updateStatus')->name('update-status');
   Route::delete('delete/{id}', 'destroy')->name('destroy');
   Route::get('export/pdf', 'exportPdf')->name('export.pdf');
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

// 3. Bank Transactions / Ledger Routes
Route::controller(BankTransactionController::class)->prefix('transactions')->name('transactions.')->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::post('/store', 'store')->name('store');
   Route::delete('/delete/{id}', 'destroy')->name('destroy');
   Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});
