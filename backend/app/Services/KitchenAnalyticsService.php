<?php

namespace App\Services;

use App\Models\KitchenQueue;
use App\Models\KitchenPerformanceMetrics;
use App\Models\ChefShift;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class KitchenAnalyticsService
{
    /**
     * Calculate daily metrics for branch
     */
    public function calculateDailyMetrics(string $branchId, string $date): array
    {
        $startOfDay = Carbon::parse($date)->startOfDay();
        $endOfDay = Carbon::parse($date)->endOfDay();

        $queueItems = KitchenQueue::where('branch_id', $branchId)
            ->whereBetween('queued_at', [$startOfDay, $endOfDay])
            ->get();

        $totalOrders = $queueItems->count();
        $completedOrders = $queueItems->where('status', 'served')->count();
        $cancelledOrders = $queueItems->where('status', 'cancelled')->count();

        $servedItems = $queueItems->where('status', 'served');

        return [
            'date' => $date,
            'total_orders' => $totalOrders,
            'completed_orders' => $completedOrders,
            'cancelled_orders' => $cancelledOrders,
            'completion_rate' => $totalOrders > 0 ? ($completedOrders / $totalOrders) * 100 : 0,
            
            'avg_prep_time_minutes' => $servedItems->avg('prep_duration_seconds') / 60,
            'avg_total_time_minutes' => $servedItems->avg('total_duration_seconds') / 60,
            'fastest_time_minutes' => $servedItems->min('total_duration_seconds') / 60,
            'slowest_time_minutes' => $servedItems->max('total_duration_seconds') / 60,
            
            'on_time_orders' => $servedItems->where('is_delayed', false)->count(),
            'delayed_orders' => $servedItems->where('is_delayed', true)->count(),
            'on_time_percentage' => $completedOrders > 0 ? 
                ($servedItems->where('is_delayed', false)->count() / $completedOrders) * 100 : 0,
            'avg_delay_minutes' => $servedItems->where('is_delayed', true)->avg('delay_seconds') / 60,
        ];
    }

    /**
     * Calculate metrics by station
     */
    public function calculateStationMetrics(string $stationId, string $date): array
    {
        $startOfDay = Carbon::parse($date)->startOfDay();
        $endOfDay = Carbon::parse($date)->endOfDay();

        $queueItems = KitchenQueue::where('kitchen_station_id', $stationId)
            ->whereBetween('queued_at', [$startOfDay, $endOfDay])
            ->get();

        $servedItems = $queueItems->where('status', 'served');

        return [
            'station_id' => $stationId,
            'date' => $date,
            'total_orders' => $queueItems->count(),
            'completed_orders' => $servedItems->count(),
            'cancelled_orders' => $queueItems->where('status', 'cancelled')->count(),
            'avg_prep_time_minutes' => $servedItems->avg('prep_duration_seconds') / 60,
            'avg_total_time_minutes' => $servedItems->avg('total_duration_seconds') / 60,
            'on_time_percentage' => $servedItems->count() > 0 ?
                ($servedItems->where('is_delayed', false)->count() / $servedItems->count()) * 100 : 0,
        ];
    }

    /**
     * Calculate chef performance metrics
     */
    public function calculateChefMetrics(string $chefId, string $date): array
    {
        $startOfDay = Carbon::parse($date)->startOfDay();
        $endOfDay = Carbon::parse($date)->endOfDay();

        $queueItems = KitchenQueue::where('assigned_to_chef_id', $chefId)
            ->whereBetween('queued_at', [$startOfDay, $endOfDay])
            ->get();

        $servedItems = $queueItems->where('status', 'served');

        $shift = ChefShift::where('chef_id', $chefId)
            ->whereBetween('started_at', [$startOfDay, $endOfDay])
            ->first();

        $shiftHours = $shift ? 
            Carbon::parse($shift->ended_at ?? now())->diffInHours($shift->started_at) : 0;

        return [
            'chef_id' => $chefId,
            'date' => $date,
            'total_orders' => $queueItems->count(),
            'completed_orders' => $servedItems->count(),
            'cancelled_orders' => $queueItems->where('status', 'cancelled')->count(),
            'avg_prep_time_minutes' => $servedItems->avg('prep_duration_seconds') / 60,
            'fastest_time_minutes' => $servedItems->min('total_duration_seconds') / 60,
            'slowest_time_minutes' => $servedItems->max('total_duration_seconds') / 60,
            'on_time_percentage' => $servedItems->count() > 0 ?
                ($servedItems->where('is_delayed', false)->count() / $servedItems->count()) * 100 : 0,
            'items_per_hour' => $shiftHours > 0 ? $servedItems->count() / $shiftHours : 0,
            'shift_hours' => $shiftHours,
        ];
    }

    /**
     * Store daily metrics
     */
    public function storeDailyMetrics(string $branchId, string $date): void
    {
        $metrics = $this->calculateDailyMetrics($branchId, $date);

        KitchenPerformanceMetrics::updateOrCreate(
            [
                'branch_id' => $branchId,
                'kitchen_station_id' => null,
                'chef_id' => null,
                'metric_date' => $date,
            ],
            [
                'tenant_id' => tenant('id'),
                'total_orders' => $metrics['total_orders'],
                'completed_orders' => $metrics['completed_orders'],
                'cancelled_orders' => $metrics['cancelled_orders'],
                'avg_prep_time_minutes' => $metrics['avg_prep_time_minutes'],
                'avg_total_time_minutes' => $metrics['avg_total_time_minutes'],
                'fastest_time_minutes' => $metrics['fastest_time_minutes'],
                'slowest_time_minutes' => $metrics['slowest_time_minutes'],
                'on_time_orders' => $metrics['on_time_orders'],
                'delayed_orders' => $metrics['delayed_orders'],
                'on_time_percentage' => $metrics['on_time_percentage'],
                'avg_delay_minutes' => $metrics['avg_delay_minutes'],
            ]
        );
    }

    /**
     * Get kitchen KPIs
     */
    public function getKitchenKPIs(string $branchId, int $days = 7): array
    {
        $startDate = now()->subDays($days)->startOfDay();
        $endDate = now()->endOfDay();

        $metrics = KitchenPerformanceMetrics::where('branch_id', $branchId)
            ->whereNull('kitchen_station_id')
            ->whereNull('chef_id')
            ->whereBetween('metric_date', [$startDate, $endDate])
            ->get();

        return [
            'period_days' => $days,
            'total_orders' => $metrics->sum('total_orders'),
            'completed_orders' => $metrics->sum('completed_orders'),
            'completion_rate' => $metrics->sum('total_orders') > 0 ?
                ($metrics->sum('completed_orders') / $metrics->sum('total_orders')) * 100 : 0,
            'avg_prep_time_minutes' => $metrics->avg('avg_prep_time_minutes'),
            'avg_total_time_minutes' => $metrics->avg('avg_total_time_minutes'),
            'on_time_percentage' => $metrics->avg('on_time_percentage'),
            'avg_delay_minutes' => $metrics->avg('avg_delay_minutes'),
            'daily_avg_orders' => $metrics->avg('total_orders'),
        ];
    }

    /**
     * Get top performing chefs
     */
    public function getTopChefs(string $branchId, int $days = 7, int $limit = 5): array
    {
        $startDate = now()->subDays($days)->format('Y-m-d');
        $endDate = now()->format('Y-m-d');

        return KitchenPerformanceMetrics::where('branch_id', $branchId)
            ->whereNotNull('chef_id')
            ->whereBetween('metric_date', [$startDate, $endDate])
            ->select('chef_id', 
                DB::raw('SUM(completed_orders) as total_completed'),
                DB::raw('AVG(on_time_percentage) as avg_on_time'),
                DB::raw('AVG(avg_prep_time_minutes) as avg_prep_time'),
                DB::raw('AVG(items_per_hour) as avg_items_per_hour'))
            ->groupBy('chef_id')
            ->orderBy('avg_on_time', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    /**
     * Get real-time kitchen status
     */
    public function getRealTimeStatus(string $branchId): array
    {
        $pending = KitchenQueue::where('branch_id', $branchId)->where('status', 'pending')->count();
        $preparing = KitchenQueue::where('branch_id', $branchId)->where('status', 'preparing')->count();
        $cooking = KitchenQueue::where('branch_id', $branchId)->where('status', 'cooking')->count();
        $ready = KitchenQueue::where('branch_id', $branchId)->where('status', 'ready')->count();
        $delayed = KitchenQueue::where('branch_id', $branchId)
            ->whereIn('status', ['pending', 'preparing', 'cooking'])
            ->where('is_delayed', true)
            ->count();

        return [
            'pending' => $pending,
            'preparing' => $preparing,
            'cooking' => $cooking,
            'ready' => $ready,
            'delayed' => $delayed,
            'total_active' => $pending + $preparing + $cooking + $ready,
            'updated_at' => now()->toIso8601String(),
        ];
    }
}
