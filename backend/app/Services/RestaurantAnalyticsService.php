<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Order;
use App\Models\MenuItem;
use App\Models\JournalEntry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RestaurantAnalyticsService
{
    public function __construct(
        protected FinancialReportService $financialReportService
    ) {}

    /**
     * Get profitability by branch
     */
    public function getBranchProfitability($startDate, $endDate): array
    {
        $branches = Branch::active()->get();

        $results = [];

        foreach ($branches as $branch) {
            $incomeStatement = $this->financialReportService->getIncomeStatement(
                $startDate,
                $endDate,
                ['branch_id' => $branch->id]
            );

            $results[] = [
                'branch_id' => $branch->id,
                'branch_name' => $branch->name,
                'revenue' => $incomeStatement['revenue']['total'],
                'cogs' => $incomeStatement['cost_of_goods_sold']['total'],
                'gross_profit' => $incomeStatement['gross_profit']['amount'],
                'operating_expenses' => $incomeStatement['operating_expenses']['total'],
                'operating_profit' => $incomeStatement['operating_profit']['amount'],
                'net_profit' => $incomeStatement['net_profit']['amount'],
                'gross_margin' => $incomeStatement['gross_profit']['margin_percent'],
                'net_margin' => $incomeStatement['net_profit']['margin_percent'],
            ];
        }

        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'branches' => $results,
            'totals' => [
                'total_revenue' => collect($results)->sum('revenue'),
                'total_net_profit' => collect($results)->sum('net_profit'),
                'avg_net_margin' => collect($results)->avg('net_margin'),
            ],
        ];
    }

    /**
     * Get menu item profitability
     */
    public function getMenuItemProfitability($startDate, $endDate): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('menu_items', 'order_items.menu_item_id', '=', 'menu_items.id')
            ->whereBetween('orders.created_at', [$startDate, $endDate])
            ->where('orders.status', '!=', 'cancelled')
            ->select(
                'menu_items.id',
                'menu_items.name',
                'menu_items.name_en',
                DB::raw('SUM(order_items.quantity) as total_quantity'),
                DB::raw('SUM(order_items.subtotal) as total_revenue'),
                DB::raw('SUM(order_items.cost) as total_cost'),
                DB::raw('SUM(order_items.subtotal - order_items.cost) as total_profit'),
                DB::raw('AVG((order_items.subtotal - order_items.cost) / order_items.subtotal * 100) as profit_margin')
            )
            ->groupBy('menu_items.id', 'menu_items.name', 'menu_items.name_en')
            ->orderByDesc('total_profit')
            ->get();
    }

    /**
     * Get daily sales summary
     */
    public function getDailySalesSummary($startDate, $endDate, ?string $branchId = null): Collection
    {
        $query = Order::query()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return $query->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('COUNT(*) as order_count'),
                DB::raw('SUM(subtotal) as total_revenue'),
                DB::raw('SUM(tax_amount) as total_tax'),
                DB::raw('SUM(total_amount) as total_sales'),
                DB::raw('AVG(total_amount) as average_order_value')
            )
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get();
    }

    /**
     * Get expense breakdown by category
     */
    public function getExpenseBreakdown($startDate, $endDate, ?string $branchId = null): Collection
    {
        $query = JournalEntryLine::query()
            ->join('journal_entries', 'journal_entry_lines.journal_entry_id', '=', 'journal_entries.id')
            ->join('accounts', 'journal_entry_lines.account_id', '=', 'accounts.id')
            ->where('journal_entries.status', 'posted')
            ->where('accounts.type', 'expense')
            ->whereBetween('journal_entries.entry_date', [$startDate, $endDate]);

        if ($branchId) {
            $query->where('journal_entry_lines.branch_id', $branchId);
        }

        return $query->select(
                'accounts.sub_type',
                DB::raw('SUM(journal_entry_lines.debit) as total_amount'),
                DB::raw('COUNT(DISTINCT journal_entries.id) as transaction_count')
            )
            ->groupBy('accounts.sub_type')
            ->orderByDesc('total_amount')
            ->get();
    }

    /**
     * Get cost variance analysis
     */
    public function getCostVarianceAnalysis($month, $year): array
    {
        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        // Get actual expenses
        $actualExpenses = $this->getExpenseBreakdown($startDate, $endDate);

        // Get budgeted amounts (simplified - would need budget model)
        // This is a placeholder
        $budgetedAmounts = [];

        $variance = [];

        foreach ($actualExpenses as $expense) {
            $budgeted = $budgetedAmounts[$expense->sub_type] ?? 0;
            $actual = $expense->total_amount;
            $diff = $actual - $budgeted;
            $variancePercent = $budgeted > 0 ? ($diff / $budgeted) * 100 : 0;

            $variance[] = [
                'category' => $expense->sub_type,
                'budgeted' => $budgeted,
                'actual' => $actual,
                'variance' => $diff,
                'variance_percent' => round($variancePercent, 2),
                'status' => $diff > 0 ? 'over_budget' : 'under_budget',
            ];
        }

        return [
            'period' => [
                'month' => $month,
                'year' => $year,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
            ],
            'variance_analysis' => $variance,
            'totals' => [
                'total_budgeted' => collect($variance)->sum('budgeted'),
                'total_actual' => collect($variance)->sum('actual'),
                'total_variance' => collect($variance)->sum('variance'),
            ],
        ];
    }

    /**
     * Get revenue by source (dine-in, takeaway, delivery)
     */
    public function getRevenueBySource($startDate, $endDate): Collection
    {
        return Order::query()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->select(
                'order_type',
                DB::raw('COUNT(*) as order_count'),
                DB::raw('SUM(total_amount) as total_revenue'),
                DB::raw('AVG(total_amount) as average_order_value')
            )
            ->groupBy('order_type')
            ->get();
    }

    /**
     * Get top performing items
     */
    public function getTopPerformingItems($startDate, $endDate, int $limit = 10): Collection
    {
        return $this->getMenuItemProfitability($startDate, $endDate)->take($limit);
    }

    /**
     * Get bottom performing items
     */
    public function getBottomPerformingItems($startDate, $endDate, int $limit = 10): Collection
    {
        return $this->getMenuItemProfitability($startDate, $endDate)
            ->sortBy('total_profit')
            ->take($limit);
    }
}
