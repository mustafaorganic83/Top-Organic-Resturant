<?php

use App\Http\Controllers\Api\AIController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\HR\AttendanceController;
use App\Http\Controllers\Api\HR\EmployeeController;
use App\Http\Controllers\Api\HR\LeaveRequestController;
use App\Http\Controllers\Api\HR\SalaryController;
use App\Http\Controllers\Api\HR\ShiftController;
use App\Http\Controllers\Api\IntegrationsController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\KitchenController;
use App\Http\Controllers\Api\LoyaltyController;
use App\Http\Controllers\Api\MenuCategoryController;
use App\Http\Controllers\Api\MenuItemController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentGatewayController;
use App\Http\Controllers\Api\PosController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RestaurantController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\TableController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WebhookController;
// New Professional Modules
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

Route::prefix('webhooks')->group(function () {
    Route::get('/whatsapp', [WebhookController::class, 'whatsappVerify']);
    Route::post('/whatsapp', [WebhookController::class, 'whatsappInbound']);
    Route::post('/payments/{provider}', [WebhookController::class, 'payment']);
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::patch('/me', [AuthController::class, 'updateProfile']);
    Route::post('/me/password', [AuthController::class, 'changePassword']);

    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/dashboard/sales-chart', [DashboardController::class, 'salesChart']);
    Route::get('/dashboard/top-items', [DashboardController::class, 'topItems']);

    Route::apiResource('restaurants', RestaurantController::class);
    Route::apiResource('branches', BranchController::class);
    Route::apiResource('users', UserController::class);

    Route::apiResource('menu-categories', MenuCategoryController::class);
    Route::apiResource('menu-items', MenuItemController::class);
    Route::post('menu-items/{menuItem}/toggle', [MenuItemController::class, 'toggleAvailability']);

    Route::apiResource('tables', TableController::class);
    Route::patch('tables/{table}/status', [TableController::class, 'updateStatus']);

    Route::apiResource('orders', OrderController::class);
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus']);
    Route::post('orders/{order}/payments', [OrderController::class, 'addPayment']);
    Route::post('orders/{order}/items', [OrderController::class, 'addItems']);
    Route::delete('orders/{order}/items/{item}', [OrderController::class, 'removeItem']);

    Route::prefix('pos')->group(function () {
        Route::get('/menu', [PosController::class, 'menu']);
        Route::get('/quick-actions', [PosController::class, 'quickActions']);
    });

    Route::prefix('kitchen')->group(function () {
        Route::get('/orders', [KitchenController::class, 'orders']);
        Route::patch('/items/{item}/start', [KitchenController::class, 'startItem']);
        Route::patch('/items/{item}/ready', [KitchenController::class, 'readyItem']);
        Route::get('/stations', [KitchenController::class, 'stations']);
    });

    Route::apiResource('customers', CustomerController::class);

    Route::apiResource('suppliers', SupplierController::class);

    Route::prefix('inventory')->group(function () {
        Route::get('/items', [InventoryController::class, 'items']);
        Route::post('/items', [InventoryController::class, 'storeItem']);
        Route::patch('/items/{item}', [InventoryController::class, 'updateItem']);
        Route::delete('/items/{item}', [InventoryController::class, 'destroyItem']);
        Route::get('/stock', [InventoryController::class, 'stock']);
        Route::post('/adjust', [InventoryController::class, 'adjust']);
        Route::get('/movements', [InventoryController::class, 'movements']);
        Route::get('/low-stock', [InventoryController::class, 'lowStock']);
    });

    Route::prefix('hr')->group(function () {
        Route::apiResource('employees', EmployeeController::class);
        Route::apiResource('shifts', ShiftController::class)->except(['show']);
        Route::get('schedule', [ShiftController::class, 'schedule']);
        Route::post('schedule', [ShiftController::class, 'assign']);
        Route::delete('schedule/{assignment}', [ShiftController::class, 'unassign']);

        Route::get('attendance', [AttendanceController::class, 'index']);
        Route::post('attendance/check-in', [AttendanceController::class, 'checkIn']);
        Route::post('attendance/check-out', [AttendanceController::class, 'checkOut']);
        Route::get('attendance/summary', [AttendanceController::class, 'summary']);

        Route::get('leaves', [LeaveRequestController::class, 'index']);
        Route::post('leaves', [LeaveRequestController::class, 'store']);
        Route::post('leaves/{leaveRequest}/approve', [LeaveRequestController::class, 'approve']);
        Route::post('leaves/{leaveRequest}/reject', [LeaveRequestController::class, 'reject']);
        Route::delete('leaves/{leaveRequest}', [LeaveRequestController::class, 'destroy']);

        Route::get('salaries', [SalaryController::class, 'index']);
        Route::post('salaries/generate', [SalaryController::class, 'generate']);
        Route::post('salaries/generate-batch', [SalaryController::class, 'generateBatch']);
        Route::post('salaries/{salary}/approve', [SalaryController::class, 'approve']);
        Route::post('salaries/{salary}/pay', [SalaryController::class, 'markPaid']);
        Route::delete('salaries/{salary}', [SalaryController::class, 'destroy']);
    });

    Route::prefix('reports')->group(function () {
        Route::get('/sales', [ReportController::class, 'sales']);
        Route::get('/products', [ReportController::class, 'products']);
        Route::get('/payments', [ReportController::class, 'payments']);
        Route::get('/staff', [ReportController::class, 'staff']);
    });

    Route::prefix('ai')->group(function () {
        Route::get('/forecast', [AIController::class, 'salesForecast']);
    });

    Route::prefix('loyalty')->group(function () {
        Route::get('/', [LoyaltyController::class, 'index']);
        Route::put('/settings', [LoyaltyController::class, 'updateSettings']);
        Route::post('/tiers', [LoyaltyController::class, 'storeTier']);
        Route::put('/tiers/{tier}', [LoyaltyController::class, 'updateTier']);
        Route::delete('/tiers/{tier}', [LoyaltyController::class, 'destroyTier']);
        Route::post('/customers/{customer}/adjust', [LoyaltyController::class, 'adjust']);
        Route::get('/transactions', [LoyaltyController::class, 'transactions']);
    });

    Route::prefix('integrations')->group(function () {
        Route::get('/', [IntegrationsController::class, 'index']);
        Route::put('/{channel}', [IntegrationsController::class, 'update']);
        Route::post('/{channel}/test', [IntegrationsController::class, 'test']);
        Route::get('/logs', [IntegrationsController::class, 'logs']);
    });

    Route::prefix('payments')->group(function () {
        Route::get('/intents', [PaymentGatewayController::class, 'index']);
        Route::get('/intents/{paymentIntent}', [PaymentGatewayController::class, 'show']);
        Route::post('/orders/{order}/checkout', [PaymentGatewayController::class, 'checkout']);
    });

    // ========================================
    // PROFESSIONAL MODULES - NEW ROUTES
    // ========================================

    // Recipes Management
    Route::prefix('recipes')->group(function () {
        Route::get('/', [RecipeController::class, 'index']);
        Route::post('/', [RecipeController::class, 'store']);
        Route::get('/{recipe}', [RecipeController::class, 'show']);
        Route::put('/{recipe}', [RecipeController::class, 'update']);
        Route::delete('/{recipe}', [RecipeController::class, 'destroy']);
        Route::post('/{recipe}/calculate-cost', [RecipeController::class, 'calculateCost']);
    });

    // Reservations Management
    Route::prefix('reservations')->group(function () {
        Route::get('/', [ReservationController::class, 'index']);
        Route::post('/', [ReservationController::class, 'store']);
        Route::get('/{reservation}', [ReservationController::class, 'show']);
        Route::put('/{reservation}', [ReservationController::class, 'update']);
        Route::post('/{reservation}/confirm', [ReservationController::class, 'confirm']);
        Route::post('/{reservation}/cancel', [ReservationController::class, 'cancel']);
        Route::post('/{reservation}/seat', [ReservationController::class, 'seat']);
    });
});
