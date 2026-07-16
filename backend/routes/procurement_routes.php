<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\RFQController;
use App\Http\Controllers\Api\ProcurementController;

/*
|--------------------------------------------------------------------------
| Procurement API Routes
|--------------------------------------------------------------------------
|
| Complete procurement management system routes
| Include this file in routes/api.php
|
*/

Route::prefix('procurement')->middleware(['auth:sanctum'])->group(function () {
    
    // ============================================
    // SUPPLIERS
    // ============================================
    
    Route::prefix('suppliers')->group(function () {
        Route::get('/', [SupplierController::class, 'index']);
        Route::post('/', [SupplierController::class, 'store']);
        Route::get('/top', [SupplierController::class, 'top']);
        Route::get('/{id}', [SupplierController::class, 'show']);
        Route::put('/{id}', [SupplierController::class, 'update']);
        Route::delete('/{id}', [SupplierController::class, 'destroy']);
        
        // Supplier Actions
        Route::post('/{id}/evaluate', [SupplierController::class, 'evaluate']);
        Route::post('/{id}/blacklist', [SupplierController::class, 'blacklist']);
        Route::post('/{id}/activate', [SupplierController::class, 'activate']);
    });

    // ============================================
    // RFQ (Request for Quotations)
    // ============================================
    
    Route::prefix('rfqs')->group(function () {
        Route::get('/', [RFQController::class, 'index']);
        Route::post('/', [RFQController::class, 'store']);
        Route::get('/{id}', [RFQController::class, 'show']);
        
        // RFQ Actions
        Route::post('/{id}/issue', [RFQController::class, 'issue']);
        Route::post('/{id}/quotations', [RFQController::class, 'submitQuotation']);
        Route::get('/{id}/compare', [RFQController::class, 'compare']);
        Route::post('/{id}/open', [RFQController::class, 'open']);
        Route::post('/{id}/award', [RFQController::class, 'award']);
        Route::post('/{id}/cancel', [RFQController::class, 'cancel']);
    });

    // ============================================
    // PURCHASE REQUESTS
    // ============================================
    
    Route::prefix('purchase-requests')->group(function () {
        Route::post('/', [ProcurementController::class, 'createPR']);
        Route::post('/{id}/approve', [ProcurementController::class, 'approvePR']);
        Route::post('/{id}/convert-to-po', [ProcurementController::class, 'convertPRtoPO']);
    });

    // ============================================
    // PURCHASE ORDERS
    // ============================================
    
    Route::prefix('purchase-orders')->group(function () {
        Route::post('/', [ProcurementController::class, 'createPO']);
        Route::post('/{id}/approve', [ProcurementController::class, 'approvePO']);
        Route::post('/{id}/send', [ProcurementController::class, 'sendPO']);
        
        // Goods Receipt (Receiving)
        Route::post('/{id}/goods-receipts', [ProcurementController::class, 'createGRN']);
    });

    // ============================================
    // GOODS RECEIPTS (Inspection & Receiving)
    // ============================================
    
    Route::prefix('goods-receipts')->group(function () {
        Route::post('/{id}/complete-inspection', [ProcurementController::class, 'completeInspection']);
    });

    // ============================================
    // DASHBOARD
    // ============================================
    
    Route::get('/dashboard', [ProcurementController::class, 'dashboard']);
});

/*
|--------------------------------------------------------------------------
| API Endpoint Summary
|--------------------------------------------------------------------------
|
| Suppliers:
| - GET    /api/procurement/suppliers
| - POST   /api/procurement/suppliers
| - GET    /api/procurement/suppliers/top
| - GET    /api/procurement/suppliers/{id}
| - PUT    /api/procurement/suppliers/{id}
| - DELETE /api/procurement/suppliers/{id}
| - POST   /api/procurement/suppliers/{id}/evaluate
| - POST   /api/procurement/suppliers/{id}/blacklist
| - POST   /api/procurement/suppliers/{id}/activate
|
| RFQs:
| - GET    /api/procurement/rfqs
| - POST   /api/procurement/rfqs
| - GET    /api/procurement/rfqs/{id}
| - POST   /api/procurement/rfqs/{id}/issue
| - POST   /api/procurement/rfqs/{id}/quotations
| - GET    /api/procurement/rfqs/{id}/compare
| - POST   /api/procurement/rfqs/{id}/open
| - POST   /api/procurement/rfqs/{id}/award
| - POST   /api/procurement/rfqs/{id}/cancel
|
| Purchase Requests:
| - POST   /api/procurement/purchase-requests
| - POST   /api/procurement/purchase-requests/{id}/approve
| - POST   /api/procurement/purchase-requests/{id}/convert-to-po
|
| Purchase Orders:
| - POST   /api/procurement/purchase-orders
| - POST   /api/procurement/purchase-orders/{id}/approve
| - POST   /api/procurement/purchase-orders/{id}/send
| - POST   /api/procurement/purchase-orders/{id}/goods-receipts
|
| Goods Receipts:
| - POST   /api/procurement/goods-receipts/{id}/complete-inspection
|
| Dashboard:
| - GET    /api/procurement/dashboard
|
*/
