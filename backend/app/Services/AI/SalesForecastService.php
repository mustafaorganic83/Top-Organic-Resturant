<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\SalesForecast;
use App\Models\MLModel;

class SalesForecastService extends AIService
{
    /**
     * Generate sales forecast for upcoming days
     */
    public function generateForecast(string $tenantId, int $daysAhead = 7): array
    {
        $model = $this->getActiveModel($tenantId, 'sales_forecast');

        if (!$model) {
            // Use simple time series if no trained model
            return $this->simpleTimeSeriesForecast($tenantId, $daysAhead);
        }

        $forecasts = [];
        $startDate = Carbon::tomorrow();

        for ($i = 0; $i < $daysAhead; $i++) {
            $forecastDate = $startDate->copy()->addDays($i);
            
            $prediction = $this->predictSalesForDate($tenantId, $forecastDate, $model);
            
            $forecast = SalesForecast::updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'forecast_date' => $forecastDate,
                ],
                [
                    'model_id' => $model->id,
                    'predicted_revenue' => $prediction['revenue'],
                    'predicted_orders' => $prediction['orders'],
                    'confidence_score' => $prediction['confidence'],
                    'breakdown_by_hour' => $prediction['hourly_breakdown'],
                ]
            );

            $forecasts[] = $forecast;
        }

        return $forecasts;
    }

    /**
     * Predict sales for specific date
     */
    protected function predictSalesForDate(string $tenantId, Carbon $date, MLModel $model): array
    {
        // Get historical data for pattern recognition
        $historicalData = $this->getHistoricalData($tenantId, $date);
        
        // Extract features
        $features = $this->extractFeatures($date, $historicalData);
        
        // Use AI to predict
        if ($model->algorithm === 'neural_network') {
            return $this->neuralNetworkPredict($features, $model);
        }

        // Fallback to statistical method
        return $this->statisticalPredict($features, $historicalData);
    }

    /**
     * Simple time series forecast (fallback)
     */
    protected function simpleTimeSeriesForecast(string $tenantId, int $daysAhead): array
    {
        $forecasts = [];
        $startDate = Carbon::tomorrow();

        // Get last 30 days average
        $avgData = DB::table('orders')
            ->where('tenant_id', $tenantId)
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->selectRaw('
                AVG(total_amount) as avg_revenue,
                COUNT(*) / 30 as avg_orders_per_day
            ')
            ->first();

        for ($i = 0; $i < $daysAhead; $i++) {
            $forecastDate = $startDate->copy()->addDays($i);
            
            // Apply day of week multiplier
            $dayMultiplier = $this->getDayMultiplier($forecastDate);
            
            $forecasts[] = [
                'date' => $forecastDate->toDateString(),
                'predicted_revenue' => round($avgData->avg_revenue * $avgData->avg_orders_per_day * $dayMultiplier, 2),
                'predicted_orders' => round($avgData->avg_orders_per_day * $dayMultiplier),
                'confidence_score' => 65, // Lower confidence for simple method
                'method' => 'simple_time_series',
            ];
        }

        return $forecasts;
    }

    /**
     * Get historical sales data
     */
    protected function getHistoricalData(string $tenantId, Carbon $date): array
    {
        // Get same day of week for last 4 weeks
        $dayOfWeek = $date->dayOfWeek;
        
        return DB::table('orders')
            ->where('tenant_id', $tenantId)
            ->whereRaw('DAYOFWEEK(created_at) = ?', [$dayOfWeek + 1])
            ->where('created_at', '>=', Carbon::now()->subWeeks(4))
            ->selectRaw('
                DATE(created_at) as date,
                SUM(total_amount) as revenue,
                COUNT(*) as orders,
                HOUR(created_at) as hour
            ')
            ->groupBy('date', 'hour')
            ->get()
            ->toArray();
    }

    /**
     * Extract features for ML model
     */
    protected function extractFeatures(Carbon $date, array $historicalData): array
    {
        return [
            'day_of_week' => $date->dayOfWeek,
            'day_of_month' => $date->day,
            'month' => $date->month,
            'is_weekend' => $date->isWeekend() ? 1 : 0,
            'is_holiday' => $this->isHoliday($date) ? 1 : 0,
            'avg_last_4_weeks' => $this->calculateAverage($historicalData, 'revenue'),
            'trend' => $this->calculateTrend($historicalData),
            'seasonality_factor' => $this->getSeasonalityFactor($date),
        ];
    }

    /**
     * Neural network prediction (simplified)
     */
    protected function neuralNetworkPredict(array $features, MLModel $model): array
    {
        // In production, this would call actual ML model
        // For now, use weighted features
        
        $baseRevenue = $features['avg_last_4_weeks'];
        $trendAdjustment = 1 + ($features['trend'] / 100);
        $seasonalAdjustment = $features['seasonality_factor'];
        
        $predictedRevenue = $baseRevenue * $trendAdjustment * $seasonalAdjustment;
        
        return [
            'revenue' => round($predictedRevenue, 2),
            'orders' => round($predictedRevenue / 55000, 0), // Avg order value ~55k IQD
            'confidence' => min(95, $model->accuracy ?? 85),
            'hourly_breakdown' => $this->generateHourlyBreakdown($predictedRevenue),
        ];
    }

    /**
     * Statistical prediction
     */
    protected function statisticalPredict(array $features, array $historicalData): array
    {
        $avgRevenue = $this->calculateAverage($historicalData, 'revenue');
        
        return [
            'revenue' => round($avgRevenue, 2),
            'orders' => round($avgRevenue / 55000, 0),
            'confidence' => 75,
            'hourly_breakdown' => $this->generateHourlyBreakdown($avgRevenue),
        ];
    }

    /**
     * Helper functions
     */
    protected function getDayMultiplier(Carbon $date): float
    {
        $multipliers = [
            0 => 0.8,  // Sunday
            1 => 0.9,  // Monday
            2 => 0.95, // Tuesday
            3 => 1.0,  // Wednesday
            4 => 1.15, // Thursday (popular in Iraq)
            5 => 1.3,  // Friday (weekend)
            6 => 1.2,  // Saturday (weekend)
        ];

        return $multipliers[$date->dayOfWeek] ?? 1.0;
    }

    protected function isHoliday(Carbon $date): bool
    {
        // TODO: Integrate with Iraqi holidays calendar
        return false;
    }

    protected function calculateAverage(array $data, string $field): float
    {
        if (empty($data)) return 0;
        
        $sum = array_sum(array_column($data, $field));
        return $sum / count($data);
    }

    protected function calculateTrend(array $data): float
    {
        // Simple trend calculation
        if (count($data) < 2) return 0;
        
        $recent = array_slice($data, -7);
        $older = array_slice($data, 0, 7);
        
        $recentAvg = $this->calculateAverage($recent, 'revenue');
        $olderAvg = $this->calculateAverage($older, 'revenue');
        
        if ($olderAvg == 0) return 0;
        
        return (($recentAvg - $olderAvg) / $olderAvg) * 100;
    }

    protected function getSeasonalityFactor(Carbon $date): float
    {
        // Ramadan and Eid adjustments for Iraqi market
        $month = $date->month;
        
        // Higher in Ramadan/Eid months (approximate)
        if (in_array($month, [3, 4, 7])) {
            return 1.4;
        }
        
        return 1.0;
    }

    protected function generateHourlyBreakdown(float $totalRevenue): array
    {
        $distribution = [
            '11' => 0.05, '12' => 0.10, '13' => 0.15, '14' => 0.10,
            '15' => 0.05, '16' => 0.05, '17' => 0.05, '18' => 0.10,
            '19' => 0.15, '20' => 0.12, '21' => 0.06, '22' => 0.02,
        ];

        $breakdown = [];
        foreach ($distribution as $hour => $percentage) {
            $breakdown[$hour] = round($totalRevenue * $percentage, 2);
        }

        return $breakdown;
    }
}
