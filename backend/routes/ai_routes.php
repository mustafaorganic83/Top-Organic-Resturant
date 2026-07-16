<?php

use App\Http\Controllers\Api\AIController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| AI Features API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->prefix('ai')->group(function () {
    
    // Sales Forecast
    Route::get('/forecast/sales', [AIController::class, 'salesForecast']);
    
    // Demand Prediction
    Route::get('/prediction/demand', [AIController::class, 'demandPrediction']);
    Route::get('/prediction/low-stock', [AIController::class, 'lowStockPredictions']);
    
    // Purchase Recommendations
    Route::get('/recommendations/purchase', [AIController::class, 'purchaseRecommendations']);
    Route::post('/recommendations/purchase/{id}/accept', [AIController::class, 'acceptRecommendation']);
    Route::post('/recommendations/purchase/{id}/reject', [AIController::class, 'rejectRecommendation']);
    
    // AI Chat Assistant
    Route::post('/chat/start', [AIController::class, 'chatStart']);
    Route::post('/chat/message', [AIController::class, 'chatMessage']);
    Route::post('/chat/end', [AIController::class, 'chatEnd']);
    
    // Executive AI Dashboard
    Route::get('/dashboard/executive', [AIController::class, 'executiveDashboard']);
    
    // Natural Language Search
    Route::post('/search', [AIController::class, 'naturalLanguageSearch']);
    
    // AI Insights
    Route::get('/insights/sales', [AIController::class, 'salesInsights']);
    Route::get('/insights/customer', [AIController::class, 'customerInsights']);
    Route::get('/insights/waste', [AIController::class, 'wasteInsights']);
});
