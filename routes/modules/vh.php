<?php

use App\Http\Controllers\Vh\DashboardController;
use Illuminate\Support\Facades\Route;

// 1. Dashboard Route
Route::controller(DashboardController::class)->group(function () {
    Route::get('/dashboard', 'index')->name('dashboard');
});