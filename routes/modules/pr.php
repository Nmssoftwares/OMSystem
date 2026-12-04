<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Pr\DashboardController;
use App\Http\Controllers\Pr\PayrollController;
use App\Http\Controllers\Pr\WageRateController;

// 1. Dashboard Route
Route::controller(DashboardController::class)->group(function () {
    Route::get('/dashboard', 'index')->name('dashboard');
});

// 2. Monthly Payroll & Settlement Routes
Route::controller(PayrollController::class)->prefix('payroll')->name('payroll.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/datatable', 'datatable')->name('datatable');
    Route::post('/generate', 'generate')->name('generate');
    Route::post('/recalculate/{id}', 'recalculate')->name('recalculate');
    Route::post('/mark-paid/{id}', 'markPaid')->name('mark-paid');
    Route::delete('/delete/{id}', 'destroy')->name('destroy');
    Route::get('/slip-pdf/{id}', 'exportSlipPdf')->name('slip.pdf');
    Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
    Route::get('/export/excel', 'exportExcel')->name('export.excel');
});

// 3. Staff Wage Rates Routes
Route::controller(WageRateController::class)->prefix('rates')->name('rates.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/datatable', 'datatable')->name('datatable');
    Route::put('/update/{id}', 'update')->name('update');
    Route::post('/bulk-update', 'bulkUpdate')->name('bulk-update');
    Route::get('/logs', 'getLogs')->name('logs.get');
});