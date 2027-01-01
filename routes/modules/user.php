<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\AttendanceController;
use App\Http\Controllers\User\PettyCashController;
use App\Http\Controllers\User\BankAccountController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\AssetController;
use App\Http\Controllers\User\VehicleController;

// 1. Dashboard Route
Route::controller(DashboardController::class)->group(function () {
    Route::get('/dashboard', '__invoke')->name('dashboard');
});

// 2. Attendance Route
Route::controller(AttendanceController::class)->group(function () {
    Route::get('/attendance', '__invoke')->name('attendance');
});

// 3. Petty Cash Route
Route::controller(PettyCashController::class)->group(function () {
    Route::get('/pettycash', '__invoke')->name('pettycash');
});

// 4. Bank Account Routes
Route::controller(BankAccountController::class)->prefix('bank-account')->name('bank')->group(function () {
    Route::get('/', '__invoke');
    Route::get('/{account}/proof', 'proof')->whereNumber('account')->name('.proof');
});

// 5. Profile Routes
Route::controller(ProfileController::class)->prefix('profile')->name('profile')->group(function () {
    Route::get('/', '__invoke');
    Route::post('/update', 'updateProfile')->name('.update');
    Route::post('/reset-password', 'resetPassword')->name('.reset.password');
    Route::post('/image/upload', 'uploadImage')->name('.image.upload');
    Route::post('/image/remove', 'removeProfileImage')->name('.image.remove');
});

// 6. Assets Route
Route::controller(AssetController::class)->group(function () {
    Route::get('/assets', '__invoke')->name('assets');
});

// 7. Vehicles Route
Route::controller(VehicleController::class)->group(function () {
    Route::get('/vehicles', '__invoke')->name('vehicles');
});
