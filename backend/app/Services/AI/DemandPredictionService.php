<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\DemandPrediction;
use App\Models\Product;

class DemandPredictionService extends AIService
{
    /**
     * Predict demand for all products
     */
    public function predictDemand(string $tenantId, int $daysAhead = 7): array
    {
        $products = Product::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        $predictions = [];

        foreach ($products as $product) {
            $productPredictions = $this->predictProductDemand($tenantId, $product->id, $daysAhead);
            $predictions[$product->id] = $productPredictions;
        }

        return $predictions;
    }

    /**
     * Predict demand for specific product
     */
    public function predictProductDemand(string $tenantId, string $productId, int $daysAhead = 7): array
    {
        $predictions = [];
        $startDate = Carbon::tomorrow();

        // Get historical sales data
        $historicalData = $this->getProductHistory($tenantId, $productId);

        for ($i = 0; $i < $daysAhead; $i++) {
            $predictionDate = $startDate->copy()->addDays($i);
            
            $prediction = $this->calculateDemand($historicalData, $predictionDate);
            
            DemandPrediction::updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'product_id' => $productId,
                    'prediction_date' => $predictionDate,
                ],
                [
                    'model_id' => null, // Using statistical model
                    'predicted_quantity' => $prediction['quantity'],
                    'confidence_score' => $prediction['confidence'],
                    'factors' => $prediction['factors'],
                ]
            );

            $predictions[] = [
                'date' => $predictionDate->toDateString(),
                'quantity' => $prediction['quantity'],
                'confidence' => $prediction['confidence'],
            ];
        }

        return $predictions;
    }

    /**
     * Get product sales history
     */
    protected function getProductHistory(string $tenantId, string $productId): array
    {
        return DB::table('order_items as oi')
            ->join('orders as o', 'oi.order_id', '=', 'o.id')
            ->where('o.tenant_id', $tenantId)
            ->where('oi.product_id', $productId)
            ->where('o.created_at', '>=', Carbon::now()->subDays(90))
            ->selectRaw('
                DATE(o.created_at) as date,
                SUM(oi.quantity) as quantity,
                DAYOFWEEK(o.created_at) as day_of_week
            ')
            ->groupBy('date', 'day_of_week')
            ->orderBy('date')
            ->get()
            ->toArray();
    }

    /**
     * Calculate demand using time series analysis
     */
    protected function calculateDemand(array $history, Carbon $date): array
    {
        if (empty($history)) {
            return [
                'quantity' => 0,
                'confidence' => 0,
                'factors' => ['insufficient_data' => true],
            ];
        }

        // Get same day of week average
        $dayOfWeek = $date->dayOfWeek + 1; // MySQL DAYOFWEEK
        $sameDayData = array_filter($history, fn($d) => $d->day_of_week == $dayOfWeek);

        if (empty($sameDayData)) {
            $avgQuantity = array_sum(array_column($history, 'quantity')) / count($history);
        } else {
            $avgQuantity = array_sum(array_column($sameDayData, 'quantity')) / count($sameDayData);
        }

        // Apply trend
        $trend = $this->calculateTrend($history);
        $trendAdjusted = $avgQuantity * (1 + ($trend / 100));

        // Apply seasonality
        $seasonality = $this->getSeasonalityFactor($date);
        $finalQuantity = round($trendAdjusted * $seasonality);

        return [
            'quantity' => max(0, $finalQuantity),
            'confidence' => $this->calculateConfidence(count($history)),
            'factors' => [
                'average' => round($avgQuantity, 2),
                'trend' => round($trend, 2),
                'seasonality' => $seasonality,
                'data_points' => count($history),
            ],
        ];
    }

    /**
     * Calculate trend from historical data
     */
    protected function calculateTrend(array $data): float
    {
        if (count($data) < 14) return 0;

        $recent = array_slice($data, -7);
        $older = array_slice($data, 0, 7);

        $recentAvg = array_sum(array_column($recent, 'quantity')) / count($recent);
        $olderAvg = array_sum(array_column($older, 'quantity')) / count($older);

        if ($olderAvg == 0) return 0;

        return (($recentAvg - $olderAvg) / $olderAvg) * 100;
    }

    /**
     * Get seasonality factor
     */
    protected function getSeasonalityFactor(Carbon $date): float
    {
        // Iraqi market: Higher demand during Ramadan and weekends
        if ($date->isWeekend()) {
            return 1.3;
        }

        if ($date->dayOfWeek == 4) { // Thursday
            return 1.2;
        }

        // Check for Ramadan (approximate)
        if (in_array($date->month, [3, 4])) {
            return 1.5;
        }

        return 1.0;
    }

    /**
     * Calculate confidence based on data availability
     */
    protected function calculateConfidence(int $dataPoints): float
    {
        if ($dataPoints >= 60) return 95;
        if ($dataPoints >= 30) return 85;
        if ($dataPoints >= 14) return 75;
        if ($dataPoints >= 7) return 65;
        return 50;
    }

    /**
     * Get low stock products that need reordering
     */
    public function getLowStockPredictions(string $tenantId): array
    {
        $lowStockProducts = DB::table('inventory as i')
            ->join('products as p', 'i.product_id', '=', 'p.id')
            ->where('i.tenant_id', $tenantId)
            ->whereRaw('i.current_quantity <= i.min_quantity * 1.5') // 50% buffer
            ->select('p.id', 'p.name', 'i.current_quantity', 'i.min_quantity')
            ->get();

        $predictions = [];

        foreach ($lowStockProducts as $product) {
            $demand = $this->predictProductDemand($tenantId, $product->id, 7);
            
            $totalDemand = array_sum(array_column($demand, 'quantity'));
            $daysUntilStockout = $product->current_quantity > 0
                ? round($product->current_quantity / ($totalDemand / 7), 1)
                : 0;

            $predictions[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'current_quantity' => $product->current_quantity,
                'predicted_7day_demand' => $totalDemand,
                'days_until_stockout' => $daysUntilStockout,
                'urgency' => $daysUntilStockout < 3 ? 'high' : ($daysUntilStockout < 7 ? 'medium' : 'low'),
            ];
        }

        return $predictions;
    }
}
