<?php

use App\Http\Controllers\api\AddonController;
use App\Http\Controllers\api\AuthController;
use App\Http\Controllers\api\CartAddonController;
use App\Http\Controllers\api\CartController;
use App\Http\Controllers\api\CategoryController;
use App\Http\Controllers\api\DeviceTokenController;
use App\Http\Controllers\api\MenuAddonController;
use App\Http\Controllers\api\MenuController;
use App\Http\Controllers\api\NotificationController;
use App\Http\Controllers\api\OrderController;
use App\Http\Controllers\api\OrderItemAddonController;
use App\Http\Controllers\api\OrderItemController;
use App\Http\Controllers\api\PaymentController;
use App\Http\Controllers\api\UserController;
use App\Http\Controllers\api\XenditCheckoutController;
use App\Http\Controllers\api\XenditWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/payments/xendit/webhook', [XenditWebhookController::class, 'handle']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/device-tokens', [DeviceTokenController::class, 'index']);
    Route::post('/device-tokens', [DeviceTokenController::class, 'store']);
    Route::patch('/device-tokens/{deviceToken}/deactivate', [DeviceTokenController::class, 'deactivate']);

    Route::post('/notifications/send', [NotificationController::class, 'send']);

    Route::apiResource('users', UserController::class);
    Route::apiResource('addons', AddonController::class);
    Route::apiResource('carts', CartController::class);
    Route::apiResource('cart-addons', CartAddonController::class);
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('menus', MenuController::class);
    Route::apiResource('menu-addons', MenuAddonController::class);
    Route::apiResource('orders', OrderController::class);
    Route::apiResource('order-items', OrderItemController::class);
    Route::apiResource('order-item-addons', OrderItemAddonController::class);
    Route::apiResource('payments', PaymentController::class);
    Route::post('/payments/xendit/checkout', [XenditCheckoutController::class, 'store']);
});
