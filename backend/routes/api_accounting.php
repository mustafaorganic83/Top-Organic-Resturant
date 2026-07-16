<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AccountingController;

/*
|--------------------------------------------------------------------------
| Accounting API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'tenant'])->prefix('accounting')->group(function () {
    
    // ==========================================
    // CHART OF ACCOUNTS
    // ==========================================
    Route::prefix('accounts')->group(function () {
        Route::get('/', [AccountingController::class, 'getAccounts']);
        Route::post('/', [AccountingController::class, 'createAccount']);
        Route::get('/{id}', [AccountingController::class, 'getAccount']);
        Route::put('/{id}', [AccountingController::class, 'updateAccount']);
        Route::delete('/{id}', [AccountingController::class, 'deleteAccount']);
        
        // Account balance & history
        Route::get('/{id}/balance', [AccountingController::class, 'getAccountBalance']);
        Route::get('/{id}/transactions', [AccountingController::class, 'getAccountTransactions']);
    });

    // ==========================================
    // JOURNAL ENTRIES
    // ==========================================
    Route::prefix('journal-entries')->group(function () {
        Route::get('/', [AccountingController::class, 'getJournalEntries']);
        Route::post('/', [AccountingController::class, 'createJournalEntry']);
        Route::get('/{id}', [AccountingController::class, 'getJournalEntry']);
        Route::put('/{id}', [AccountingController::class, 'updateJournalEntry']);
        Route::delete('/{id}', [AccountingController::class, 'deleteJournalEntry']);
        
        // Posting & Voiding
        Route::post('/{id}/post', [AccountingController::class, 'postJournalEntry']);
        Route::post('/{id}/void', [AccountingController::class, 'voidJournalEntry']);
    });

    // ==========================================
    // ACCOUNTS PAYABLE
    // ==========================================
    Route::prefix('payables')->group(function () {
        Route::get('/invoices', [AccountingController::class, 'getSupplierInvoices']);
        Route::post('/invoices', [AccountingController::class, 'createSupplierInvoice']);
        Route::get('/invoices/{id}', [AccountingController::class, 'getSupplierInvoice']);
        
        Route::get('/payments', [AccountingController::class, 'getSupplierPayments']);
        Route::post('/payments', [AccountingController::class, 'createSupplierPayment']);
        
        Route::get('/aging', [AccountingController::class, 'getPayablesAging']);
    });

    // ==========================================
    // ACCOUNTS RECEIVABLE
    // ==========================================
    Route::prefix('receivables')->group(function () {
        Route::get('/invoices', [AccountingController::class, 'getCustomerInvoices']);
        Route::post('/invoices', [AccountingController::class, 'createCustomerInvoice']);
        Route::get('/invoices/{id}', [AccountingController::class, 'getCustomerInvoice']);
        
        Route::get('/payments', [AccountingController::class, 'getCustomerPayments']);
        Route::post('/payments', [AccountingController::class, 'createCustomerPayment']);
        
        Route::get('/aging', [AccountingController::class, 'getReceivablesAging']);
    });

    // ==========================================
    // BANK & CASH
    // ==========================================
    Route::prefix('bank')->group(function () {
        Route::get('/accounts', [AccountingController::class, 'getBankAccounts']);
        Route::post('/accounts', [AccountingController::class, 'createBankAccount']);
        Route::get('/accounts/{id}', [AccountingController::class, 'getBankAccount']);
        
        Route::get('/accounts/{id}/transactions', [AccountingController::class, 'getBankTransactions']);
        Route::post('/accounts/{id}/transactions', [AccountingController::class, 'createBankTransaction']);
        
        Route::get('/reconciliations', [AccountingController::class, 'getBankReconciliations']);
        Route::post('/reconciliations', [AccountingController::class, 'createBankReconciliation']);
        Route::post('/reconciliations/{id}/complete', [AccountingController::class, 'completeBankReconciliation']);
    });

    Route::prefix('cash')->group(function () {
        Route::get('/registers', [AccountingController::class, 'getCashRegisters']);
        Route::get('/registers/{id}/sessions', [AccountingController::class, 'getCashRegisterSessions']);
    });

    // ==========================================
    // COST CENTERS & PROJECTS
    // ==========================================
    Route::prefix('cost-centers')->group(function () {
        Route::get('/', [AccountingController::class, 'getCostCenters']);
        Route::post('/', [AccountingController::class, 'createCostCenter']);
    });

    Route::prefix('projects')->group(function () {
        Route::get('/', [AccountingController::class, 'getProjects']);
        Route::post('/', [AccountingController::class, 'createProject']);
    });

    // ==========================================
    // BUDGET
    // ==========================================
    Route::prefix('budgets')->group(function () {
        Route::get('/', [AccountingController::class, 'getBudgets']);
        Route::post('/', [AccountingController::class, 'createBudget']);
        Route::get('/{id}', [AccountingController::class, 'getBudget']);
        Route::get('/{id}/variance', [AccountingController::class, 'getBudgetVariance']);
    });

    // ==========================================
    // FINANCIAL REPORTS
    // ==========================================
    Route::prefix('reports')->group(function () {
        // Core Reports
        Route::get('/trial-balance', [AccountingController::class, 'getTrialBalance']);
        Route::get('/income-statement', [AccountingController::class, 'getIncomeStatement']);
        Route::get('/balance-sheet', [AccountingController::class, 'getBalanceSheet']);
        Route::get('/cash-flow', [AccountingController::class, 'getCashFlowStatement']);
        
        // Restaurant Reports
        Route::get('/branch-profitability', [AccountingController::class, 'getBranchProfitability']);
        Route::get('/menu-item-profitability', [AccountingController::class, 'getMenuItemProfitability']);
        Route::get('/sales-summary', [AccountingController::class, 'getSalesSummary']);
        Route::get('/expense-breakdown', [AccountingController::class, 'getExpenseBreakdown']);
        Route::get('/cost-variance', [AccountingController::class, 'getCostVariance']);
        
        // General Ledger
        Route::get('/general-ledger', [AccountingController::class, 'getGeneralLedger']);
    });

    // ==========================================
    // FISCAL PERIODS
    // ==========================================
    Route::prefix('fiscal')->group(function () {
        Route::get('/years', [AccountingController::class, 'getFiscalYears']);
        Route::post('/years', [AccountingController::class, 'createFiscalYear']);
        Route::post('/years/{id}/close', [AccountingController::class, 'closeFiscalYear']);
        
        Route::get('/periods', [AccountingController::class, 'getFiscalPeriods']);
        Route::post('/periods/{id}/close', [AccountingController::class, 'closeFiscalPeriod']);
    });
});
