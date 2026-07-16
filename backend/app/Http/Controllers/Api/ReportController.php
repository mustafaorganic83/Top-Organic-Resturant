<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\TenantScoped;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    use TenantScoped;

    public function sales(Request $request): Response
    {
        [$from, $to] = $this->dateRange($request);
        $query = $this->applyBranch(
            $this->applyTenant(Order::query(), $request),
            $request
        )->whereBetween('created_at', [$from, $to])
            ->where('status', '!=', Order::STATUS_CANCELLED);

        $summary = [
            'orders_count' => (clone $query)->count(),
            'revenue' => (float) (clone $query)->sum('total'),
            'tax' => (float) (clone $query)->sum('tax_amount'),
            'discount' => (float) (clone $query)->sum('discount_amount'),
            'avg_order' => (float) (clone $query)->avg('total'),
        ];

        $byType = (clone $query)
            ->select('type', DB::raw('count(*) as orders'), DB::raw('sum(total) as revenue'))
            ->groupBy('type')->get();

        $dayExpr = $this->dayExpression('created_at');
        $byDay = (clone $query)
            ->select(DB::raw("$dayExpr as day"), DB::raw('count(*) as orders'), DB::raw('sum(total) as revenue'))
            ->groupBy(DB::raw($dayExpr))->orderBy(DB::raw($dayExpr))->get();

        if ($this->wantsCsv($request)) {
            return $this->streamCsv('sales', ['day', 'orders', 'revenue'], $byDay->map(fn($r) => [
                $r->day, $r->orders, $r->revenue,
            ]));
        }

        return response()->json([
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'summary' => $summary,
            'by_type' => $byType,
            'by_day' => $byDay,
        ]);
    }

    public function products(Request $request): Response
    {
        [$from, $to] = $this->dateRange($request);
        $query = OrderItem::query()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', Order::STATUS_CANCELLED);

        $user = $request->user();
        if (!$user->isSuperAdmin() && $user->restaurant_id) {
            $query->where('orders.restaurant_id', $user->restaurant_id);
        }
        if ($request->filled('branch_id')) {
            $query->where('orders.branch_id', $request->integer('branch_id'));
        }

        $rows = $query->select(
            'order_items.menu_item_id',
            'order_items.name',
            DB::raw('sum(order_items.quantity) as quantity'),
            DB::raw('sum(order_items.total) as revenue')
        )->groupBy('order_items.menu_item_id', 'order_items.name')
            ->orderByDesc('revenue')
            ->limit(200)
            ->get();

        if ($this->wantsCsv($request)) {
            return $this->streamCsv('products', ['menu_item_id', 'name', 'quantity', 'revenue'],
                $rows->map(fn($r) => [$r->menu_item_id, $r->name, $r->quantity, $r->revenue]));
        }

        return response()->json([
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'items' => $rows,
        ]);
    }

    public function payments(Request $request): Response
    {
        [$from, $to] = $this->dateRange($request);
        $query = Payment::query()
            ->join('orders', 'payments.order_id', '=', 'orders.id')
            ->whereBetween('payments.paid_at', [$from, $to]);

        $user = $request->user();
        if (!$user->isSuperAdmin() && $user->restaurant_id) {
            $query->where('orders.restaurant_id', $user->restaurant_id);
        }
        if ($request->filled('branch_id')) {
            $query->where('orders.branch_id', $request->integer('branch_id'));
        }

        $byMethod = $query->select('payments.method', DB::raw('count(*) as count'), DB::raw('sum(payments.amount) as total'))
            ->groupBy('payments.method')->get();

        if ($this->wantsCsv($request)) {
            return $this->streamCsv('payments', ['method', 'count', 'total'],
                $byMethod->map(fn($r) => [$r->method, $r->count, $r->total]));
        }

        return response()->json([
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'by_method' => $byMethod,
        ]);
    }

    public function staff(Request $request): Response
    {
        [$from, $to] = $this->dateRange($request);
        $query = $this->applyBranch(
            $this->applyTenant(Order::query(), $request, 'orders.restaurant_id'),
            $request,
            'orders.branch_id'
        )->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', Order::STATUS_CANCELLED)
            ->whereNotNull('orders.user_id')
            ->join('users', 'orders.user_id', '=', 'users.id')
            ->select(
                'orders.user_id',
                'users.name',
                DB::raw('count(*) as orders'),
                DB::raw('sum(orders.total) as revenue')
            )
            ->groupBy('orders.user_id', 'users.name')
            ->orderByDesc('revenue');

        $rows = $query->get();

        if ($this->wantsCsv($request)) {
            return $this->streamCsv('staff', ['user_id', 'name', 'orders', 'revenue'],
                $rows->map(fn($r) => [$r->user_id, $r->name, $r->orders, $r->revenue]));
        }

        return response()->json([
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'staff' => $rows,
        ]);
    }

    protected function dateRange(Request $request): array
    {
        $from = $request->filled('from') ? $request->date('from')->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to') ? $request->date('to')->endOfDay() : now()->endOfDay();
        return [$from, $to];
    }

    protected function dayExpression(string $column): string
    {
        $driver = DB::connection()->getDriverName();
        return match ($driver) {
            'pgsql' => "to_char($column, 'YYYY-MM-DD')",
            'mysql', 'mariadb' => "DATE_FORMAT($column, '%Y-%m-%d')",
            default => "strftime('%Y-%m-%d', $column)",
        };
    }

    protected function wantsCsv(Request $request): bool
    {
        return strtolower((string) $request->query('export')) === 'csv';
    }

    protected function streamCsv(string $name, array $headers, iterable $rows): StreamedResponse
    {
        $filename = $name . '-' . now()->format('Ymd-His') . '.csv';
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Executive Dashboard Report
     */
    public function executive(Request $request): Response
    {
        [$from, $to] = $this->dateRange($request);
        $tenantId = $request->user()->tenant_id;

        // KPIs
        $kpis = [
            'total_revenue' => (float) Order::where('tenant_id', $tenantId)
                ->whereBetween('created_at', [$from, $to])
                ->sum('total'),
            'total_orders' => Order::where('tenant_id', $tenantId)
                ->whereBetween('created_at', [$from, $to])
                ->count(),
            'average_order' => (float) Order::where('tenant_id', $tenantId)
                ->whereBetween('created_at', [$from, $to])
                ->avg('total'),
            'active_customers' => Order::where('tenant_id', $tenantId)
                ->whereBetween('created_at', [$from, $to])
                ->distinct('customer_id')
                ->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => ['kpis' => $kpis],
        ]);
    }

    /**
     * Kitchen Performance Report
     */
    public function kitchen(Request $request): Response
    {
        [$from, $to] = $this->dateRange($request);
        $tenantId = $request->user()->tenant_id;

        $performance = DB::table('kitchen_queue')
            ->where('tenant_id', $tenantId)
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('
                COUNT(*) as total_orders,
                AVG(preparation_time) as avg_prep_time,
                AVG(cooking_time) as avg_cooking_time,
                SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN is_delayed THEN 1 ELSE 0 END) as delayed_orders
            ')
            ->first();

        return response()->json([
            'success' => true,
            'data' => $performance,
        ]);
    }

    /**
     * Food Cost Report
     */
    public function foodCost(Request $request): Response
    {
        [$from, $to] = $this->dateRange($request);
        $tenantId = $request->user()->tenant_id;

        $sales = (float) Order::where('tenant_id', $tenantId)
            ->whereBetween('created_at', [$from, $to])
            ->sum('total');

        $costs = (float) DB::table('purchase_orders')
            ->where('tenant_id', $tenantId)
            ->whereBetween('created_at', [$from, $to])
            ->sum('total_amount');

        $foodCostPercentage = $sales > 0 ? ($costs / $sales) * 100 : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'total_sales' => $sales,
                'total_cost' => $costs,
                'food_cost_percentage' => round($foodCostPercentage, 2),
                'target_percentage' => 30,
                'variance' => round($foodCostPercentage - 30, 2),
            ],
        ]);
    }
}
