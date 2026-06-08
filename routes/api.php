<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TestController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\BrandController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\WishlistController;
use App\Http\Controllers\Api\V1\ShippingAddressController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\PayPalController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/test', [TestController::class, 'index']);

/*
|--------------------------------------------------------------------------
| API V1
|--------------------------------------------------------------------------
|
| Rutas principales del ecommerce.
| Todas las rutas estarán agrupadas bajo el prefijo /api/v1.
|
*/

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Auth - Rutas públicas
    |--------------------------------------------------------------------------
    |
    | register:
    | Crea un cliente nuevo.
    |
    | login:
    | Autentica al cliente y devuelve token Sanctum.
    |
    */

    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{slug}', [CategoryController::class, 'show']);
    Route::get('/categories/{slug}/products', [CategoryController::class, 'products']);

    Route::get('/brands', [BrandController::class, 'index']);
    Route::get('/brands/{slug}', [BrandController::class, 'show']);
    Route::get('/brands/{slug}/products', [BrandController::class, 'products']);

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/featured', [ProductController::class, 'featured']);
    Route::get('/products/search', [ProductController::class, 'search']);
    Route::get('/products/{product_id}/reviews', [ProductController::class, 'reviews']);
    Route::get('/products/{slug}', [ProductController::class, 'show']);

    Route::get('/payments/paypal/success', [PayPalController::class, 'success'])->name('paypal.success');
    Route::get('/payments/paypal/cancel', [PayPalController::class, 'cancel'])->name('paypal.cancel');

    /*
    |--------------------------------------------------------------------------
    | Auth - Rutas privadas
    |--------------------------------------------------------------------------
    |
    | Estas rutas requieren Authorization: Bearer {token}
    |
    */

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);
        Route::put('/profile/password', [ProfileController::class, 'updatePassword']);

        Route::get('/cart', [CartController::class, 'index']);
        Route::post('/cart', [CartController::class, 'store']);
        Route::get('/cart/summary', [CartController::class, 'summary']);
        Route::delete('/cart/clear', [CartController::class, 'clear']);
        Route::put('/cart/{id}', [CartController::class, 'update']);
        Route::delete('/cart/{id}', [CartController::class, 'destroy']);

        Route::get('/wishlist', [WishlistController::class, 'index']);
        Route::post('/wishlist', [WishlistController::class, 'store']);
        Route::post('/wishlist/toggle', [WishlistController::class, 'toggle']);
        Route::delete('/wishlist/{product_id}', [WishlistController::class, 'destroy']);

        Route::get('/shipping-addresses', [ShippingAddressController::class, 'index']);
        Route::post('/shipping-addresses', [ShippingAddressController::class, 'store']);
        Route::get('/shipping-addresses/{id}', [ShippingAddressController::class, 'show']);
        Route::put('/shipping-addresses/{id}', [ShippingAddressController::class, 'update']);
        Route::delete('/shipping-addresses/{id}', [ShippingAddressController::class, 'destroy']);

        Route::get('/checkout', [CheckoutController::class, 'show']);
        Route::post('/checkout/place-order', [CheckoutController::class, 'placeOrder']);

        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{id}', [OrderController::class, 'show']);
        Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel']);

        Route::post('/payments/paypal/create/{order_id}', [PayPalController::class, 'create']);
    });
});
