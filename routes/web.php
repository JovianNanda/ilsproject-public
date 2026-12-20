<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CatalogAttributeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RestockPriorityController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockDistributionController;
use App\Http\Controllers\StockHistoryController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\StockOverviewController;
use App\Http\Controllers\StockReceivingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Shared Owner & Employee views
    Route::middleware('role:owner,employee')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/stock-overview', [StockOverviewController::class, 'index'])->name('stock-overview.index');

        // Monitoring & Reporting (Phase 5)
        Route::get('/restock-priority', [RestockPriorityController::class, 'index'])->name('restock-priority.index');
        Route::get('/stock-history', [StockHistoryController::class, 'index'])->name('stock-history.index');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/pdf', [ReportController::class, 'exportPdf'])->name('reports.pdf');
        Route::get('/reports/csv', [ReportController::class, 'exportCsv'])->name('reports.csv');
    });

    // Employee-only operational & catalog management routes
    Route::middleware('role:employee')->group(function (): void {
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::patch('/products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle-status');

        Route::post('/products/{product}/variants', [ProductVariantController::class, 'store'])->name('products.variants.store');
        Route::patch('/variants/{variant}/toggle-status', [ProductVariantController::class, 'toggleStatus'])->name('variants.toggle-status');
        Route::delete('/variants/{variant}', [ProductVariantController::class, 'destroy'])->name('variants.destroy');

        Route::get('/catalog-attributes', [CatalogAttributeController::class, 'index'])->name('catalog-attributes.index');
        Route::post('/catalog-attributes/categories', [CatalogAttributeController::class, 'storeCategory'])->name('catalog-attributes.categories.store');
        Route::post('/catalog-attributes/colors', [CatalogAttributeController::class, 'storeColor'])->name('catalog-attributes.colors.store');
        Route::post('/catalog-attributes/sizes', [CatalogAttributeController::class, 'storeSize'])->name('catalog-attributes.sizes.store');

        Route::patch('/stock-overview/{inventory}/minimum-stock', [StockOverviewController::class, 'updateMinimumStock'])
            ->name('stock-overview.minimum-stock');

        // Stock Receiving (Phase 3)
        Route::get('/stock-receiving', [StockReceivingController::class, 'index'])->name('stock-receiving.index');
        Route::get('/stock-receiving/create', [StockReceivingController::class, 'create'])->name('stock-receiving.create');
        Route::post('/stock-receiving', [StockReceivingController::class, 'store'])->name('stock-receiving.store');
        Route::get('/stock-receiving/{stockReceiving}', [StockReceivingController::class, 'show'])->name('stock-receiving.show');

        // Inter-Store Stock Distribution (Phase 3)
        Route::get('/stock-distribution', [StockDistributionController::class, 'index'])->name('stock-distribution.index');
        Route::get('/stock-distribution/create', [StockDistributionController::class, 'create'])->name('stock-distribution.create');
        Route::post('/stock-distribution', [StockDistributionController::class, 'store'])->name('stock-distribution.store');
        Route::get('/stock-distribution/{stockDistribution}', [StockDistributionController::class, 'show'])->name('stock-distribution.show');
        Route::post('/stock-distribution/{stockDistribution}/confirm', [StockDistributionController::class, 'confirm'])->name('stock-distribution.confirm');
        Route::post('/stock-distribution/{stockDistribution}/cancel', [StockDistributionController::class, 'cancel'])->name('stock-distribution.cancel');

        // Stock Opname (Phase 4)
        Route::get('/stock-opname', [StockOpnameController::class, 'index'])->name('stock-opname.index');
        Route::get('/stock-opname/create', [StockOpnameController::class, 'create'])->name('stock-opname.create');
        Route::get('/stock-opname/count-sheet', [StockOpnameController::class, 'countSheetPdf'])->name('stock-opname.count-sheet');
        Route::post('/stock-opname', [StockOpnameController::class, 'store'])->name('stock-opname.store');
        Route::get('/stock-opname/{stockOpname}', [StockOpnameController::class, 'show'])->name('stock-opname.show');
        Route::get('/stock-opname/{stockOpname}/pdf', [StockOpnameController::class, 'exportPdf'])->name('stock-opname.pdf');
        Route::post('/stock-opname/{stockOpname}/finalize', [StockOpnameController::class, 'finalize'])->name('stock-opname.finalize');
        Route::post('/stock-opname/{stockOpname}/cancel', [StockOpnameController::class, 'cancel'])->name('stock-opname.cancel');

        // Stock Adjustment (Phase 4)
        Route::get('/stock-adjustment', [StockAdjustmentController::class, 'index'])->name('stock-adjustment.index');
        Route::get('/stock-adjustment/create', [StockAdjustmentController::class, 'create'])->name('stock-adjustment.create');
        Route::post('/stock-adjustment', [StockAdjustmentController::class, 'store'])->name('stock-adjustment.store');
        Route::get('/stock-adjustment/{stockAdjustment}', [StockAdjustmentController::class, 'show'])->name('stock-adjustment.show');
    });

    // Owner-only user management routes
    Route::middleware('role:owner')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    });
});
