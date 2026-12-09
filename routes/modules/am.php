<?php

use App\Http\Controllers\Am\AssetAssignmentController;
use App\Http\Controllers\Am\AssetController;
use App\Http\Controllers\Am\AssetHistoryController;
use App\Http\Controllers\Am\AssetLifecycleController;
use App\Http\Controllers\Am\AssetLogController;
use App\Http\Controllers\Am\DashboardController;
use App\Http\Controllers\Am\VendorController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

// 1. Dashboard Route
Route::get('/', static fn(): RedirectResponse => to_route('am.dashboard'))->name('index');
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

// 3. Asset Lifecycle Routes (Purchase, Purchase Return, Repair, Scrap)
Route::controller(AssetLifecycleController::class)->prefix('assets/{id}/lifecycle')->name('assets.lifecycle.')->group(function () {
    Route::get('/', 'show')->name('show');
    Route::get('/data', 'data')->name('data');
    Route::post('/purchases', 'purchase')->name('purchases.store');
    Route::put('/purchases/{transaction}', 'updatePurchase')->name('purchases.update');
    Route::delete('/purchases/{transaction}', 'destroyPurchase')->name('purchases.destroy');
    Route::post('/purchases/{transaction}/return', 'returnPurchase')->name('purchases.return');
    Route::post('/repairs', 'sendForRepair')->name('repairs.store');
    Route::post('/repairs/{repair}/receive', 'receiveFromRepair')->name('repairs.receive');
    Route::post('/scrap', 'scrap')->name('scrap.store');
});

// 3b. Selected Asset History Routes
Route::controller(AssetHistoryController::class)->prefix('assets/{id}/history')->name('assets.history.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/datatable', 'datatable')->name('datatable');
    Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});

// 4. Issue, Return, Damage / Loss, Transfer & Void Routes
Route::controller(AssetAssignmentController::class)->prefix('assignments')->name('assignments.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/datatable', 'datatable')->name('datatable');
    Route::post('/store', 'store')->name('store');
    Route::post('/return/{id}', 'processReturn')->name('return');
    Route::post('/transfer/{id}', 'transfer')->name('transfer');
    Route::delete('/delete/{id}', 'destroy')->name('destroy');
    Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});

// 5. Asset Audit Logs Routes
Route::controller(AssetLogController::class)->prefix('logs')->name('logs.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/datatable', 'datatable')->name('datatable');
    Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});

// 6. Vendors & Vendor Ledger Routes
Route::controller(VendorController::class)->prefix('vendors')->name('vendors.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/datatable', 'datatable')->name('datatable');
    Route::get('/{id}/ledger', 'ledger')->name('ledger');
    Route::post('/{id}/payments', 'storePayment')->name('payments.store');
    Route::delete('/{id}/payments/{paymentId}', 'destroyPayment')->name('payments.destroy');
    Route::post('/store', 'store')->name('store');
    Route::put('/update/{id}', 'update')->name('update');
    Route::post('/update-status', 'updateStatus')->name('update-status');
    Route::delete('/delete/{id}', 'destroy')->name('destroy');
    Route::get('/export-pdf', 'exportPdf')->name('export.pdf');
});
