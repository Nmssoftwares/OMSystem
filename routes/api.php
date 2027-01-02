<?php

use App\Http\Controllers\API\User\At\AttendanceController;
use App\Http\Controllers\API\User\AuthController;
use App\Http\Controllers\API\User\Ba\BankAccountController;
use App\Http\Controllers\API\User\Dashboard\DashboardController;
use App\Http\Controllers\API\User\Pc\PettyCashController;
use App\Http\Controllers\API\User\Pr\ProfileController;
use App\Http\Controllers\API\User\Am\AssetController;
use App\Http\Controllers\API\User\Vh\VehicleController;
use App\Http\Middleware\MobileUser;
use Illuminate\Support\Facades\Route;

Route::get('app-version', function () {
    return response()->json([
        'latest_version' => config('mobile.latest_version'),
        'apk_url' => config('mobile.apk_url'),
        'force_update' => config('mobile.force_update'),
        'message' => config('mobile.message'),
    ]);
});

Route::prefix('user')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::middleware(['auth:sanctum', MobileUser::class])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::get('dashboard', DashboardController::class);
        Route::get('attendance', AttendanceController::class);
        Route::get('petty-cash', PettyCashController::class);
        Route::get('bank-account', BankAccountController::class);
        Route::get('profile', [ProfileController::class, 'show']);
        Route::put('profile', [ProfileController::class, 'update']);
        Route::put('profile/password', [ProfileController::class, 'password'])->middleware('throttle:10,1');
        Route::post('profile/image', [ProfileController::class, 'image'])->middleware('throttle:10,1');
        Route::get('/assets', AssetController::class);
Route::get('/vehicles', VehicleController::class);
    });
});
