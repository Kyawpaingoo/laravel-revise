<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CategoryImportController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\ProductOptionController;
use App\Http\Controllers\Admin\ProductSkuController;
use App\Http\Controllers\Admin\SalesReportController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CartItemController;
use App\Http\Controllers\Shop\CheckoutController;
use App\Http\Controllers\Shop\HomeController;
use App\Http\Controllers\Shop\OrderController;
use App\Http\Controllers\Shop\OrderPaymentController;
use App\Http\Controllers\Shop\ProductController as ShopProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('products', [ShopProductController::class, 'index'])->name('products.index');
Route::get('products/{slug}', [ShopProductController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('products.show');

Route::prefix('cart')->name('cart.')->group(function () {
    Route::get('/', CartController::class)->name('show');
    Route::post('items', [CartItemController::class, 'store'])->name('items.store');
    Route::patch('items/{skuId}', [CartItemController::class, 'update'])->where('skuId', '[0-9]{1,18}')->name('items.update');
    Route::delete('items/{skuId}', [CartItemController::class, 'destroy'])->where('skuId', '[0-9]{1,18}')->name('items.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order:number}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order:number}/payment', OrderPaymentController::class)->middleware('throttle:10,1')->name('orders.payment');
});

Route::middleware('guest')->prefix('auth/google')->name('auth.google.')->group(function () {
    Route::get('redirect', [GoogleController::class, 'redirect'])->name('redirect');
    Route::get('callback', [GoogleController::class, 'callback'])->name('callback');
});

Route::middleware(['auth', 'verified', 'can:access-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/export.xlsx', [AdminOrderController::class, 'download'])->name('orders.download');
        Route::get('orders/{order:number}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order:number}', [AdminOrderController::class, 'update'])->name('orders.update');

        Route::get('sales-report', [SalesReportController::class, 'show'])->name('sales-report.show');
        Route::get('sales-report/days.csv', [SalesReportController::class, 'exportDays'])->name('sales-report.days');
        Route::get('sales-report/skus.csv', [SalesReportController::class, 'exportSkus'])->name('sales-report.skus');
        Route::get('sales-report/report.xlsx', [SalesReportController::class, 'exportWorkbook'])->name('sales-report.workbook');

        Route::prefix('customers')->name('customers.')->group(function () {
            Route::get('/', [CustomerController::class, 'index'])->name('index');
            Route::get('export.xlsx', [CustomerController::class, 'download'])->name('download');
            Route::get('{customer}', [CustomerController::class, 'show'])->withTrashed()->name('show');
            Route::delete('{customer}', [CustomerController::class, 'destroy'])->name('destroy');
            Route::post('{customer}/restore', [CustomerController::class, 'restore'])->withTrashed()->name('restore');
        });

        Route::prefix('categories')->name('categories.')->group(function () {
            Route::get('export.xlsx', [CategoryController::class, 'download'])->name('download');
            Route::get('import', [CategoryController::class, 'createImport'])->name('imports.create');
            Route::post('import', [CategoryImportController::class, 'store'])->name('imports.store');
            Route::get('import/sample.xlsx', [CategoryImportController::class, 'sample'])->name('imports.sample');
        });

        Route::prefix('products')->name('products.')->group(function () {
            Route::get('export.xlsx', [ProductController::class, 'download'])->name('download');
            Route::get('import', [ProductController::class, 'createImport'])->name('imports.create');
            Route::post('import', [ProductImportController::class, 'store'])->name('imports.store');
            Route::get('import/sample.xlsx', [ProductImportController::class, 'sample'])->name('imports.sample');
        });

        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('products', ProductController::class)->except('show');

        Route::prefix('products/{product}')->name('products.')->scopeBindings()->group(function () {
            Route::post('images', [ProductImageController::class, 'store'])->name('images.store');
            Route::put('images/order', [ProductImageController::class, 'reorder'])->name('images.reorder');
            Route::delete('images/{image}', [ProductImageController::class, 'destroy'])->name('images.destroy');

            Route::put('options', [ProductOptionController::class, 'update'])->name('options.update');

            Route::post('skus', [ProductSkuController::class, 'store'])->name('skus.store');
            Route::put('skus/{sku}', [ProductSkuController::class, 'update'])->name('skus.update');
            Route::delete('skus/{sku}', [ProductSkuController::class, 'destroy'])->name('skus.destroy');
        });
    });
