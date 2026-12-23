<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductVariantController;
use App\Http\Controllers\Admin\RevenueController;
use App\Http\Controllers\Admin\StockReceiptController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

// Cửa hàng
Route::get('/', [ProductController::class, 'home']);

Route::get('/products', [ProductController::class, 'index'])
    ->name('products.index');

Route::get('/products/{product}', [ProductController::class, 'show'])
    ->whereNumber('product')
    ->name('products.show');

// Đăng ký, đăng nhập và quên mật khẩu
Route::middleware('guest')->group(function () {
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])
        ->name('password.request');

    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])
        ->name('password.reset');

    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

// Tài khoản, giỏ hàng, đặt hàng, đánh giá và chat
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])
        ->name('logout');

    Route::get('/account', [AccountController::class, 'show'])
        ->name('account.show');

    Route::patch('/account/profile', [AccountController::class, 'updateProfile'])
        ->name('account.profile.update');

    Route::patch('/account/password', [AccountController::class, 'updatePassword'])
        ->name('account.password.update');

    Route::middleware('can:shop-as-customer')->group(function () {
        Route::get('/cart', [CartController::class, 'index'])
            ->name('cart.index');

        Route::patch('/cart/{item}', [CartController::class, 'update'])
            ->whereNumber('item')
            ->name('cart.update');

        Route::delete('/cart/{item}', [CartController::class, 'destroy'])
            ->whereNumber('item')
            ->name('cart.destroy');

        Route::post('/products/{product}/cart', [CartController::class, 'store'])
            ->name('cart.store');

        Route::get('/checkout', [CartController::class, 'checkout'])
            ->name('checkout.index');

        Route::post('/checkout', [CartController::class, 'placeOrder'])
            ->name('checkout.store');

        Route::get('/checkout/transfer/{reservation}', [CartController::class, 'showTransfer'])
            ->whereNumber('reservation')->name('checkout.transfer.show');
        Route::post('/checkout/transfer/{reservation}', [CartController::class, 'confirmTransfer'])
            ->whereNumber('reservation')->name('checkout.transfer.confirm');
        Route::delete('/checkout/transfer/{reservation}', [CartController::class, 'cancelTransfer'])
            ->whereNumber('reservation')->name('checkout.transfer.cancel');

        Route::get('/orders', [OrderController::class, 'index'])
            ->name('orders.index');

        Route::get('/orders/{order}', [OrderController::class, 'show'])
            ->whereNumber('order')
            ->name('orders.show');

        Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])
            ->whereNumber('order')
            ->name('orders.cancel');

        Route::get('/orders/{order}/review', [ReviewController::class, 'create'])
            ->whereNumber('order')
            ->name('orders.review.create');

        Route::post('/orders/{order}/review', [ReviewController::class, 'store'])
            ->whereNumber('order')
            ->name('orders.review.store');

        Route::get('/chat', [ChatController::class, 'show'])->name('chat.show');
        Route::post('/chat', [ChatController::class, 'store'])->name('chat.store');
    });
});

// Quản trị đơn hàng
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:manage-orders'])
    ->group(function () {
        Route::get('/orders', [AdminOrderController::class, 'index'])
            ->name('orders.index');

        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])
            ->whereNumber('order')
            ->name('orders.show');

        Route::patch('/orders/{order}/advance/{expectedStatus}', [AdminOrderController::class, 'advance'])
            ->whereNumber('order')
            ->name('orders.advance');

        Route::patch('/orders/{order}/verify-transfer', [AdminOrderController::class, 'verifyTransfer'])
            ->whereNumber('order')
            ->name('orders.verify-transfer');

        Route::patch('/orders/{order}/reconcile-cancelled-transfer', [AdminOrderController::class, 'reconcileCancelledTransfer'])
            ->whereNumber('order')
            ->name('orders.reconcile-cancelled-transfer');

        Route::patch('/orders/{order}/confirm-refund', [AdminOrderController::class, 'confirmRefund'])
            ->whereNumber('order')
            ->name('orders.confirm-refund');
    });

