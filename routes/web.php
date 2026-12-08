<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InstallerController;

Route::get('/install', [InstallerController::class, 'index'])->name('installer.index');
Route::post('/install', [InstallerController::class, 'install'])->middleware('throttle:3,10')->name('installer.install');
Route::get('/', fn () => is_file(storage_path('app/installed.lock')) ? view('welcome') : redirect()->route('installer.index'));
