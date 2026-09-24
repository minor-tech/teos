<?php

// routes/web.php
// Every route needs a row in docs/PERMISSIONS.md.

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\UiKitController;
use Illuminate\Support\Facades\Route;

// Plain-text health check for hosting monitors; no HTML and no external assets.
Route::get('/up', fn () => response('OK', 200, ['Content-Type' => 'text/plain']))->name('health');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::view('/', 'home')->name('home');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/password/change', [PasswordChangeController::class, 'edit'])->name('password.change');
    Route::put('/password/change', [PasswordChangeController::class, 'update'])->name('password.change.update');
});

Route::middleware('local.only')
    ->prefix('ui-kit')
    ->name('ui-kit.')
    ->controller(UiKitController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/demo-save', 'demoSave')->name('demo-save');
        Route::get('/errors/{code}', 'errorPage')->whereNumber('code')->name('error-page');
    });
