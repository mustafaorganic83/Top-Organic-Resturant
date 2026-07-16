<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\TableController;
use App\Http\Controllers\Api\WaitingListController;
use App\Http\Controllers\Api\FloorPlanController;

/*
|--------------------------------------------------------------------------
| Reservation & Table Management API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->group(function () {
    
    // ==========================================
    // RESERVATIONS
    // ==========================================
    
    Route::prefix('reservations')->group(function () {
        Route::get('/', [ReservationController::class, 'index']);
        Route::post('/', [ReservationController::class, 'store']);
        Route::get('/{id}', [ReservationController::class, 'show']);
        Route::put('/{id}', [ReservationController::class, 'update']);
        Route::delete('/{id}', [ReservationController::class, 'destroy']);
        
        // Actions
        Route::post('/{id}/confirm', [ReservationController::class, 'confirm']);
        Route::post('/{id}/cancel', [ReservationController::class, 'cancel']);
        Route::post('/{id}/seat', [ReservationController::class, 'seat']);
        Route::post('/{id}/no-show', [ReservationController::class, 'noShow']);
    });

    // ==========================================
    // TABLES
    // ==========================================
    
    Route::prefix('tables')->group(function () {
        Route::get('/', [TableController::class, 'index']);
        Route::post('/', [TableController::class, 'store']);
        Route::get('/status', [TableController::class, 'status']);
        Route::get('/available', [TableController::class, 'available']);
        Route::get('/time-slots', [TableController::class, 'timeSlots']);
        Route::get('/{id}', [TableController::class, 'show']);
        Route::put('/{id}', [TableController::class, 'update']);
        Route::delete('/{id}', [TableController::class, 'destroy']);
        
        // Actions
        Route::post('/{id}/status', [TableController::class, 'updateStatus']);
        Route::post('/{id}/clean', [TableController::class, 'markCleaning']);
        Route::post('/{id}/ready', [TableController::class, 'markReady']);
    });

    // ==========================================
    // WAITING LIST
    // ==========================================
    
    Route::prefix('waiting-list')->group(function () {
        Route::get('/', [WaitingListController::class, 'index']);
        Route::post('/', [WaitingListController::class, 'store']);
        Route::get('/status', [WaitingListController::class, 'status']);
        Route::get('/{id}', [WaitingListController::class, 'show']);
        
        // Actions
        Route::post('/{id}/ready', [WaitingListController::class, 'ready']);
        Route::post('/{id}/seat', [WaitingListController::class, 'seat']);
        Route::post('/{id}/remove', [WaitingListController::class, 'remove']);
        Route::post('/{id}/notify', [WaitingListController::class, 'notify']);
    });

    // ==========================================
    // FLOOR PLANS
    // ==========================================
    
    Route::prefix('floor-plans')->group(function () {
        Route::get('/', [FloorPlanController::class, 'index']);
        Route::post('/', [FloorPlanController::class, 'store']);
        Route::get('/{id}', [FloorPlanController::class, 'show']);
        Route::put('/{id}', [FloorPlanController::class, 'update']);
        Route::delete('/{id}', [FloorPlanController::class, 'destroy']);
        Route::get('/{id}/export', [FloorPlanController::class, 'export']);
    });

    // ==========================================
    // TABLE AREAS
    // ==========================================
    
    Route::prefix('table-areas')->group(function () {
        Route::get('/', [TableAreaController::class, 'index']);
        Route::post('/', [TableAreaController::class, 'store']);
        Route::get('/{id}', [TableAreaController::class, 'show']);
        Route::put('/{id}', [TableAreaController::class, 'update']);
        Route::delete('/{id}', [TableAreaController::class, 'destroy']);
    });
});

// ==========================================
// PUBLIC ROUTES (for online booking)
// ==========================================

Route::prefix('public')->group(function () {
    Route::get('/availability', [ReservationController::class, 'checkAvailability']);
    Route::get('/time-slots', [TableController::class, 'timeSlots']);
    Route::post('/reservations', [ReservationController::class, 'publicStore']);
});
