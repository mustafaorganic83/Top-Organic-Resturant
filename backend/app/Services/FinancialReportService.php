<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class FinancialReportService
{
    /**
     * Generate Trial Balance
     */
    public function getTrialBalance($startDate, $endDate, array $filters = []): array
    {
        $accounts = Account::active()
            ->with('category')
            ->orderBy('code')
            ->get();

        $trialBalance = [];
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($accounts as $account) {
            $query = $account->journalEntryLines()
                ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
                    $q->posted()
                        ->whereBetween('entry_date', [$startDate, $endDate]);
                });

            // Apply filters
            if (isset($filters['branch_id'])) {
                $query->where('branch_id', $filters['branch_id']);
            }

            if (isset($filters['cost_center_id'])) {
                $query->where('cost_center_id', $filters['cost_center_id']);
            }

            $debit = $query->sum('debit');
            $credit = $query->sum('credit');

            // Include opening balance
            $openingBalance = $account->opening_balance;
            
            if ($account->isDebit()) {
                $debit += $openingBalance;
            } else {
                $credit += $openingBalance;
            }

            // Skip zero balances
            if ($debit == 0 && $credit == 0) {
                continue;
            }

            $balance = $debit - $credit;

            $trialBalance[] = [
                'account_code' => $account->code,
                'account_name' => $account->name,
                'account_type' => $account->type,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $balance,
            ];

            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'accounts' => $trialBalance,
            'totals' => [
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'difference' => $totalDebit - $totalCredit,
                'is_balanced' => abs($totalDebit - $totalCredit) < 0.01,
            ],
            'generated_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * Generate Income Statement (Profit & Loss)
     */
    public function getIncomeStatement($startDate, $endDate, array $filters = []): array
    {
        // Revenue
        $revenue = $this->getAccountBalances('revenue', $startDate, $endDate, $filters);
        $totalRevenue = $revenue->sum('balance');

        // Cost of Goods Sold
        $cogs = $this->getAccountBalances('expense', $startDate, $endDate, $filters)
            ->where('sub_type', 'cost_of_goods');
        $totalCOGS = $cogs->sum('balance');

        // Gross Profit
        $grossProfit = $totalRevenue - $totalCOGS;
        $grossProfitMargin = $totalRevenue > 0 ? ($grossProfit / $totalRevenue) * 100 : 0;

        // Operating Expenses
        $operatingExpenses = $this->getAccountBalances('expense', $startDate, $endDate, $filters)
            ->where('sub_type', 'operating_expense');
        $totalOperatingExpenses = $operatingExpenses->sum('balance');

        // Operating Profit
        $operatingProfit = $grossProfit - $totalOperatingExpenses;
        $operatingProfitMargin = $totalRevenue > 0 ? ($operatingProfit / $totalRevenue) * 100 : 0;

        // Other Income & Expenses
        $otherIncome = $this->getAccountBalances('revenue', $startDate, $endDate, $filters)
            ->where('sub_type', 'other_income');
        $totalOtherIncome = $otherIncome->sum('balance');

        $otherExpenses = $this->getAccountBalances('expense', $startDate, $endDate, $filters)
            ->whereIn('sub_type', ['financial_expense', 'other_expense']);
        $totalOtherExpenses = $otherExpenses->sum('balance');

        // Net Profit
        $netProfit = $operatingProfit + $totalOtherIncome - $totalOtherExpenses;
        $netProfitMargin = $totalRevenue > 0 ? ($netProfit / $totalRevenue) * 100 : 0;

        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'revenue' => [
                'accounts' => $revenue->toArray(),
                'total' => $totalRevenue,
            ],
            'cost_of_goods_sold' => [
                'accounts' => $cogs->toArray(),
                'total' => $totalCOGS,
            ],
            'gross_profit' => [
                'amount' => $grossProfit,
                'margin_percent' => round($grossProfitMargin, 2),
            ],
            'operating_expenses' => [
                'accounts' => $operatingExpenses->toArray(),
                'total' => $totalOperatingExpenses,
            ],
            'operating_profit' => [
                'amount' => $operatingProfit,
                'margin_percent' => round($operatingProfitMargin, 2),
            ],
            'other_income' => [
                'accounts' => $otherIncome->toArray(),
                'total' => $totalOtherIncome,
            ],
            'other_expenses' => [
                'accounts' => $otherExpenses->toArray(),
                'total' => $totalOtherExpenses,
            ],
            'net_profit' => [
                'amount' => $netProfit,
                'margin_percent' => round($netProfitMargin, 2),
            ],
            'generated_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * Generate Balance Sheet
     */
    public function getBalanceSheet($asOfDate, array $filters = []): array
    {
        // Assets
        $assets = $this->getAccountBalances('asset', null, $asOfDate, $filters);
        $totalAssets = $assets->sum('balance');

        // Liabilities
        $liabilities = $this->getAccountBalances('liability', null, $asOfDate, $filters);
        $totalLiabilities = $liabilities->sum('balance');

        // Equity
        $equity = $this->getAccountBalances('equity', null, $asOfDate, $filters);
        $totalEquity = $equity->sum('balance');

        // Total Liabilities & Equity
        $totalLiabilitiesAndEquity = $totalLiabilities + $totalEquity;

        return [
            'as_of_date' => $asOfDate,
            'assets' => [
                'accounts' => $assets->groupBy('sub_type')->toArray(),
                'total' => $totalAssets,
            ],
            'liabilities' => [
                'accounts' => $liabilities->groupBy('sub_type')->toArray(),
                'total' => $totalLiabilities,
            ],
            'equity' => [
                'accounts' => $equity->groupBy('sub_type')->toArray(),
                'total' => $totalEquity,
            ],
            'totals' => [
                'total_assets' => $totalAssets,
                'total_liabilities_and_equity' => $totalLiabilitiesAndEquity,
                'difference' => $totalAssets - $totalLiabilitiesAndEquity,
                'is_balanced' => abs($totalAssets - $totalLiabilitiesAndEquity) < 0.01,
            ],
            'generated_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * Get account balances by type
     */
    protected function getAccountBalances(string $type, $startDate = null, $endDate = null, array $filters = []): Collection
    {
        $accounts = Account::active()
            ->byType($type)
            ->get();

        return $accounts->map(function ($account) use ($startDate, $endDate, $filters) {
            $balance = $account->getBalance($startDate, $endDate);

            return [
                'code' => $account->code,
                'name' => $account->name,
                'sub_type' => $account->sub_type,
                'balance' => abs($balance),
            ];
        })->filter(fn($item) => $item['balance'] > 0);
    }
}
