<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/mekanik', fn () => response('Mekanik Dashboard'))
        ->middleware('role:mekanik')
        ->name('mekanik.dashboard');

    Route::get('/customer', fn () => response('Customer Dashboard'))
        ->middleware('role:customer')
        ->name('customer.dashboard');

    Route::get('/internal/admin-check', fn () => response('Admin OK'))
        ->middleware('role:admin,owner');
});
