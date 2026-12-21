<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ps\ClientBillController;
use App\Http\Controllers\Ps\DashboardController as PsDashboardController;
use App\Http\Controllers\Ps\ProjectController;
use App\Http\Controllers\Ps\ProjectPaymentController;
use App\Http\Controllers\Ps\ProjectTypeController;

Route::controller(PsDashboardController::class)->group(function () {
    Route::get('/dashboard', 'index')->name('dashboard');
});

Route::prefix('project-types')->name('project-types.')->controller(ProjectTypeController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('datatable', 'datatable')->name('datatable');
    Route::post('store', 'store')->name('store');
    Route::put('update/{id}', 'update')->name('update');
    Route::post('update-status', 'updateStatus')->name('update-status');
    Route::delete('delete/{id}', 'destroy')->name('destroy');
    Route::get('export/pdf', 'exportPdf')->name('export.pdf');
});

Route::prefix('projects')->name('projects.')->controller(ProjectController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('create', 'create')->name('create');
    Route::post('store', 'store')->name('store');
    Route::get('edit/{id}', 'edit')->name('edit');
    Route::put('update/{id}', 'update')->name('update');
    Route::delete('delete/{id}', 'destroy')->name('destroy');
    Route::post('update-status', 'updateStatus')->name('update-status');
    Route::get('datatable', 'datatable')->name('datatable');
    Route::get('export/pdf', 'exportPdf')->name('export.pdf');
});

Route::prefix('project-payments')->name('project-payments.')->controller(ProjectPaymentController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('datatable', 'datatable')->name('datatable');
    Route::post('store', 'store')->name('store');
    Route::put('update/{id}', 'update')->name('update');
    Route::delete('delete/{id}', 'destroy')->name('destroy');
    Route::get('export/pdf', 'exportPdf')->name('export.pdf');
});

Route::name('client-bills.')->controller(ClientBillController::class)->group(function () {
    Route::get('client-bills', 'index')->name('index');
    Route::get('projects/{project}/bills', 'index')->whereNumber('project')->name('project');
    Route::get('client-bills/{bill}/view', 'show')->whereNumber('bill')->name('view');
    Route::delete('client-bills/{bill}', 'destroy')->whereNumber('bill')->name('destroy');
    Route::get('client-bills/{bill}/pdf', 'pdf')->whereNumber('bill')->name('pdf');
});
