<?php

use App\Http\Controllers\Cs\CategoryController;
use App\Http\Controllers\Cs\DashboardController;
use App\Http\Controllers\Cs\UnitController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

Route::get('categories/download-template', [CategoryController::class, 'downloadTemplate'])->name('categories.download-template');
Route::post('categories/import', [CategoryController::class, 'import'])->name('categories.import');

Route::get('units/download-template', [UnitController::class, 'downloadTemplate'])->name('units.download-template');
Route::post('units/import', [UnitController::class, 'import'])->name('units.import');

foreach (['categories' => CategoryController::class, 'units' => UnitController::class] as $key => $controller) {
    Route::prefix($key)->name($key.'.')->controller($controller)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('datatable', 'datatable')->name('datatable');
        Route::post('store', 'store')->name('store');
        Route::get('edit/{id}', 'edit')->whereNumber('id')->name('edit');
        Route::put('update/{id}', 'update')->whereNumber('id')->name('update');
        Route::post('toggle-status/{id}', 'toggleStatus')->whereNumber('id')->name('toggle-status');
        Route::delete('delete/{id}', 'destroy')->whereNumber('id')->name('destroy');
    });
}
