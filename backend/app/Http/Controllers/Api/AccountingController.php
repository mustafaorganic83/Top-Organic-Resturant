<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AccountingService;
use App\Services\FinancialReportService;
use App\Services\RestaurantAnalyticsService;
use App\Models\Account;
use App\Models\JournalEntry;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AccountingController extends Controller
{
    public function __construct(
        protected AccountingService $accountingService,
        protected FinancialReportService $financialReportService,
        protected RestaurantAnalyticsService $analyticsService
    ) {}

    // ==========================================
    // CHART OF ACCOUNTS
    // ==========================================

    /**
     * List accounts
     */
    public function getAccounts(Request $request): JsonResponse
    {
        $query = Account::with('category')
            ->where('tenant_id', tenant('id'));

        if ($request->type) {
            $query->byType($request->type);
        }

        if ($request->sub_type) {
            $query->bySubType($request->sub_type);
        }

        if ($request->is_active !== null) {
            $query->where('is_active', $request->is_active);
        }

        $accounts = $query->orderBy('code')->get();

        return response()->json([
            'success' => true,
            'data' => $accounts,
        ]);
    }

    /**
     * Create account
     */
    public function createAccount(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|unique:accounts,code',
            'name' => 'required|string',
            'type' => 'required|in:asset,liability,equity,revenue,expense,contra',
            'sub_type' => 'nullable|string',
            'category_id' => 'nullable|uuid|exists:account_categories,id',
            'parent_id' => 'nullable|uuid|exists:accounts,id',
            'normal_balance' => 'required|in:debit,credit',
            'currency' => 'nullable|string',
            'is_control_account' => 'nullable|boolean',
            'is_reconcilable' => 'nullable|boolean',
        ]);

        $validated['tenant_id'] = tenant('id');
        $validated['created_by'] = auth()->id();

        $account = Account::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Account created successfully',
            'data' => $account,
        ], 201);
    }

    // ==========================================
    // JOURNAL ENTRIES
    // ==========================================

    /**
     * List journal entries
     */
    public function getJournalEntries(Request $request): JsonResponse
    {
        $query = JournalEntry::with(['lines.account'])
            ->where('tenant_id', tenant('id'));

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->start_date && $request->end_date) {
            $query->byPeriod($request->start_date, $request->end_date);
        }

        $entries = $query->orderBy('entry_date', 'desc')
            ->paginate($request->per_page ?? 50);

        return response()->json([
            'success' => true,
            'data' => $entries,
        ]);
    }

    /**
     * Create journal entry
     */
    public function createJournalEntry(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entry_date' => 'required|date',
            'description' => 'required|string',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|uuid|exists:accounts,id',
            'lines.*.debit' => 'required|numeric|min:0',
            'lines.*.credit' => 'required|numeric|min:0',
            'lines.*.description' => 'nullable|string',
        ]);

        try {
            $entry = $this->accountingService->createJournalEntry($validated);

            return response()->json([
                'success' => true,
                'message' => 'Journal entry created successfully',
                'data' => $entry,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Post journal entry
     */
    public function postJournalEntry(string $id): JsonResponse
    {
        $entry = JournalEntry::findOrFail($id);

        try {
            $entry->post();

            return response()->json([
                'success' => true,
                'message' => 'Journal entry posted successfully',
                'data' => $entry->fresh(['lines.account']),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    // ==========================================
    // FINANCIAL REPORTS
    // ==========================================

    /**
     * Get trial balance
     */
    public function getTrialBalance(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'branch_id' => 'nullable|uuid',
        ]);

        $report = $this->financialReportService->getTrialBalance(
            $validated['start_date'],
            $validated['end_date'],
            ['branch_id' => $validated['branch_id'] ?? null]
        );

        return response()->json([
            'success' => true,
            'data' => $report,
        ]);
    }

    /**
     * Get income statement
     */
    public function getIncomeStatement(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'branch_id' => 'nullable|uuid',
        ]);

        $report = $this->financialReportService->getIncomeStatement(
            $validated['start_date'],
            $validated['end_date'],
            ['branch_id' => $validated['branch_id'] ?? null]
        );

        return response()->json([
            'success' => true,
            'data' => $report,
        ]);
    }

    /**
     * Get balance sheet
     */
    public function getBalanceSheet(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'as_of_date' => 'required|date',
            'branch_id' => 'nullable|uuid',
        ]);

        $report = $this->financialReportService->getBalanceSheet(
            $validated['as_of_date'],
            ['branch_id' => $validated['branch_id'] ?? null]
        );

        return response()->json([
            'success' => true,
            'data' => $report,
        ]);
    }

    /**
     * Get branch profitability
     */
    public function getBranchProfitability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);

        $report = $this->analyticsService->getBranchProfitability(
            $validated['start_date'],
            $validated['end_date']
        );

        return response()->json([
            'success' => true,
            'data' => $report,
        ]);
    }
}
