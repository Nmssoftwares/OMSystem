<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/home', [DashboardController::class, 'index'])->name('home');

Route::controller(ProfileController::class)->prefix('profile')->name('profile')->group(function () {
    Route::get('/', 'index');
    Route::post('/update', 'updateProfile')->name('.update');
    Route::post('/reset-password', 'resetPassword')->name('.reset.password');
    Route::post('/image/upload', 'uploadImage')->name('.image.upload');
    Route::post('/image/remove', 'removeProfileImage')->name('.image.remove');
});
