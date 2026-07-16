<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Inventory;
use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    use TenantScoped;

    public function index(Request $request): JsonResponse
    {
        $today = now()->startOfDay();
        $yesterday = now()->subDay()->startOfDay();
        $sevenDaysAgo = now()->subDays(6)->startOfDay();

        $todayBase = fn () => $this->applyBranch($this->applyTenant(Order::query(), $request), $request)
            ->whereDate('created_at', $today);
        $yesterdayBase = fn () => $this->applyBranch($this->applyTenant(Order::query(), $request), $request)
            ->whereDate('created_at', $yesterday);

        $ordersTodayCount = $todayBase()->count();
        $revenueToday = (float) $todayBase()->where('status', '!=', Order::STATUS_CANCELLED)->sum('total');
        $customersToday = (int) $todayBase()->whereNotNull('customer_id')->distinct('customer_id')->count('customer_id');
        $aovToday = $ordersTodayCount > 0 ? $revenueToday / $ordersTodayCount : 0;

        $ordersYesterdayCount = $yesterdayBase()->count();
        $revenueYesterday = (float) $yesterdayBase()->where('status', '!=', Order::STATUS_CANCELLED)->sum('total');
        $customersYesterday = (int) $yesterdayBase()->whereNotNull('customer_id')->distinct('customer_id')->count('customer_id');
        $aovYesterday = $ordersYesterdayCount > 0 ? $revenueYesterday / $ordersYesterdayCount : 0;

        $totals = [
            'orders_today' => $ordersTodayCount,
            'revenue_today' => $revenueToday,
            'customers_today' => $customersToday,
            'avg_order_value' => $aovToday,
            'orders_pending' => $todayBase()->where('status', Order::STATUS_NEW)->count(),
            'low_stock_items' => $this->lowStockCount($request),
            'active_kitchen_orders' => $todayBase()
                ->whereIn('status', [Order::STATUS_PREPARING, Order::STATUS_READY])
                ->count(),
            'active_deliveries' => $todayBase()
                ->where('type', Order::TYPE_DELIVERY)
                ->where('status', Order::STATUS_OUT_FOR_DELIVERY)
                ->count(),
        ];

        $trends = [
            'orders_change' => $this->pctChange($ordersTodayCount, $ordersYesterdayCount),
            'revenue_change' => $this->pctChange($revenueToday, $revenueYesterday),
            'customers_change' => $this->pctChange($customersToday, $customersYesterday),
            'aov_change' => $this->pctChange($aovToday, $aovYesterday),
        ];

        $weekRows = $this->applyBranch($this->applyTenant(Order::query(), $request), $request)
            ->where('created_at', '>=', $sevenDaysAgo)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->get(['created_at', 'total']);
        $weekGrouped = $weekRows->groupBy(fn ($o) => $o->created_at->format('Y-m-d'));
        $salesChart = [];
        $dayLabels = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $key = $d->format('Y-m-d');
            $group = $weekGrouped->get($key);
            $salesChart[] = [
                'date' => $key,
                'label' => $dayLabels[$d->dayOfWeek],
                'orders' => $group ? $group->count() : 0,
                'revenue' => $group ? (float) $group->sum('total') : 0,
            ];
        }

        $hourRows = $todayBase()->get(['created_at']);
        $hourGrouped = $hourRows->groupBy(fn ($o) => $o->created_at->format('H'));
        $hourlyChart = [];
        for ($h = 8; $h <= 23; $h++) {
            $key = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
            $hourlyChart[] = [
                'hour' => $key,
                'orders' => $hourGrouped->has($key) ? $hourGrouped->get($key)->count() : 0,
            ];
        }

        $topItems = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.created_at', '>=', now()->subDays(30))
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->when($this->tenantId($request), fn ($q, $rid) => $q->where('orders.restaurant_id', $rid))
            ->when($request->filled('branch_id'), fn ($q) => $q->where('orders.branch_id', $request->integer('branch_id')))
            ->select('order_items.name', DB::raw('sum(order_items.quantity) as quantity'), DB::raw('sum(order_items.total) as revenue'))
            ->groupBy('order_items.name')
            ->orderByDesc('quantity')
            ->limit(10)
            ->get()
            ->map(fn ($r) => [
                'name' => $r->name,
                'quantity' => (int) $r->quantity,
                'revenue' => (float) $r->revenue,
            ]);

        $orderTypes = $todayBase()
            ->select('type', DB::raw('count(*) as count'))
            ->groupBy('type')
            ->get()
            ->map(fn ($r) => ['type' => $r->type, 'count' => (int) $r->count]);

        $recentOrders = $this->applyBranch(
            $this->applyTenant(Order::with(['branch:id,name', 'cashier:id,name', 'customer:id,name']), $request),
            $request
        )->orderByDesc('id')->limit(10)->get();

        return response()->json([
            'totals' => $totals,
            'trends' => $trends,
            'sales_chart' => $salesChart,
            'hourly_chart' => $hourlyChart,
            'top_items' => $topItems,
            'order_types' => $orderTypes,
            'recent_orders' => $recentOrders,
        ]);
    }

    private function pctChange(float $current, float $previous): float
    {
        if ($previous == 0.0) {
            return $current > 0 ? 100.0 : 0.0;
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function lowStockCount(Request $request): int
    {
        $query = DB::table('inventory')
            ->join('inventory_items', 'inventory.inventory_item_id', '=', 'inventory_items.id')
            ->join('branches', 'inventory.branch_id', '=', 'branches.id')
            ->whereColumn('inventory.quantity', '<=', 'inventory_items.reorder_level');

        $user = $request->user();
        if ($user && !$user->isSuperAdmin() && $user->restaurant_id) {
            $query->where('branches.restaurant_id', $user->restaurant_id);
        }
        if ($request->filled('branch_id')) {
            $query->where('inventory.branch_id', $request->integer('branch_id'));
        }
        return $query->count();
    }

    public function salesChart(Request $request): JsonResponse
    {
        $days = (int) $request->input('days', 7);
        $from = now()->subDays($days - 1)->startOfDay();

        $rows = $this->applyBranch(
            $this->applyTenant(Order::query(), $request),
            $request
        )->where('created_at', '>=', $from)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->select(
                DB::raw("to_char(created_at, 'YYYY-MM-DD') as day"),
                DB::raw('count(*) as orders'),
                DB::raw('sum(total) as revenue')
            )
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $data = [];
        for ($i = 0; $i < $days; $i++) {
            $day = now()->subDays($days - 1 - $i)->format('Y-m-d');
            $row = $rows->firstWhere('day', $day);
            $data[] = [
                'day' => $day,
                'orders' => (int) ($row->orders ?? 0),
                'revenue' => (float) ($row->revenue ?? 0),
            ];
        }

        return response()->json(['data' => $data]);
    }

    public function topItems(Request $request): JsonResponse
    {
        $limit = (int) $request->input('limit', 10);
        $days = (int) $request->input('days', 30);
        $from = now()->subDays($days)->startOfDay();

        $query = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.created_at', '>=', $from)
            ->where('orders.status', '!=', Order::STATUS_CANCELLED);

        $user = $request->user();
        if ($user && !$user->isSuperAdmin() && $user->restaurant_id) {
            $query->where('orders.restaurant_id', $user->restaurant_id);
        }
        if ($request->filled('branch_id')) {
            $query->where('orders.branch_id', $request->integer('branch_id'));
        }

        $items = $query->select(
            'order_items.menu_item_id',
            'order_items.name',
            DB::raw('sum(order_items.quantity) as qty'),
            DB::raw('sum(order_items.total) as revenue')
        )->groupBy('order_items.menu_item_id', 'order_items.name')
            ->orderByDesc('qty')
            ->limit($limit)
            ->get();

        return response()->json(['items' => $items]);
    }
}
