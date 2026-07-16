<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportingService
{
    /**
     * Get Executive Dashboard Summary
     */
    public function getExecutiveDashboard(string $tenantId, array $filters = []): array
    {
        $startDate = $filters['start_date'] ?? Carbon::now()->startOfMonth();
        $endDate = $filters['end_date'] ?? Carbon::now()->endOfMonth();
        $branchId = $filters['branch_id'] ?? null;

        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'kpis' => $this->getExecutiveKPIs($tenantId, $startDate, $endDate, $branchId),
            'sales_summary' => $this->getSalesSummary($tenantId, $startDate, $endDate, $branchId),
            'top_products' => $this->getTopProducts($tenantId, $startDate, $endDate, $branchId, 10),
            'revenue_trend' => $this->getRevenueTrend($tenantId, $startDate, $endDate, $branchId),
            'expense_breakdown' => $this->getExpenseBreakdown($tenantId, $startDate, $endDate, $branchId),
            'staff_performance' => $this->getStaffPerformance($tenantId, $startDate, $endDate, $branchId, 5),
        ];
    }

    /**
     * Get Executive KPIs
     */
    protected function getExecutiveKPIs(string $tenantId, $startDate, $endDate, $branchId = null): array
    {
        $query = DB::table('orders')
            ->where('tenant_id', $tenantId)
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $salesData = $query->selectRaw('
            COUNT(*) as total_orders,
            SUM(total_amount) as total_revenue,
            AVG(total_amount) as average_order_value,
            SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed_orders
        ')->first();

        // Calculate compared to previous period
        $previousStart = Carbon::parse($startDate)->subDays(Carbon::parse($endDate)->diffInDays($startDate));
        $previousEnd = Carbon::parse($startDate)->subDay();

        $previousQuery = DB::table('orders')
            ->where('tenant_id', $tenantId)
            ->whereBetween('created_at', [$previousStart, $previousEnd]);

        if ($branchId) {
            $previousQuery->where('branch_id', $branchId);
        }

        $previousData = $previousQuery->selectRaw('
            SUM(total_amount) as previous_revenue
        ')->first();

        $revenueGrowth = $previousData->previous_revenue > 0
            ? (($salesData->total_revenue - $previousData->previous_revenue) / $previousData->previous_revenue) * 100
            : 0;

        return [
            'total_revenue' => [
                'value' => $salesData->total_revenue ?? 0,
                'growth' => round($revenueGrowth, 2),
                'format' => 'currency',
            ],
            'total_orders' => [
                'value' => $salesData->total_orders ?? 0,
                'format' => 'number',
            ],
            'average_order_value' => [
                'value' => $salesData->average_order_value ?? 0,
                'format' => 'currency',
            ],
            'completion_rate' => [
                'value' => $salesData->total_orders > 0
                    ? round(($salesData->completed_orders / $salesData->total_orders) * 100, 2)
                    : 0,
                'format' => 'percentage',
            ],
        ];
    }

    /**
     * Get Sales Summary
     */
    protected function getSalesSummary(string $tenantId, $startDate, $endDate, $branchId = null): array
    {
        $query = DB::table('orders as o')
            ->join('order_items as oi', 'o.id', '=', 'oi.order_id')
            ->where('o.tenant_id', $tenantId)
            ->whereBetween('o.created_at', [$startDate, $endDate]);

        if ($branchId) {
            $query->where('o.branch_id', $branchId);
        }

        return $query->selectRaw('
            COUNT(DISTINCT o.id) as total_orders,
            SUM(oi.quantity) as total_items_sold,
            SUM(o.subtotal) as gross_sales,
            SUM(o.discount_amount) as total_discounts,
            SUM(o.tax_amount) as total_tax,
            SUM(o.total_amount) as net_sales
        ')->first();
    }

    /**
     * Get Top Products
     */
    protected function getTopProducts(string $tenantId, $startDate, $endDate, $branchId = null, int $limit = 10): array
    {
        $query = DB::table('order_items as oi')
            ->join('orders as o', 'oi.order_id', '=', 'o.id')
            ->join('products as p', 'oi.product_id', '=', 'p.id')
            ->where('o.tenant_id', $tenantId)
            ->whereBetween('o.created_at', [$startDate, $endDate]);

        if ($branchId) {
            $query->where('o.branch_id', $branchId);
        }

        return $query
            ->select('p.id', 'p.name', 'p.category')
            ->selectRaw('
                SUM(oi.quantity) as quantity_sold,
                SUM(oi.subtotal) as total_revenue,
                AVG(oi.unit_price) as average_price
            ')
            ->groupBy('p.id', 'p.name', 'p.category')
            ->orderByDesc('total_revenue')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Get Revenue Trend (Daily/Weekly/Monthly)
     */
    protected function getRevenueTrend(string $tenantId, $startDate, $endDate, $branchId = null): array
    {
        $days = Carbon::parse($startDate)->diffInDays($endDate);
        $groupBy = $days > 90 ? 'month' : ($days > 30 ? 'week' : 'day');

        $dateFormat = match($groupBy) {
            'month' => '%Y-%m',
            'week' => '%Y-%u',
            default => '%Y-%m-%d',
        };

        $query = DB::table('orders')
            ->where('tenant_id', $tenantId)
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return $query
            ->selectRaw("DATE_FORMAT(created_at, '{$dateFormat}') as period")
            ->selectRaw('SUM(total_amount) as revenue')
            ->selectRaw('COUNT(*) as orders')
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->toArray();
    }

    /**
     * Get Expense Breakdown
     */
    protected function getExpenseBreakdown(string $tenantId, $startDate, $endDate, $branchId = null): array
    {
        // TODO: Implement based on your expense tracking system
        return [];
    }

    /**
     * Get Staff Performance
     */
    protected function getStaffPerformance(string $tenantId, $startDate, $endDate, $branchId = null, int $limit = 5): array
    {
        // TODO: Implement based on your staff/order assignment
        return [];
    }

    /**
     * Get Sales Report
     */
    public function getSalesReport(string $tenantId, array $filters = []): array
    {
        $startDate = $filters['start_date'] ?? Carbon::now()->startOfMonth();
        $endDate = $filters['end_date'] ?? Carbon::now()->endOfMonth();
        $branchId = $filters['branch_id'] ?? null;
        $groupBy = $filters['group_by'] ?? 'day'; // day, week, month, product, category

        $query = DB::table('orders as o')
            ->where('o.tenant_id', $tenantId)
            ->whereBetween('o.created_at', [$startDate, $endDate]);

        if ($branchId) {
            $query->where('o.branch_id', $branchId);
        }

        if ($groupBy === 'product' || $groupBy === 'category') {
            $query->join('order_items as oi', 'o.id', '=', 'oi.order_id')
                ->join('products as p', 'oi.product_id', '=', 'p.id');

            $groupByColumn = $groupBy === 'product' ? 'p.name' : 'p.category';

            return $query
                ->select(DB::raw("{$groupByColumn} as group_name"))
                ->selectRaw('
                    SUM(oi.quantity) as quantity_sold,
                    SUM(oi.subtotal) as revenue,
                    COUNT(DISTINCT o.id) as order_count
                ')
                ->groupBy('group_name')
                ->orderByDesc('revenue')
                ->get()
                ->toArray();
        }

        // Group by time period
        $dateFormat = match($groupBy) {
            'month' => '%Y-%m',
            'week' => '%Y-%u',
            default => '%Y-%m-%d',
        };

        return $query
            ->selectRaw("DATE_FORMAT(o.created_at, '{$dateFormat}') as period")
            ->selectRaw('
                COUNT(*) as order_count,
                SUM(o.total_amount) as revenue,
                AVG(o.total_amount) as average_order_value
            ')
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->toArray();
    }

    /**
     * Get Inventory Report
     */
    public function getInventoryReport(string $tenantId, array $filters = []): array
    {
        $branchId = $filters['branch_id'] ?? null;
        $lowStock = $filters['low_stock_only'] ?? false;

        $query = DB::table('inventory as i')
            ->join('products as p', 'i.product_id', '=', 'p.id')
            ->where('i.tenant_id', $tenantId);

        if ($branchId) {
            $query->where('i.branch_id', $branchId);
        }

        if ($lowStock) {
            $query->whereRaw('i.current_quantity <= i.min_quantity');
        }

        return $query
            ->select('p.id', 'p.name', 'p.sku', 'p.category')
            ->selectRaw('
                i.current_quantity,
                i.min_quantity,
                i.max_quantity,
                i.unit_cost,
                (i.current_quantity * i.unit_cost) as total_value,
                CASE
                    WHEN i.current_quantity <= i.min_quantity THEN "low"
                    WHEN i.current_quantity >= i.max_quantity THEN "high"
                    ELSE "normal"
                END as stock_status
            ')
            ->get()
            ->toArray();
    }

    /**
     * Get Kitchen Performance Report
     */
    public function getKitchenReport(string $tenantId, array $filters = []): array
    {
        $startDate = $filters['start_date'] ?? Carbon::now()->startOfDay();
        $endDate = $filters['end_date'] ?? Carbon::now()->endOfDay();
        $stationId = $filters['station_id'] ?? null;

        $query = DB::table('kitchen_queue as kq')
            ->join('kitchen_stations as ks', 'kq.station_id', '=', 'ks.id')
            ->where('kq.tenant_id', $tenantId)
            ->whereBetween('kq.created_at', [$startDate, $endDate]);

        if ($stationId) {
            $query->where('kq.station_id', $stationId);
        }

        return $query
            ->select('ks.id', 'ks.name as station_name')
            ->selectRaw('
                COUNT(*) as total_orders,
                AVG(kq.preparation_time) as avg_prep_time,
                AVG(kq.cooking_time) as avg_cooking_time,
                SUM(CASE WHEN kq.status = "completed" THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN kq.is_delayed THEN 1 ELSE 0 END) as delayed_orders
            ')
            ->groupBy('ks.id', 'ks.name')
            ->get()
            ->toArray();
    }

    /**
     * Get Food Cost Report
     */
    public function getFoodCostReport(string $tenantId, array $filters = []): array
    {
        $startDate = $filters['start_date'] ?? Carbon::now()->startOfMonth();
        $endDate = $filters['end_date'] ?? Carbon::now()->endOfMonth();

        // Calculate food cost percentage
        $sales = DB::table('orders')
            ->where('tenant_id', $tenantId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('total_amount');

        $costs = DB::table('purchase_orders')
            ->where('tenant_id', $tenantId)
            ->where('category', 'food')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('total_amount');

        $foodCostPercentage = $sales > 0 ? ($costs / $sales) * 100 : 0;

        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'total_sales' => $sales,
            'total_food_cost' => $costs,
            'food_cost_percentage' => round($foodCostPercentage, 2),
            'target_percentage' => 30, // Industry standard
            'variance' => round($foodCostPercentage - 30, 2),
        ];
    }
}
