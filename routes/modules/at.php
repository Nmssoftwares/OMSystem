<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\At\DashboardController;
use App\Http\Controllers\At\AttendanceController;
use App\Http\Controllers\At\AttendanceReportController;

// 1. Dashboard Route
Route::controller(DashboardController::class)->group(function () {
   Route::get('/dashboard', 'index')->name('dashboard');
});

// 2. Daily Attendance Routes
Route::controller(AttendanceController::class)->prefix('attendance')->name('attendance.')->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::get('/create', 'create')->name('create');
   Route::post('/store', 'store')->name('store');
   Route::get('/edit/{id}', 'edit')->name('edit');
   Route::put('/update/{id}', 'update')->name('update');
   Route::delete('/delete/{id}', 'destroy')->name('destroy');
   Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
   Route::get('/export/excel', 'exportExcel')->name('export.excel');
});

// 3. Monthly Attendance Report Routes
Route::controller(AttendanceReportController::class)->prefix('report')->name('report.')->group(function () {
   Route::get('/monthly', 'monthlyCalendar')->name('monthly');
   Route::get('/monthly/export-excel', 'exportMonthlyExcel')->name('monthly.excel');
   Route::get('/monthly/export-pdf', 'exportMonthlyPdf')->name('monthly.pdf');
});
