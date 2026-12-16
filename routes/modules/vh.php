<?php

use App\Http\Controllers\Vh\DashboardController;
use App\Http\Controllers\Vh\VehicleController;
use App\Http\Controllers\Vh\LogController;
use App\Http\Controllers\Vh\ExpenseController;
use App\Http\Controllers\Vh\AssignmentController;
use Illuminate\Support\Facades\Route;

// 1. Dashboard Route
Route::controller(DashboardController::class)->group(function () {
    Route::get('/dashboard', 'index')->name('dashboard');
});

// 2. Vehicles Master Routes
Route::prefix('vehicles')->name('vehicles.')->controller(VehicleController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/datatable', 'datatable')->name('datatable');
    Route::get('/export/pdf', 'exportPdf')->name('export.pdf');
    Route::post('/', 'store')->name('store');
    Route::put('/{id}', 'update')->name('update');
    Route::patch('/{id}/toggle-status', 'toggleStatus')->name('toggle-status');
    Route::delete('/{id}', 'destroy')->name('destroy');
});

// 3. Running & Fuel Logs Routes
Route::prefix('logs')->name('logs.')->controller(LogController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/datatable', 'datatable')->name('datatable');
    Route::get('/export/pdf', 'exportPdf')->name('export.pdf');
    Route::post('/', 'store')->name('store');
    Route::put('/{id}', 'update')->name('update');
    Route::delete('/{id}', 'destroy')->name('destroy');
});

// 4. Expenses & Service Routes
Route::prefix('expenses')->name('expenses.')->controller(ExpenseController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/datatable', 'datatable')->name('datatable');
    Route::get('/export/pdf', 'exportPdf')->name('export.pdf');
    Route::post('/', 'store')->name('store');
    Route::put('/{id}', 'update')->name('update');
    Route::delete('/{id}', 'destroy')->name('destroy');
});

// 5. Site Assignments Routes
Route::prefix('assignments')->name('assignments.')->controller(AssignmentController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/datatable', 'datatable')->name('datatable');
    Route::get('/export/pdf', 'exportPdf')->name('export.pdf');
    Route::post('/', 'store')->name('store');
    Route::put('/{id}', 'update')->name('update');
    Route::delete('/{id}', 'destroy')->name('destroy');
});
