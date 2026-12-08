<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InstallerController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\Api\ReleaseController;

Route::get('/install', [InstallerController::class, 'index'])->name('installer.index');
Route::post('/install', [InstallerController::class, 'install'])->middleware('throttle:3,10')->name('installer.install');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
Route::get('/api/v1/products/{productSlug}/latest', [ReleaseController::class, 'latest'])->middleware('throttle:60,1')->name('api.releases.latest');
Route::get('/api/v1/products/{productSlug}/releases/{release}/download', [ReleaseController::class, 'download'])->middleware('throttle:20,1')->name('api.releases.download');
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [AdminController::class, 'overview'])->name('overview');
    Route::get('/products', [AdminController::class, 'products'])->name('products');
    Route::get('/products/create', [AdminController::class, 'createProduct'])->name('products.create');
    Route::post('/products', [AdminController::class, 'storeProduct'])->middleware('throttle:20,1')->name('products.store');
    Route::post('/products/{product}/releases', [AdminController::class, 'publishRelease'])->middleware('throttle:10,1')->name('products.releases.store');
    Route::get('/licenses', [AdminController::class, 'licenses'])->name('licenses');
    Route::get('/updates', [AdminController::class, 'updates'])->name('updates');
});
Route::get('/', fn () => ! is_file(storage_path('app/installed.lock'))
    ? redirect()->route('installer.index')
    : (auth()->check() ? redirect()->route('admin.overview') : redirect()->route('login')));
