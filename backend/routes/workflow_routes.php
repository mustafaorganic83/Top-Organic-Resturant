<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\WorkflowController;

/*
|--------------------------------------------------------------------------
| Workflow Engine API Routes
|--------------------------------------------------------------------------
|
| Enterprise workflow engine routes with unlimited approval levels,
| conditional routing, multi-channel notifications, and digital signatures.
|
*/

Route::prefix('workflow')->middleware(['auth:sanctum'])->group(function () {
    
    // ============================================
    // TEMPLATES MANAGEMENT
    // ============================================
    
    Route::prefix('templates')->group(function () {
        Route::get('/', [WorkflowController::class, 'getTemplates']);
        Route::post('/', [WorkflowController::class, 'createTemplate']);
        Route::get('/{id}', [WorkflowController::class, 'getTemplate']);
        Route::put('/{id}', [WorkflowController::class, 'updateTemplate']);
        Route::delete('/{id}', [WorkflowController::class, 'deleteTemplate']);
        Route::post('/{id}/duplicate', [WorkflowController::class, 'duplicateTemplate']);
    });

    // ============================================
    // MY APPROVALS (User Actions)
    // ============================================
    
    Route::prefix('my-approvals')->group(function () {
        Route::get('/pending', [WorkflowController::class, 'getPendingApprovals']);
        Route::post('/{id}/approve', [WorkflowController::class, 'approve']);
        Route::post('/{id}/reject', [WorkflowController::class, 'reject']);
        Route::post('/{id}/delegate', [WorkflowController::class, 'delegate']);
    });

    // ============================================
    // WORKFLOW INSTANCES
    // ============================================
    
    Route::prefix('instances')->group(function () {
        Route::get('/{id}', [WorkflowController::class, 'getWorkflowStatus']);
        Route::post('/{id}/cancel', [WorkflowController::class, 'cancelWorkflow']);
        Route::get('/{id}/history', [WorkflowController::class, 'getHistory']);
    });

    // ============================================
    // DASHBOARD
    // ============================================
    
    Route::get('/dashboard', [WorkflowController::class, 'getDashboard']);
});

/*
|--------------------------------------------------------------------------
| Integration Example for Any Module
|--------------------------------------------------------------------------
|
| To add workflow to any model:
| 
| 1. Add HasWorkflow trait to your model:
|    use App\Traits\HasWorkflow;
|    class PurchaseRequest extends Model { use HasWorkflow; }
|
| 2. Submit for approval:
|    $purchaseRequest->submitForApproval();
|
| 3. Check status:
|    $purchaseRequest->isApproved();
|    $purchaseRequest->getApprovalProgress();
|
| 4. Cancel workflow:
|    $purchaseRequest->cancelWorkflow('Reason for cancellation');
|
*/

/*
|--------------------------------------------------------------------------
| Supported Modules (Extensible)
|--------------------------------------------------------------------------
|
| The workflow engine supports ANY module:
| - purchases (Purchase Requests, Purchase Orders)
| - expenses (Expense Claims)
| - discounts (Discount Approvals)
| - leaves (Leave Requests)
| - loans (Loan Applications)
| - assets (Asset Requests)
| - inventory (Inventory Adjustments)
| - production (Production Orders)
| - custom (Any future module)
|
| Just add the HasWorkflow trait and configure a template!
|
*/

/*
|--------------------------------------------------------------------------
| API Endpoints Summary
|--------------------------------------------------------------------------
|
| Templates:
| GET    /api/workflow/templates
| POST   /api/workflow/templates
| GET    /api/workflow/templates/{id}
| PUT    /api/workflow/templates/{id}
| DELETE /api/workflow/templates/{id}
| POST   /api/workflow/templates/{id}/duplicate
|
| My Approvals:
| GET    /api/workflow/my-approvals/pending
| POST   /api/workflow/my-approvals/{id}/approve
| POST   /api/workflow/my-approvals/{id}/reject
| POST   /api/workflow/my-approvals/{id}/delegate
|
| Instances:
| GET    /api/workflow/instances/{id}
| POST   /api/workflow/instances/{id}/cancel
| GET    /api/workflow/instances/{id}/history
|
| Dashboard:
| GET    /api/workflow/dashboard
|
*/
