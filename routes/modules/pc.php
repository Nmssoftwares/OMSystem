<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Pc\DashboardController;
use App\Http\Controllers\Pc\PettyCashController;
use App\Http\Controllers\Pc\PettyCashTransactionTypeController;

// 1. Dashboard Route
Route::controller(DashboardController::class)->group(function () {
   Route::get('/dashboard', 'index')->name('dashboard');
});

// 2. Petty Cash Transactions Routes
Route::prefix('transactions')->name('transactions.')->controller(PettyCashController::class)->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::get('/history', 'history')->name('history');
   Route::get('/history/datatable', 'historyDatatable')->name('history.datatable');
   Route::get('/history/export/pdf', 'exportHistoryPdf')->name('history.export.pdf');
   Route::get('/create', 'create')->name('create');
   Route::post('/store', 'store')->name('store');
   Route::get('/edit/{id}', 'edit')->name('edit');
   Route::put('/update/{id}', 'update')->name('update');
   Route::delete('/delete/{id}', 'destroy')->name('destroy');
   Route::get('/export/pdf', 'exportPdf')->name('export.pdf');
});

// 3. Petty Cash Transaction Types Routes
Route::prefix('transaction-types')->name('transaction_types.')->controller(PettyCashTransactionTypeController::class)->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::post('/store', 'store')->name('store');
   Route::put('/update/{id}', 'update')->name('update');
   Route::post('/toggle-deduction', 'toggleDeduction')->name('toggle_deduction');
   Route::post('/update-status', 'updateStatus')->name('update_status');
   Route::delete('/delete/{id}', 'destroy')->name('destroy');
   Route::get('/export/pdf', 'exportPdf')->name('export.pdf');
});
