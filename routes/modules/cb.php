<?php

use App\Http\Controllers\Cb\BillController;
use App\Http\Controllers\Cb\BillScanController;
use App\Http\Controllers\Cb\DashboardController;
use App\Http\Controllers\Cb\LetterpadController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

Route::prefix('letterpads')->name('letterpads.')->controller(LetterpadController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('datatable', 'datatable')->name('datatable');
    Route::post('store', 'store')->name('store');
    Route::get('show/{id}', 'show')->whereNumber('id')->name('show');
    Route::get('logo/{id}', 'logo')->whereNumber('id')->name('logo');
    Route::put('update/{id}', 'update')->whereNumber('id')->name('update');
    Route::post('toggle-status/{id}', 'toggleStatus')->whereNumber('id')->name('toggle-status');
    Route::delete('delete/{id}', 'destroy')->whereNumber('id')->name('destroy');
});

Route::get('projects/{project}/quotation-category-rates', [BillController::class, 'categoryRates'])
    ->whereNumber('project')->name('projects.quotation-category-rates');

Route::get('quotations/{quotation}/rates', [BillController::class, 'rates'])
    ->whereNumber('quotation')->name('quotations.rates');

Route::prefix('bills')->name('bills.')->controller(BillController::class)->group(function () {
    Route::get('options', 'options')->name('options');
    Route::post('/', 'store')->name('store');
    Route::get('{id}/edit', 'edit')->whereNumber('id')->name('edit');
    Route::post('{id}/scan', [BillScanController::class, 'scan'])->whereNumber('id')->middleware('throttle:10,1')->name('scan');
    Route::delete('{id}', 'destroy')->whereNumber('id')->name('destroy');
    Route::put('{id}', 'update')->whereNumber('id')->name('update');
});
