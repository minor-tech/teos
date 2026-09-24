<?php

// routes/web.php

use App\Http\Controllers\UiKitController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Plain-text health check for hosting monitors; no HTML and no external assets.
Route::get('/up', fn () => response('OK', 200, ['Content-Type' => 'text/plain']))->name('health');

Route::middleware('local.only')
    ->prefix('ui-kit')
    ->name('ui-kit.')
    ->controller(UiKitController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/demo-save', 'demoSave')->name('demo-save');
        Route::get('/errors/{code}', 'errorPage')->whereNumber('code')->name('error-page');
    });
