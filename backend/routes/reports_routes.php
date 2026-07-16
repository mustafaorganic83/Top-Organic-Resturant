<?php

use App\Http\Controllers\Api\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Reports API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->prefix('reports')->group(function () {
    
    // Executive Dashboard
    Route::get('/executive', [ReportController::class, 'executive']);
    Route::get('/executive/export', [ReportController::class, 'exportExecutiveDashboard']);
    
    // Sales Reports
    Route::get('/sales', [ReportController::class, 'sales']);
    Route::get('/sales/export', [ReportController::class, 'exportSalesReport']);
    Route::get('/sales/by-product', [ReportController::class, 'salesByProduct']);
    Route::get('/sales/by-category', [ReportController::class, 'salesByCategory']);
    Route::get('/sales/by-branch', [ReportController::class, 'salesByBranch']);
    Route::get('/sales/by-payment-method', [ReportController::class, 'salesByPaymentMethod']);
    
    // Inventory Reports
    Route::get('/inventory', [ReportController::class, 'inventory']);
    Route::get('/inventory/export', [ReportController::class, 'exportInventoryReport']);
    Route::get('/inventory/low-stock', [ReportController::class, 'inventoryLowStock']);
    Route::get('/inventory/valuation', [ReportController::class, 'inventoryValuation']);
    Route::get('/inventory/movements', [ReportController::class, 'inventoryMovements']);
    
    // Kitchen Reports
    Route::get('/kitchen', [ReportController::class, 'kitchen']);
    Route::get('/kitchen/export', [ReportController::class, 'exportKitchenReport']);
    Route::get('/kitchen/performance', [ReportController::class, 'kitchenPerformance']);
    Route::get('/kitchen/efficiency', [ReportController::class, 'kitchenEfficiency']);
    
    // HR & Payroll Reports
    Route::get('/hr/attendance', [ReportController::class, 'hrAttendance']);
    Route::get('/hr/payroll', [ReportController::class, 'hrPayroll']);
    Route::get('/hr/leaves', [ReportController::class, 'hrLeaves']);
    Route::get('/hr/performance', [ReportController::class, 'hrPerformance']);
    
    // Accounting Reports
    Route::get('/accounting/trial-balance', [ReportController::class, 'trialBalance']);
    Route::get('/accounting/income-statement', [ReportController::class, 'incomeStatement']);
    Route::get('/accounting/balance-sheet', [ReportController::class, 'balanceSheet']);
    Route::get('/accounting/cash-flow', [ReportController::class, 'cashFlow']);
    
    // Purchasing Reports
    Route::get('/purchasing/orders', [ReportController::class, 'purchasingOrders']);
    Route::get('/purchasing/suppliers', [ReportController::class, 'purchasingSuppliers']);
    Route::get('/purchasing/analysis', [ReportController::class, 'purchasingAnalysis']);
    
    // Food Cost & Waste Reports
    Route::get('/food-cost', [ReportController::class, 'foodCost']);
    Route::get('/food-cost/export', [ReportController::class, 'exportFoodCost']);
    Route::get('/waste-tracking', [ReportController::class, 'wasteTracking']);
    
    // Reservation Reports
    Route::get('/reservations', [ReportController::class, 'reservations']);
    Route::get('/reservations/no-shows', [ReportController::class, 'reservationsNoShows']);
    Route::get('/reservations/turnover', [ReportController::class, 'reservationsTurnover']);
    
    // KPI Reports
    Route::get('/kpis', [ReportController::class, 'kpis']);
    Route::get('/kpis/{code}', [ReportController::class, 'kpiDetails']);
    
    // Power BI Exports
    Route::get('/powerbi/sales', [ReportController::class, 'powerBISales']);
    Route::get('/powerbi/inventory', [ReportController::class, 'powerBIInventory']);
    Route::get('/powerbi/kitchen', [ReportController::class, 'powerBIKitchen']);
    Route::get('/powerbi/hr', [ReportController::class, 'powerBIHR']);
    Route::get('/powerbi/accounting', [ReportController::class, 'powerBIAccounting']);
    
    // Custom Reports
    Route::get('/configurations', [ReportController::class, 'configurations']);
    Route::post('/configurations', [ReportController::class, 'createConfiguration']);
    Route::get('/saved', [ReportController::class, 'savedReports']);
    Route::post('/saved', [ReportController::class, 'saveReport']);
    Route::get('/saved/{id}', [ReportController::class, 'getSavedReport']);
    Route::delete('/saved/{id}', [ReportController::class, 'deleteSavedReport']);
    
    // Report Scheduling
    Route::get('/subscriptions', [ReportController::class, 'subscriptions']);
    Route::post('/subscriptions', [ReportController::class, 'createSubscription']);
    Route::put('/subscriptions/{id}', [ReportController::class, 'updateSubscription']);
    Route::delete('/subscriptions/{id}', [ReportController::class, 'deleteSubscription']);
    
    // Report History
    Route::get('/history', [ReportController::class, 'history']);
    Route::get('/history/{id}', [ReportController::class, 'getHistoryItem']);
});
