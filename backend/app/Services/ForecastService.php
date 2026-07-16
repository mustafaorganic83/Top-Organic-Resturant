<?php

namespace App\Services;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ForecastService
{
    public function forecast(?int $restaurantId, ?int $branchId, int $history = 30, int $horizon = 7, int $window = 7): array
    {
        $history = max($window + 1, $history);
        $horizon = max(1, min(60, $horizon));
        $window = max(2, min($history, $window));

        $from = CarbonImmutable::now()->subDays($history - 1)->startOfDay();
        $to = CarbonImmutable::now()->endOfDay();

        $rows = $this->dailySeries($restaurantId, $branchId, $from, $to);
        $byDay = $rows->keyBy('day');

        $history_series = [];
        for ($i = 0; $i < $history; $i++) {
            $day = $from->addDays($i)->format('Y-m-d');
            $row = $byDay->get($day);
            $history_series[] = [
                'day' => $day,
                'revenue' => (float) ($row->revenue ?? 0),
                'orders' => (int) ($row->orders ?? 0),
            ];
        }

        $revenues = array_column($history_series, 'revenue');
        $orders = array_column($history_series, 'orders');

        $trend = $this->linearTrend($revenues);
        $movingAvg = $this->movingAverage($revenues, $window);
        $orderTrend = $this->linearTrend($orders);
        $orderMA = $this->movingAverage($orders, $window);

        $forecast = [];
        $baseDay = CarbonImmutable::now()->startOfDay();
        for ($i = 1; $i <= $horizon; $i++) {
            $idx = count($revenues) - 1 + $i;
            $rev = max(0, 0.6 * $trend['predict']($idx) + 0.4 * $movingAvg);
            $ord = max(0, 0.6 * $orderTrend['predict']($idx) + 0.4 * $orderMA);
            $forecast[] = [
                'day' => $baseDay->addDays($i)->format('Y-m-d'),
                'revenue' => round($rev, 2),
                'orders' => (int) round($ord),
            ];
        }

        $historyRevenue = array_sum($revenues);
        $forecastRevenue = array_sum(array_column($forecast, 'revenue'));

        return [
            'meta' => [
                'restaurant_id' => $restaurantId,
                'branch_id' => $branchId,
                'history_days' => $history,
                'horizon_days' => $horizon,
                'window' => $window,
                'method' => 'linear_trend+moving_average',
            ],
            'summary' => [
                'history_revenue' => round($historyRevenue, 2),
                'forecast_revenue' => round($forecastRevenue, 2),
                'avg_daily_history' => round($historyRevenue / max(1, count($revenues)), 2),
                'avg_daily_forecast' => round($forecastRevenue / max(1, count($forecast)), 2),
                'trend_slope' => round($trend['slope'], 4),
                'trend_direction' => $trend['slope'] > 0 ? 'up' : ($trend['slope'] < 0 ? 'down' : 'flat'),
            ],
            'history' => $history_series,
            'forecast' => $forecast,
        ];
    }

    protected function dailySeries(?int $restaurantId, ?int $branchId, CarbonImmutable $from, CarbonImmutable $to)
    {
        $driver = DB::connection()->getDriverName();
        $dayExpr = match ($driver) {
            'pgsql' => "to_char(created_at, 'YYYY-MM-DD')",
            'mysql', 'mariadb' => "DATE_FORMAT(created_at, '%Y-%m-%d')",
            default => "strftime('%Y-%m-%d', created_at)",
        };

        $query = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->where('status', '!=', Order::STATUS_CANCELLED);
        if ($restaurantId) $query->where('restaurant_id', $restaurantId);
        if ($branchId) $query->where('branch_id', $branchId);

        return $query->select(
            DB::raw("$dayExpr as day"),
            DB::raw('count(*) as orders'),
            DB::raw('sum(total) as revenue'),
        )->groupBy(DB::raw($dayExpr))->orderBy(DB::raw($dayExpr))->get();
    }

    protected function linearTrend(array $values): array
    {
        $n = count($values);
        if ($n < 2) {
            $constant = $n === 1 ? (float) $values[0] : 0.0;
            return ['slope' => 0.0, 'intercept' => $constant, 'predict' => fn($x) => $constant];
        }
        $sumX = $sumY = $sumXY = $sumX2 = 0;
        foreach ($values as $i => $y) {
            $sumX += $i;
            $sumY += $y;
            $sumXY += $i * $y;
            $sumX2 += $i * $i;
        }
        $denom = ($n * $sumX2 - $sumX * $sumX) ?: 1;
        $slope = ($n * $sumXY - $sumX * $sumY) / $denom;
        $intercept = ($sumY - $slope * $sumX) / $n;
        return [
            'slope' => $slope,
            'intercept' => $intercept,
            'predict' => fn($x) => $slope * $x + $intercept,
        ];
    }

    protected function movingAverage(array $values, int $window): float
    {
        $slice = array_slice($values, -$window);
        if (empty($slice)) return 0.0;
        return array_sum($slice) / count($slice);
    }
}
