<?php

namespace App\Services;

use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Account;
use App\Models\FiscalPeriod;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AccountingService
{
    /**
     * Create journal entry
     */
    public function createJournalEntry(array $data): JournalEntry
    {
        return DB::transaction(function () use ($data) {
            // Get fiscal period
            $fiscalPeriod = $this->getFiscalPeriod($data['entry_date']);

            $entry = JournalEntry::create([
                'tenant_id' => tenant('id'),
                'restaurant_id' => $data['restaurant_id'] ?? null,
                'branch_id' => $data['branch_id'] ?? null,
                'entry_number' => $this->generateEntryNumber(),
                'entry_type' => $data['entry_type'] ?? 'manual',
                'entry_date' => $data['entry_date'],
                'fiscal_year_id' => $fiscalPeriod?->fiscal_year_id,
                'fiscal_period_id' => $fiscalPeriod?->id,
                'source_type' => $data['source_type'] ?? null,
                'source_id' => $data['source_id'] ?? null,
                'source_model' => $data['source_model'] ?? null,
                'description' => $data['description'],
                'notes' => $data['notes'] ?? null,
                'reference' => $data['reference'] ?? null,
                'currency' => $data['currency'] ?? 'IQD',
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);

            // Add lines
            foreach ($data['lines'] as $lineData) {
                $this->addJournalLine($entry, $lineData);
            }

            // Calculate totals
            $entry->calculateTotals();

            // Auto-post if requested
            if ($data['auto_post'] ?? false) {
                $entry->post();
            }

            return $entry->fresh(['lines.account']);
        });
    }

    /**
     * Add journal entry line
     */
    protected function addJournalLine(JournalEntry $entry, array $data): JournalEntryLine
    {
        $account = Account::findOrFail($data['account_id']);

        return JournalEntryLine::create([
            'journal_entry_id' => $entry->id,
            'account_id' => $account->id,
            'debit' => $data['debit'] ?? 0,
            'credit' => $data['credit'] ?? 0,
            'currency' => $data['currency'] ?? 'IQD',
            'exchange_rate' => $data['exchange_rate'] ?? 1,
            'base_debit' => ($data['debit'] ?? 0) * ($data['exchange_rate'] ?? 1),
            'base_credit' => ($data['credit'] ?? 0) * ($data['exchange_rate'] ?? 1),
            'cost_center_id' => $data['cost_center_id'] ?? null,
            'project_id' => $data['project_id'] ?? null,
            'branch_id' => $data['branch_id'] ?? null,
            'description' => $data['description'] ?? null,
            'reference' => $data['reference'] ?? null,
        ]);
    }

    /**
     * Auto-post from sale
     */
    public function postSale(array $data): JournalEntry
    {
        $lines = [];

        // DR: Cash/Bank
        $lines[] = [
            'account_id' => $data['payment_account_id'], // Cash or Bank
            'debit' => $data['total_amount'],
            'credit' => 0,
            'description' => 'Sale - ' . $data['order_number'],
        ];

        // CR: Sales Revenue
        $lines[] = [
            'account_id' => $data['revenue_account_id'],
            'debit' => 0,
            'credit' => $data['subtotal'],
            'description' => 'Sales Revenue',
        ];

        // CR: Tax Payable (if applicable)
        if ($data['tax_amount'] > 0) {
            $lines[] = [
                'account_id' => $data['tax_payable_account_id'],
                'debit' => 0,
                'credit' => $data['tax_amount'],
                'description' => 'Sales Tax',
            ];
        }

        return $this->createJournalEntry([
            'entry_type' => 'auto',
            'entry_date' => $data['sale_date'],
            'source_type' => 'sale',
            'source_id' => $data['order_id'],
            'source_model' => 'App\\Models\\Order',
            'description' => 'Sale - ' . $data['order_number'],
            'reference' => $data['order_number'],
            'lines' => $lines,
            'auto_post' => true,
        ]);
    }

    /**
     * Auto-post from purchase
     */
    public function postPurchase(array $data): JournalEntry
    {
        $lines = [];

        // DR: Inventory/Expense
        $lines[] = [
            'account_id' => $data['expense_account_id'],
            'debit' => $data['subtotal'],
            'credit' => 0,
            'description' => 'Purchase - ' . $data['invoice_number'],
        ];

        // DR: Tax Recoverable (if applicable)
        if ($data['tax_amount'] > 0) {
            $lines[] = [
                'account_id' => $data['tax_recoverable_account_id'],
                'debit' => $data['tax_amount'],
                'credit' => 0,
                'description' => 'Input Tax',
            ];
        }

        // CR: Accounts Payable or Cash
        $lines[] = [
            'account_id' => $data['payment_account_id'], // AP or Cash
            'debit' => 0,
            'credit' => $data['total_amount'],
            'description' => 'Payment for purchase',
        ];

        return $this->createJournalEntry([
            'entry_type' => 'auto',
            'entry_date' => $data['purchase_date'],
            'source_type' => 'purchase',
            'source_id' => $data['invoice_id'],
            'source_model' => 'App\\Models\\SupplierInvoice',
            'description' => 'Purchase - ' . $data['invoice_number'],
            'reference' => $data['invoice_number'],
            'lines' => $lines,
            'auto_post' => true,
        ]);
    }

    /**
     * Auto-post inventory consumption (COGS)
     */
    public function postInventoryConsumption(array $data): JournalEntry
    {
        $lines = [];

        // DR: Cost of Goods Sold
        $lines[] = [
            'account_id' => $data['cogs_account_id'],
            'debit' => $data['cost_amount'],
            'credit' => 0,
            'description' => 'COGS - ' . $data['reference'],
        ];

        // CR: Inventory
        $lines[] = [
            'account_id' => $data['inventory_account_id'],
            'debit' => 0,
            'credit' => $data['cost_amount'],
            'description' => 'Inventory reduction',
        ];

        return $this->createJournalEntry([
            'entry_type' => 'auto',
            'entry_date' => $data['consumption_date'],
            'source_type' => 'inventory',
            'source_id' => $data['movement_id'],
            'description' => 'Inventory Consumption - ' . $data['reference'],
            'reference' => $data['reference'],
            'lines' => $lines,
            'auto_post' => true,
        ]);
    }

    /**
     * Get fiscal period for date
     */
    protected function getFiscalPeriod($date): ?FiscalPeriod
    {
        return FiscalPeriod::whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->where('status', 'open')
            ->first();
    }

    /**
     * Generate entry number
     */
    protected function generateEntryNumber(): string
    {
        return 'JE-' . now()->format('Ymd') . '-' . str_pad(
            JournalEntry::whereDate('created_at', today())->count() + 1,
            4,
            '0',
            STR_PAD_LEFT
        );
    }
}
