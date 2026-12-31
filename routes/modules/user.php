<?php

use App\Http\Controllers\User;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', User\DashboardController::class)->name('dashboard');
Route::get('attendance', User\AttendanceController::class)->name('attendance');
Route::get('pettycash', User\PettyCashController::class)->name('pettycash');
Route::get('bank-account', User\BankAccountController::class)->name('bank');
Route::get('profile', User\ProfileController::class)->name('profile');
Route::get('bank-account/{account}/proof', [User\BankAccountController::class, 'proof'])
    ->whereNumber('account')->name('bank.proof');
Route::get('assets', User\AssetController::class)->name('assets');
Route::get('vehicles', User\VehicleController::class)->name('vehicles');

Route::controller(User\ProfileController::class)->prefix('profile')->name('profile.')->group(function () {
    Route::post('update', 'updateProfile')->name('update');
    Route::post('reset-password', 'resetPassword')->name('reset.password');
    Route::post('image/upload', 'uploadImage')->name('image.upload');
    Route::post('image/remove', 'removeProfileImage')->name('image.remove');
});
