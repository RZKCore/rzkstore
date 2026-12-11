<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\Api\GitHubReleaseWebhookController;
use App\Http\Controllers\Api\LicenseController;
use App\Http\Controllers\Api\ReleaseController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InstallerController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/install', [InstallerController::class, 'index'])->name('installer.index');
Route::post('/install', [InstallerController::class, 'install'])->middleware('throttle:3,10')->name('installer.install');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
Route::get('/password/forgot', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/password/email', [AuthController::class, 'sendResetLink'])->middleware('throttle:3,1')->name('password.email');
Route::get('/password/reset/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
Route::match(['get', 'post'], '/license-api', [LicenseController::class, 'handle'])->middleware('throttle:60,1')->name('api.license');
Route::get('/api/v1/products/{productSlug}/latest', [ReleaseController::class, 'latest'])->middleware('throttle:60,1')->name('api.releases.latest');
Route::get('/api/v1/products/{productSlug}/releases/{release}/download', [ReleaseController::class, 'download'])->middleware('throttle:20,1')->name('api.releases.download');
Route::get('/api/v1/legacy-package', [LicenseController::class, 'downloadLegacyPackage'])->middleware('throttle:20,1')->name('api.legacy-package.download');
Route::post('/api/v1/webhooks/github/release', [GitHubReleaseWebhookController::class, 'handle'])->middleware('throttle:30,1')->name('api.webhooks.github.release');
Route::post('/admin/locale', function (Request $request) {
    $data = $request->validate(['locale' => ['required', 'in:pt_BR,en']]);
    $request->session()->put('admin_locale', $data['locale']);

    return back();
})->middleware(['auth', 'admin', 'throttle:10,1'])->name('admin.locale');
Route::middleware(['auth', 'admin', 'admin.locale', 'admin.audit'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [AdminController::class, 'overview'])->name('overview');
    Route::get('/products', [AdminController::class, 'products'])->name('products');
    Route::get('/products/create', [AdminController::class, 'createProduct'])->name('products.create');
    Route::post('/products', [AdminController::class, 'storeProduct'])->middleware('throttle:20,1')->name('products.store');
    Route::get('/products/{product}', [AdminController::class, 'showProduct'])->name('products.show');
    Route::get('/products/{product}/edit', [AdminController::class, 'editProduct'])->name('products.edit');
    Route::put('/products/{product}', [AdminController::class, 'updateProduct'])->middleware('throttle:20,1')->name('products.update');
    Route::get('/products/{product}/releases/create', [AdminController::class, 'createRelease'])->name('products.releases.create');
    Route::post('/products/{product}/releases', [AdminController::class, 'publishRelease'])->middleware('throttle:10,1')->name('products.releases.store');
    Route::get('/licenses', [AdminController::class, 'licenses'])->name('licenses');
    Route::post('/licenses', [AdminController::class, 'createLicense'])->middleware('throttle:20,1')->name('licenses.store');
    Route::get('/licenses/{license}', [AdminController::class, 'showLicense'])->name('licenses.show');
    Route::post('/licenses/{license}', [AdminController::class, 'updateLicense'])->middleware('throttle:20,1')->name('licenses.update');
    Route::post('/licenses/{license}/status', [AdminController::class, 'setLicenseStatus'])->name('licenses.status');
    Route::post('/licenses/{license}/activations/{activation}/release', [AdminController::class, 'releaseLicenseActivation'])->scopeBindings()->name('licenses.activations.release');
    Route::get('/updates', [AdminController::class, 'updates'])->name('updates');
    Route::post('/updates/install', [AdminController::class, 'installUpdate'])->middleware('throttle:2,10')->name('updates.install');
    Route::post('/updates/simulate', [AdminController::class, 'simulateUpdate'])->middleware('throttle:2,10')->name('updates.simulate');
    Route::get('/audit', [AdminController::class, 'audit'])->name('audit');
    Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings');
    Route::post('/settings', [AdminSettingsController::class, 'update'])->middleware('throttle:10,1')->name('settings.update');
    Route::post('/settings/mail-test', [AdminSettingsController::class, 'sendTestEmail'])->middleware('throttle:3,10')->name('settings.mail-test');
});
Route::match(['get', 'post'], '/', function (Request $request) {
    if ($request->has('edd_action') || $request->has('action')) {
        return app(LicenseController::class)->handle($request);
    }
    abort_if($request->isMethod('post'), 405);

    return ! is_file(storage_path('app/installed.lock'))
        ? redirect()->route('installer.index')
        : (auth()->check() ? redirect()->route('admin.overview') : redirect()->route('login'));
})->middleware('throttle:60,1')->name('home');
