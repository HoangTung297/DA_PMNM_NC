<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CatalogController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProductController::class, 'index'])->name('home');

Route::get('/seasarstore', [ProductController::class, 'index'])->name('seasarstore');
Route::get('/products', [ProductController::class, 'catalog'])->name('products.index');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/items', [CartController::class, 'store'])->middleware('auth')->name('cart.store');
Route::patch('/cart/items/{key}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/items/{key}', [CartController::class, 'destroy'])->name('cart.destroy');

Route::middleware('auth')->group(function (): void {
    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::patch('/account', [AccountController::class, 'update'])->name('account.update');
    Route::get('/account/orders', [CheckoutController::class, 'history'])->name('account.orders.index');
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/orders/{order}', [CheckoutController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [CheckoutController::class, 'cancel'])->name('orders.cancel');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendPasswordResetCode'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/admin/login', [AuthController::class, 'createAdminLogin'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'storeAdminLogin'])
    ->middleware('throttle:5,1')
    ->name('admin.login.store');

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/catalog/{catalogType}', [CatalogController::class, 'index'])
            ->whereIn('catalogType', ['categories', 'brands', 'sizes', 'leagues', 'teams'])
            ->name('catalog.index');
        Route::post('/catalog/{catalogType}', [CatalogController::class, 'store'])
            ->whereIn('catalogType', ['categories', 'brands', 'sizes', 'leagues', 'teams'])
            ->name('catalog.store');
        Route::patch('/catalog/{catalogType}/{id}', [CatalogController::class, 'update'])
            ->whereIn('catalogType', ['categories', 'brands', 'sizes', 'leagues', 'teams'])
            ->whereNumber('id')
            ->name('catalog.update');
        Route::delete('/catalog/{catalogType}/{id}', [CatalogController::class, 'destroy'])
            ->whereIn('catalogType', ['categories', 'brands', 'sizes', 'leagues', 'teams'])
            ->whereNumber('id')
            ->name('catalog.destroy');
        Route::resource('products', AdminProductController::class)->except(['show']);
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::patch('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
    });
