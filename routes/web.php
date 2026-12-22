<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

// Authentication Routes (Username + Password)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Protected Application Routes
Route::middleware('auth')->group(function () {
    // Main Dashboard View
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Direct Downloads (SQL -> CSV Excel / JSON Backup)
    Route::get('/export/csv', [DashboardController::class, 'exportCsv'])->name('export.csv');
    Route::get('/export/json', [DashboardController::class, 'exportJson'])->name('export.json');

    // Printable & Downloadable Faktur Pembayaran / Tanda Lunas (HTML Preview + PDF Download)
    Route::get('/transactions/{transaction}/faktur-pembayaran', [TransactionController::class, 'paymentInvoiceView'])
        ->name('transactions.payment-invoice');
    Route::get('/transactions/{transaction}/faktur-pembayaran/pdf', [TransactionController::class, 'downloadPaymentInvoicePdf'])
        ->name('transactions.payment-invoice.pdf');

    // Session & CSRF-Protected JSON API Endpoints (SQL Backend)
    Route::prefix('api')->group(function () {
        Route::get('/bootstrap', [DashboardController::class, 'bootstrap']);
        Route::post('/validate-budget', [DashboardController::class, 'validateBudget']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword']);

        // Transactions & 1-Click Workflow
        Route::post('/transactions', [TransactionController::class, 'store']);
        Route::put('/transactions/{transaction}', [TransactionController::class, 'update']);
        Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy']);
        Route::post('/transactions/{transaction}/surat-jalan', [TransactionController::class, 'receiveSuratJalan']);
        Route::post('/transactions/{transaction}/faktur', [TransactionController::class, 'inputFaktur']);
        Route::post('/transactions/{transaction}/payments', [TransactionController::class, 'recordPayment']);
        Route::post('/transactions/{transaction}/revert-paid', [TransactionController::class, 'revertPaid']);

        // Settings, Suppliers & Categories
        Route::put('/settings', [SettingsController::class, 'updateSettings']);
        Route::post('/suppliers', [SettingsController::class, 'storeSupplier']);
        Route::put('/suppliers/{supplier}', [SettingsController::class, 'updateSupplier']);
        Route::delete('/suppliers/{supplier}', [SettingsController::class, 'destroySupplier']);
        Route::post('/categories', [SettingsController::class, 'storeCategory']);
        Route::post('/categories/sync-defaults', [SettingsController::class, 'syncDefaultCategories']);
        Route::delete('/categories', [SettingsController::class, 'destroyCategory']);

        // Multi-Branch & Account Management (Superadmin only)
        Route::post('/branches', [BranchController::class, 'storeBranch']);
        Route::put('/branches/{branch}', [BranchController::class, 'updateBranch']);
        Route::delete('/branches/{branch}', [BranchController::class, 'destroyBranch']);
        Route::post('/users', [BranchController::class, 'storeUser']);
        Route::put('/users/{user}', [BranchController::class, 'updateUser']);
        Route::delete('/users/{user}', [BranchController::class, 'destroyUser']);

        // Data Backup / Reset / Production Clear
        Route::post('/import/json', [DashboardController::class, 'importJson']);
        Route::post('/data/reset-demo', [DashboardController::class, 'resetDemo']);
        Route::post('/data/clear-production', [DashboardController::class, 'clearProduction']);
    });
});
