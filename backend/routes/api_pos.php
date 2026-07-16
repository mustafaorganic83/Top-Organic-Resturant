<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PosSessionController;
use App\Http\Controllers\Api\DiscountController;
use App\Http\Controllers\Api\GiftCardController;

/*
|--------------------------------------------------------------------------
| POS API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->group(function () {
    
    // ============================================
    // ORDERS
    // ============================================
    Route::prefix('orders')->group(function () {
        Route::get('/', [OrderController::class, 'index']);
        Route::post('/', [OrderController::class, 'store']);
        Route::get('/{id}', [OrderController::class, 'show']);
        Route::put('/{id}', [OrderController::class, 'update']);
        Route::patch('/{id}/status', [OrderController::class, 'updateStatus']);
        
        // POS Operations
        Route::post('/{id}/split-bill', [OrderController::class, 'splitBill']);
        Route::post('/merge-bills', [OrderController::class, 'mergeBills']);
        Route::post('/{id}/transfer-table', [OrderController::class, 'transferTable']);
        Route::post('/{id}/transfer-items', [OrderController::class, 'transferItems']);
        Route::post('/{id}/void-item', [OrderController::class, 'voidItem']);
        
        // Printing
        Route::post('/{id}/print-kitchen', [OrderController::class, 'printKitchen']);
        Route::post('/{id}/print-receipt', [OrderController::class, 'printReceipt']);
        Route::post('/{id}/generate-invoice', [OrderController::class, 'generateInvoice']);
    });

    // ============================================
    // PAYMENTS
    // ============================================
    Route::prefix('payments')->group(function () {
        Route::post('/orders/{orderId}/pay', [PaymentController::class, 'processPayment']);
        Route::post('/orders/{orderId}/pay-multiple', [PaymentController::class, 'processMultiplePayments']);
        Route::post('/{paymentId}/refund', [PaymentController::class, 'refundPayment']);
        Route::get('/orders/{orderId}', [PaymentController::class, 'getOrderPayments']);
        Route::get('/{id}', [PaymentController::class, 'show']);
    });

    // ============================================
    // POS SESSIONS
    // ============================================
    Route::prefix('pos-sessions')->group(function () {
        Route::get('/', [PosSessionController::class, 'index']);
        Route::get('/current', [PosSessionController::class, 'getCurrentSession']);
        Route::post('/open', [PosSessionController::class, 'openSession']);
        Route::post('/{id}/close', [PosSessionController::class, 'closeSession']);
        Route::get('/{id}', [PosSessionController::class, 'show']);
    });

    // ============================================
    // DISCOUNTS & COUPONS
    // ============================================
    Route::prefix('discounts')->group(function () {
        Route::get('/', [DiscountController::class, 'index']);
        Route::post('/', [DiscountController::class, 'store']);
        Route::get('/{id}', [DiscountController::class, 'show']);
        Route::put('/{id}', [DiscountController::class, 'update']);
        Route::delete('/{id}', [DiscountController::class, 'destroy']);
        Route::post('/{id}/apply', [DiscountController::class, 'applyToOrder']);
    });

    Route::prefix('coupons')->group(function () {
        Route::get('/', [DiscountController::class, 'getCoupons']);
        Route::post('/', [DiscountController::class, 'createCoupon']);
        Route::post('/validate', [DiscountController::class, 'validateCoupon']);
        Route::post('/apply', [DiscountController::class, 'applyCoupon']);
    });

    // ============================================
    // GIFT CARDS
    // ============================================
    Route::prefix('gift-cards')->group(function () {
        Route::get('/', [GiftCardController::class, 'index']);
        Route::post('/', [GiftCardController::class, 'create']);
        Route::get('/{id}', [GiftCardController::class, 'show']);
        Route::post('/{id}/load', [GiftCardController::class, 'loadBalance']);
        Route::post('/{id}/redeem', [GiftCardController::class, 'redeem']);
        Route::get('/{id}/transactions', [GiftCardController::class, 'transactions']);
        Route::post('/check-balance', [GiftCardController::class, 'checkBalance']);
    });

    // ============================================
    // OFFLINE SYNC
    // ============================================
    Route::prefix('sync')->group(function () {
        Route::post('/queue', [\App\Http\Controllers\Api\SyncController::class, 'queueOperation']);
        Route::post('/process', [\App\Http\Controllers\Api\SyncController::class, 'processQueue']);
        Route::get('/conflicts', [\App\Http\Controllers\Api\SyncController::class, 'getConflicts']);
        Route::post('/conflicts/{id}/resolve', [\App\Http\Controllers\Api\SyncController::class, 'resolveConflict']);
        Route::post('/register-device', [\App\Http\Controllers\Api\SyncController::class, 'registerDevice']);
    });

    // ============================================
    // DASHBOARD & REPORTS
    // ============================================
    Route::prefix('dashboard')->group(function () {
        Route::get('/today', [\App\Http\Controllers\Api\DashboardController::class, 'todayStats']);
        Route::get('/sales-summary', [\App\Http\Controllers\Api\DashboardController::class, 'salesSummary']);
        Route::get('/top-items', [\App\Http\Controllers\Api\DashboardController::class, 'topItems']);
        Route::get('/active-orders', [\App\Http\Controllers\Api\DashboardController::class, 'activeOrders']);
    });
});
