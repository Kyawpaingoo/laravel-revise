<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductOptionController;
use App\Http\Controllers\Admin\ProductSkuController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Shop\HomeController;
use App\Http\Controllers\Shop\ProductController as ShopProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('products', [ShopProductController::class, 'index'])->name('products.index');
Route::get('products/{slug}', [ShopProductController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('products.show');

Route::middleware('guest')->prefix('auth/google')->name('auth.google.')->group(function () {
    Route::get('redirect', [GoogleController::class, 'redirect'])->name('redirect');
    Route::get('callback', [GoogleController::class, 'callback'])->name('callback');
});

Route::middleware(['auth', 'verified', 'can:access-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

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