// Quản trị danh mục, sản phẩm, ảnh, biến thể và các trang quản lý liên quan
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:manage-catalog'])
    ->group(function () {
        Route::get('/categories', [CategoryController::class, 'index'])
            ->name('categories.index');

        Route::post('/categories', [CategoryController::class, 'store'])
            ->name('categories.store');

        Route::patch('/categories/{category}', [CategoryController::class, 'update'])
            ->whereNumber('category')
            ->name('categories.update');

        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
            ->whereNumber('category')
            ->name('categories.destroy');

        Route::get('/products', [AdminProductController::class, 'index'])
            ->name('products.index');

        Route::get('/products/create', [AdminProductController::class, 'create'])
            ->name('products.create');

        Route::post('/products', [AdminProductController::class, 'store'])
            ->name('products.store');

        Route::get('/stock-receipts', [StockReceiptController::class, 'index'])
            ->name('stock-receipts.index');

        Route::get('/stock-receipts/{receipt}', [StockReceiptController::class, 'show'])
            ->whereNumber('receipt')
            ->name('stock-receipts.show');

        Route::get('/products/{product}/stock-receipts', [StockReceiptController::class, 'create'])
            ->whereNumber('product')
            ->name('products.stock-receipts.create');

        Route::post('/products/{product}/stock-receipts', [StockReceiptController::class, 'preview'])
            ->whereNumber('product')
            ->name('products.stock-receipts.preview');

        Route::post('/products/{product}/stock-receipts/confirm', [StockReceiptController::class, 'store'])
            ->whereNumber('product')
            ->name('products.stock-receipts.store');

        Route::get('/products/{product}/edit', [AdminProductController::class, 'edit'])
            ->whereNumber('product')
            ->name('products.edit');

        Route::patch('/products/{product}', [AdminProductController::class, 'update'])
            ->whereNumber('product')
            ->name('products.update');

        Route::delete('/products/{product}', [AdminProductController::class, 'destroy'])
            ->whereNumber('product')
            ->name('products.destroy');

        Route::post('/products/{product}/images', [ProductImageController::class, 'store'])
            ->whereNumber('product')
            ->name('products.images.store');

        Route::patch('/products/{product}/images/{photo}/cover', [ProductImageController::class, 'makeCover'])
            ->whereNumber('product')
            ->whereNumber('photo')
            ->name('products.images.cover');

        Route::delete('/products/{product}/images/{photo}', [ProductImageController::class, 'destroy'])
            ->whereNumber('product')
            ->whereNumber('photo')
            ->name('products.images.destroy');

        Route::get('/products/{product}/variants', [ProductVariantController::class, 'index'])
            ->whereNumber('product')
            ->name('products.variants.index');

        Route::post('/products/{product}/variants', [ProductVariantController::class, 'store'])
            ->whereNumber('product')
            ->name('products.variants.store');

        Route::patch('/products/{product}/variants/{variant}', [ProductVariantController::class, 'update'])
            ->whereNumber('product')
            ->whereNumber('variant')
            ->name('products.variants.update');
        Route::delete('/products/{product}/variants/{variant}', [ProductVariantController::class, 'destroy'])
            ->whereNumber('product')
            ->whereNumber('variant')
            ->name('products.variants.destroy');

        Route::get('/customers', [CustomerController::class, 'index'])
            ->middleware('can:manage-customers')
            ->name('customers.index');

        Route::get('/revenue', [RevenueController::class, 'index'])
            ->middleware('can:manage-orders')
            ->name('revenue.index');

        Route::get('/reviews', [AdminReviewController::class, 'index'])
            ->name('reviews.index');

        Route::patch('/reviews/{review}/visibility', [AdminReviewController::class, 'updateVisibility'])
            ->whereNumber('review')
            ->name('reviews.visibility');
    });

// Quản trị tin nhắn
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:manage-messages'])
    ->group(function () {
        Route::get('/chat', [ChatController::class, 'adminIndex'])
            ->name('chat.index');

        Route::get('/chat/{conversation}', [ChatController::class, 'adminShow'])
            ->whereNumber('conversation')
            ->name('chat.show');

        Route::post('/chat/{conversation}', [ChatController::class, 'adminStore'])
            ->whereNumber('conversation')
            ->name('chat.store');
    });
