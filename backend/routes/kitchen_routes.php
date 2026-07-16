<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\KitchenController;
use App\Http\Controllers\Api\KitchenDisplayController;
use App\Http\Controllers\Api\KitchenTimerController;

/*
|--------------------------------------------------------------------------
| Kitchen API Routes
|--------------------------------------------------------------------------
|
| Kitchen Display System, Queue Management, Timers, and Analytics
| Include this file in routes/api.php
|
*/

Route::prefix('kitchen')->middleware(['auth:sanctum'])->group(function () {
    
    // ============================================
    // KITCHEN DISPLAYS
    // ============================================
    
    Route::prefix('displays')->group(function () {
        Route::post('register', [KitchenDisplayController::class, 'register']);
        Route::get('', [KitchenDisplayController::class, 'index']);
        Route::get('offline', [KitchenDisplayController::class, 'checkOffline']);
        
        Route::prefix('{displayId}')->group(function () {
            Route::post('ping', [KitchenDisplayController::class, 'ping']);
            Route::get('sync', [KitchenDisplayController::class, 'sync']);
            Route::put('settings', [KitchenDisplayController::class, 'updateSettings']);
            Route::post('deactivate', [KitchenDisplayController::class, 'deactivate']);
        });
    });

    // ============================================
    // KITCHEN QUEUE - MAIN OPERATIONS
    // ============================================
    
    // Send order to kitchen
    Route::post('orders/{orderId}/send', [KitchenController::class, 'sendToKitchen']);
    
    // Get queues by status
    Route::get('queue/pending', [KitchenController::class, 'getPendingQueue']);
    Route::get('queue/preparing', [KitchenController::class, 'getPreparingQueue']);
    Route::get('queue/cooking', [KitchenController::class, 'getCookingQueue']);
    Route::get('queue/ready', [KitchenController::class, 'getReadyQueue']);
    
    // Get queue for specific display
    Route::get('displays/{displayId}/queue', [KitchenController::class, 'getQueue']);
    
    // Queue item operations
    Route::prefix('queue/{queueItemId}')->group(function () {
        Route::post('bump', [KitchenController::class, 'bumpOrder']);
        Route::post('assign-chef', [KitchenController::class, 'assignChef']);
        Route::put('priority', [KitchenController::class, 'changePriority']);
        Route::delete('', [KitchenController::class, 'cancelQueueItem']);
    });
    
    // Delayed items
    Route::get('delayed', [KitchenController::class, 'getDelayedItems']);

    // ============================================
    // KITCHEN TIMERS
    // ============================================
    
    Route::prefix('timers')->group(function () {
        Route::post('', [KitchenTimerController::class, 'store']);
        Route::get('running', [KitchenTimerController::class, 'getRunningTimers']);
        Route::get('queue/{queueItemId}', [KitchenTimerController::class, 'getActiveTimers']);
        
        Route::prefix('{timerId}')->group(function () {
            Route::post('start', [KitchenTimerController::class, 'start']);
            Route::post('pause', [KitchenTimerController::class, 'pause']);
            Route::post('resume', [KitchenTimerController::class, 'resume']);
            Route::post('complete', [KitchenTimerController::class, 'complete']);
            Route::post('cancel', [KitchenTimerController::class, 'cancel']);
            Route::post('add-time', [KitchenTimerController::class, 'addTime']);
        });
    });

    // ============================================
    // KITCHEN ANALYTICS & KPIs
    // ============================================
    
    Route::prefix('analytics')->group(function () {
        Route::get('kpis', [KitchenController::class, 'getKPIs']);
        Route::get('status', [KitchenController::class, 'getRealTimeStatus']);
        Route::get('top-chefs', [KitchenController::class, 'getTopChefs']);
    });

    // ============================================
    // KITCHEN STATIONS (CRUD)
    // ============================================
    
    Route::apiResource('stations', \App\Http\Controllers\Api\KitchenStationController::class);
});

// ============================================
// PUBLIC ROUTES (for display devices without auth)
// ============================================

Route::prefix('kitchen/public')->group(function () {
    // Display registration (public)
    Route::post('displays/register', [KitchenDisplayController::class, 'register']);
    
    // Display ping (public - for heartbeat)
    Route::post('displays/{displayId}/ping', [KitchenDisplayController::class, 'ping']);
    
    // Sync queue (public - for displays)
    Route::get('displays/{displayId}/sync', [KitchenDisplayController::class, 'sync']);
});
