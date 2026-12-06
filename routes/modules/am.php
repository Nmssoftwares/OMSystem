<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Am\DashboardController;
use App\Http\Controllers\Am\AssetController;
use App\Http\Controllers\Am\AssetAssignmentController;
use App\Http\Controllers\Am\AssetLogController;

// 1. Dashboard Route
Route::controller(DashboardController::class)->group(function () {
   Route::get('/dashboard', 'index')->name('dashboard');
});

// 2. Assets & Machines Master Routes
Route::controller(AssetController::class)->prefix('assets')->name('assets.')->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::post('/store', 'store')->name('store');
   Route::put('/update/{id}', 'update')->name('update');
   Route::post('/add-stock/{id}', 'addStock')->name('add-stock');
   Route::post('/update-status', 'updateStatus')->name('update-status');
   Route::delete('/delete/{id}', 'destroy')->name('destroy');
   Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});

// 3. Issue, Return, Damage / Loss & Transfer Routes
Route::controller(AssetAssignmentController::class)->prefix('assignments')->name('assignments.')->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::post('/store', 'store')->name('store');
   Route::post('/return/{id}', 'processReturn')->name('return');
   Route::post('/transfer/{id}', 'transfer')->name('transfer');
   Route::delete('/delete/{id}', 'destroy')->name('destroy');
   Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});

// 4. Asset History Logs Routes
Route::controller(AssetLogController::class)->prefix('logs')->name('logs.')->group(function () {
   Route::get('/', 'index')->name('index');
   Route::get('/datatable', 'datatable')->name('datatable');
   Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});
