<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\At\DashboardController;
use App\Http\Controllers\At\AttendanceController;

// 1. Dashboard Route
Route::controller(DashboardController::class)->group(function () {
   Route::get('/dashboard', 'index')->name('dashboard');
});

// 2. Daily Attendance Routes
Route::controller(AttendanceController::class)->prefix('attendance')->name('attendance.')->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::post('/store', 'store')->name('store');
   Route::post('/single-update', 'singleUpdate')->name('single.update');
   Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});
