<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\RedirectResponse;

/*
|--------------------------------------------------------------------------
| Public Authentication Routes
|--------------------------------------------------------------------------
*/

Route::get('/', static function (): RedirectResponse {
   return redirect()->route('login');
});

Route::controller(LoginController::class)->group(function () {
   Route::get('/login', 'index')->name('login');
   Route::post('/login-submit', 'login')->middleware('guest')->name('login.submit');
   Route::get('/logout', 'logout')->name('logout');
});

/*
|--------------------------------------------------------------------------
| Core System & Role-Based Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'superadmin'])->prefix('superadmin')->name('superadmin.')->group(base_path('routes/modules/superadmin.php'));
Route::middleware(['auth', 'role:2'])->prefix('admin')->name('admin.')->group(base_path('routes/modules/admin.php'));
Route::middleware(['auth', 'module:UM'])->prefix('um')->name('um.')->group(base_path('routes/modules/um.php'));
Route::middleware(['auth', 'module:CS'])->prefix('cs')->name('cs.')->group(base_path('routes/modules/cs.php'));
Route::middleware(['auth', 'module:CB'])->prefix('cb')->name('cb.')->group(base_path('routes/modules/cb.php'));
Route::middleware(['auth', 'module:PS'])->prefix('ps')->name('ps.')->group(base_path('routes/modules/ps.php'));
Route::middleware(['auth', 'module:PC'])->prefix('pc')->name('pc.')->group(base_path('routes/modules/pc.php'));
Route::middleware(['auth', 'module:BA'])->prefix('ba')->name('ba.')->group(base_path('routes/modules/ba.php'));
Route::middleware(['auth', 'module:AT'])->prefix('at')->name('at.')->group(base_path('routes/modules/at.php'));
Route::middleware(['auth', 'module:PR'])->prefix('pr')->name('pr.')->group(base_path('routes/modules/pr.php'));
Route::middleware(['auth', 'module:AM'])->prefix('am')->name('am.')->group(base_path('routes/modules/am.php'));
Route::middleware(['auth', 'module:VH'])->prefix('vh')->name('vh.')->group(base_path('routes/modules/vh.php'));

Route::get('/language/{lang}', function ($lang) {
   if (in_array($lang, ['en', 'hi', 'gu'], true)) {
      session(['locale' => $lang]);
   }

   return redirect()->back();
})->name('language.change');

Route::middleware(['auth', 'role:3'])->prefix('user')->name('user.')->group(base_path('routes/modules/user.php'));
