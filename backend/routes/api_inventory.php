<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\PhysicalCountController;
use App\Http\Controllers\Api\WarehouseController;

/*
|--------------------------------------------------------------------------
| Inventory API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'tenant'])->prefix('inventory')->group(function () {
    
    // ==========================================
    // WAREHOUSES
    // ==========================================
    Route::prefix('warehouses')->group(function () {
        Route::get('/', [WarehouseController::class, 'index']);
        Route::post('/', [WarehouseController::class, 'store']);
        Route::get('/{id}', [WarehouseController::class, 'show']);
        Route::put('/{id}', [WarehouseController::class, 'update']);
        Route::delete('/{id}', [WarehouseController::class, 'destroy']);
        
        // Warehouse statistics
        Route::get('/{id}/stats', [WarehouseController::class, 'statistics']);
        Route::get('/{id}/low-stock', [WarehouseController::class, 'lowStockItems']);
        Route::get('/{id}/expiring-items', [WarehouseController::class, 'expiringItems']);
    });

    // ==========================================
    // STOCK LEVELS & MOVEMENTS
    // ==========================================
    Route::get('/stock', [InventoryController::class, 'getStockLevels']);
    Route::post('/stock/receive', [InventoryController::class, 'receiveStock']);
    Route::post('/stock/issue', [InventoryController::class, 'issueStock']);
    Route::post('/stock/adjust', [InventoryController::class, 'adjustStock']);
    
    // Batch management
    Route::get('/batches/warehouse/{warehouseId}/item/{itemId}', [InventoryController::class, 'getAvailableBatches']);
    Route::get('/batches/expiring', [InventoryController::class, 'getExpiringItems']);
    Route::get('/batches/alerts', [InventoryController::class, 'getExpiryAlerts']);

    // ==========================================
    // PHYSICAL COUNTS
    // ==========================================
    Route::prefix('counts')->group(function () {
        Route::get('/', [PhysicalCountController::class, 'index']);
        Route::post('/', [PhysicalCountController::class, 'store']);
        Route::get('/{id}', [PhysicalCountController::class, 'show']);
        Route::post('/{id}/record/{itemId}', [PhysicalCountController::class, 'recordCount']);
        Route::post('/{id}/complete', [PhysicalCountController::class, 'complete']);
        Route::post('/{id}/approve', [PhysicalCountController::class, 'approve']);
        Route::get('/{id}/variance-report', [PhysicalCountController::class, 'varianceReport']);
        
        // Cycle count helpers
        Route::get('/due/cycle', [PhysicalCountController::class, 'itemsDueCycleCount']);
    });

    // ==========================================
    // PURCHASE REQUESTS
    // ==========================================
    Route::get('/purchase-requests', [InventoryController::class, 'getPurchaseRequests']);
    Route::get('/purchase-requests/critical', [InventoryController::class, 'getCriticalLowStockItems']);

    // ==========================================
    // BARCODE & QR
    // ==========================================
    Route::post('/items/{id}/generate-barcode', [InventoryController::class, 'generateBarcode']);
    Route::get('/lookup/barcode/{barcode}', [InventoryController::class, 'lookupByBarcode']);

    // ==========================================
    // REPORTS
    // ==========================================
    Route::prefix('reports')->group(function () {
        Route::get('/stock-value', [InventoryController::class, 'stockValueReport']);
        Route::get('/movement-history', [InventoryController::class, 'movementHistoryReport']);
        Route::get('/consumption', [InventoryController::class, 'consumptionReport']);
        Route::get('/waste', [InventoryController::class, 'wasteReport']);
    });
});
