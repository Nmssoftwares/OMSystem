<?php

use App\Http\Controllers\Ba\BankTransactionController;
use App\Http\Controllers\Ba\CompanyAccountController;
use App\Http\Controllers\Ba\DashboardController;
use App\Http\Controllers\Ba\MasterBankController;
use App\Http\Controllers\Ba\UserAccountController;
use Illuminate\Support\Facades\Route;

// 1. Dashboard Route
Route::controller(DashboardController::class)->group(function () {
   Route::get('/dashboard', 'index')->name('dashboard');
});

// 2. Bank List (Master & Custom Banks) Routes
Route::controller(MasterBankController::class)->prefix('banks')->name('banks.')->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::post('/store', 'store')->name('store');
   Route::put('/update/{id}', 'update')->name('update');
   Route::post('/update-status', 'updateStatus')->name('update-status');
   Route::delete('/delete/{id}', 'destroy')->name('destroy');
   Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});

// 3. User Accounts (Bank & UPI) Routes
Route::prefix('user-accounts')->name('user-accounts.')->controller(UserAccountController::class)->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('datatable', 'datatable')->name('datatable');
   Route::post('store', 'store')->name('store');
   Route::put('update/{id}', 'update')->name('update');
   Route::post('update-status', 'updateStatus')->name('update-status');
   Route::delete('delete/{id}', 'destroy')->name('destroy');
   Route::get('export/pdf', 'exportPdf')->name('export.pdf');
});

// 4. Company Accounts Routes
Route::controller(CompanyAccountController::class)->prefix('company-accounts')->name('company-accounts.')->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::post('/store', 'store')->name('store');
   Route::put('/update/{id}', 'update')->name('update');
   Route::post('/update-status', 'updateStatus')->name('update-status');
   Route::post('/{id}/payment-modes', 'updatePaymentModes')->name('payment-modes.update');
   Route::post('/{id}/transactions', 'storeTransaction')->name('transactions.store');
   Route::delete('/delete/{id}', 'destroy')->name('destroy');
   Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});

// 5. Bank Transactions / Ledger Routes
Route::controller(BankTransactionController::class)->prefix('transactions')->name('transactions.')->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::post('/store', 'store')->name('store');
   Route::delete('/delete/{id}', 'destroy')->name('destroy');
   Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});
