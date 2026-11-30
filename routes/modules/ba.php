<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Ba\DashboardController;

// 1. Dashboard Route
Route::controller(DashboardController::class)->group(function () {
   Route::get('/dashboard', 'index')->name('dashboard');
});
