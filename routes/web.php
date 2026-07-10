<?php

use App\Http\Controllers\Mekanik\CustomerKendaraanController;
use App\Http\Controllers\Mekanik\PaymentController;
use App\Http\Controllers\Mekanik\ServiceController;
use App\Http\Controllers\Owner\MekanikPerformanceExportController;
use App\Http\Controllers\Owner\TrendExportController;
use App\Http\Controllers\Owner\TransactionExportController;
use App\Http\Controllers\Customer\ServiceBookingController;
use App\Http\Controllers\Customer\ServiceHistoryController;
use App\Http\Controllers\Customer\ServiceReviewController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/mekanik', [ServiceController::class, 'dashboard'])
        ->middleware('role:mekanik')
        ->name('mekanik.dashboard');

    Route::get('/mekanik/jobs', [ServiceController::class, 'jobs'])
        ->middleware('role:mekanik')
        ->name('mekanik.jobs.index');

    Route::middleware('role:mekanik')
        ->prefix('mekanik/customers')
        ->name('mekanik.customers.')
        ->group(function (): void {
            Route::get('/create', [CustomerKendaraanController::class, 'create'])->name('create');
            Route::post('/', [CustomerKendaraanController::class, 'store'])->name('store');
            Route::get('/{customer}', [CustomerKendaraanController::class, 'show'])->name('show');
        });

    Route::middleware('role:mekanik')
        ->prefix('mekanik/services')
        ->name('mekanik.services.')
        ->group(function (): void {
            Route::get('/create', [ServiceController::class, 'create'])->name('create');
            Route::post('/', [ServiceController::class, 'store'])->name('store');
            Route::get('/{service}', [ServiceController::class, 'show'])->name('show');
            Route::post('/{service}/status', [ServiceController::class, 'updateStatus'])->name('update-status');
        });

    Route::middleware('role:mekanik')
        ->prefix('mekanik')
        ->group(function (): void {
            Route::get('/payments/{service}/create', [PaymentController::class, 'create'])->name('mekanik.payments.create');
            Route::post('/payments', [PaymentController::class, 'store'])->name('mekanik.payments.store');
            Route::post('/payments/{payment}/sync', [PaymentController::class, 'sync'])->name('mekanik.payments.sync');
            Route::get('/invoices/{service}', [PaymentController::class, 'invoice'])->name('mekanik.invoices.show');
        });

    Route::get('/customer', [ServiceHistoryController::class, 'dashboard'])
        ->middleware('role:customer')
        ->name('customer.dashboard');

    Route::middleware('role:customer')
        ->prefix('customer/services')
        ->name('customer.services.')
        ->group(function (): void {
            Route::get('/', [ServiceHistoryController::class, 'index'])->name('index');
            Route::get('/{service}', [ServiceHistoryController::class, 'show'])->name('show');
            Route::post('/{service}/reviews', [ServiceReviewController::class, 'store'])->name('reviews.store');
        });

    Route::middleware('role:customer')
        ->prefix('customer/bookings')
        ->name('customer.bookings.')
        ->group(function (): void {
            Route::get('/', [ServiceBookingController::class, 'index'])->name('index');
            Route::get('/create', [ServiceBookingController::class, 'create'])->name('create');
            Route::get('/{booking}', [ServiceBookingController::class, 'show'])->name('show');
            Route::post('/', [ServiceBookingController::class, 'store'])->name('store');
            Route::post('/{booking}/cancel', [ServiceBookingController::class, 'cancel'])->name('cancel');
        });

    Route::middleware('role:customer')
        ->get('/customer/invoices/{service}', [ServiceHistoryController::class, 'invoice'])
        ->name('customer.invoices.show');

    Route::get('/owner/transactions/export', TransactionExportController::class)
        ->middleware('role:owner')
        ->name('owner.transactions.export');

    Route::get('/owner/trends/export', TrendExportController::class)
        ->middleware('role:owner')
        ->name('owner.trends.export');

    Route::get('/owner/mekanik-performance/export', MekanikPerformanceExportController::class)
        ->middleware('role:owner')
        ->name('owner.mekanik-performance.export');

    Route::get('/internal/admin-check', fn () => response('Admin OK'))
        ->middleware('role:admin,owner');
});
