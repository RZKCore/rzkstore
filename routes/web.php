<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InstallerController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;

Route::get('/install', [InstallerController::class, 'index'])->name('installer.index');
Route::post('/install', [InstallerController::class, 'install'])->middleware('throttle:3,10')->name('installer.install');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [AdminController::class, 'overview'])->name('overview');
    Route::get('/products', [AdminController::class, 'products'])->name('products');
    Route::get('/licenses', [AdminController::class, 'licenses'])->name('licenses');
    Route::get('/updates', [AdminController::class, 'updates'])->name('updates');
});
Route::get('/', fn () => ! is_file(storage_path('app/installed.lock'))
    ? redirect()->route('installer.index')
    : (auth()->check() ? redirect()->route('admin.overview') : redirect()->route('login')));
