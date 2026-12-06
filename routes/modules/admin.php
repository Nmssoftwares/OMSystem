<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/home', [DashboardController::class, 'index'])->name('home');
Route::get('/settings', [WorkspaceController::class, 'settings'])->name('settings');
Route::get('/profile', [WorkspaceController::class, 'profile'])->name('profile');
Route::put('/profile', [WorkspaceController::class, 'updateProfile'])->name('profile.update');
Route::put('/profile/password', [WorkspaceController::class, 'updatePassword'])->name('profile.password');
