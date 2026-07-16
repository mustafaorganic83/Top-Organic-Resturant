<?php

namespace App\Services;

use App\Models\PurchaseRequest;
use App\Models\PurchaseOrder;
use App\Models\GoodsReceipt;
use App\Models\PaymentSchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;

class ProcurementService
{
    /**
     * Create purchase request
     */
    public function createPurchaseRequest(array $data): PurchaseRequest
    {
        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $pr = PurchaseRequest::create($data);

            foreach ($items as $item) {
                $pr->items()->create($item);
            }

            $pr->calculateEstimatedTotal();

            return $pr->load('items');
        });
    }

    /**
     * Approve purchase request
     */
    public function approvePurchaseRequest(string $prId, string $approverId, ?string $notes = null): bool
    {
        $pr = PurchaseRequest::findOrFail($prId);
        return $pr->approve($approverId, $notes);
    }

    /**
     * Convert PR to PO
     */
    public function convertPRtoPO(string $prId, string $supplierId): PurchaseOrder
    {
        $pr = PurchaseRequest::findOrFail($prId);
        $po = $pr->convertToPurchaseOrder($supplierId);

        if (!$po) {
            throw new \Exception('Cannot convert unapproved purchase request to PO');
        }

        return $po;
    }

    /**
     * Create purchase order
     */
    public function createPurchaseOrder(array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $po = PurchaseOrder::create($data);

            foreach ($items as $item) {
                $po->items()->create($item);
            }

            $po->calculateTotals();

            return $po->load(['items', 'supplier']);
        });
    }

    /**
     * Approve purchase order
     */
    public function approvePurchaseOrder(string $poId, string $approverId): bool
    {
        $po = PurchaseOrder::findOrFail($poId);

        if ($po->status !== 'pending_approval' && $po->status !== 'draft') {
            return false;
        }

        return $po->update([
            'status' => 'approved',
            'approved_by' => $approverId,
            'approved_at' => now(),
        ]);
    }

    /**
     * Send PO to supplier
     */
    public function sendPOToSupplier(string $poId): bool
    {
        $po = PurchaseOrder::findOrFail($poId);

        if ($po->status !== 'approved') {
            return false;
        }

        $po->update([
            'status' => 'sent',
            'sent_to_supplier_at' => now(),
        ]);

        // TODO: Send email to supplier with PO PDF

        return true;
    }

    /**
     * Create goods receipt
     */
    public function createGoodsReceipt(string $poId, array $receiptData): GoodsReceipt
    {
        $po = PurchaseOrder::with('items')->findOrFail($poId);

        return DB::transaction(function () use ($po, $receiptData) {
            $items = $receiptData['items'] ?? [];
            unset($receiptData['items']);

            $grn = GoodsReceipt::create(array_merge($receiptData, [
                'purchase_order_id' => $po->id,
                'supplier_id' => $po->supplier_id,
                'tenant_id' => $po->tenant_id,
                'branch_id' => $po->branch_id,
            ]));

            foreach ($items as $item) {
                $grn->items()->create($item);
            }

            return $grn->load('items');
        });
    }

    /**
     * Complete inspection
     */
    public function completeInspection(string $grnId, string $result, ?string $notes = null): bool
    {
        $grn = GoodsReceipt::findOrFail($grnId);
        return $grn->completeInspection($result, $notes);
    }

    /**
     * Create payment schedule
     */
    public function createPaymentSchedule(string $poId, array $schedules): Collection
    {
        $po = PurchaseOrder::findOrFail($poId);
        $created = collect();

        DB::transaction(function () use ($po, $schedules, &$created) {
            foreach ($schedules as $index => $schedule) {
                $payment = PaymentSchedule::create(array_merge($schedule, [
                    'tenant_id' => $po->tenant_id,
                    'purchase_order_id' => $po->id,
                    'supplier_id' => $po->supplier_id,
                    'installment_number' => $index + 1,
                    'total_installments' => count($schedules),
                    'remaining_amount' => $schedule['amount'],
                ]));

                $created->push($payment);
            }
        });

        return $created;
    }

    /**
     * Get pending purchase requests
     */
    public function getPendingPurchaseRequests(string $tenantId): Collection
    {
        return PurchaseRequest::where('tenant_id', $tenantId)
            ->pendingApproval()
            ->with(['requestedByUser', 'items'])
            ->orderBy('priority', 'desc')
            ->orderBy('requested_date')
            ->get();
    }

    /**
     * Get pending purchase orders
     */
    public function getPendingPurchaseOrders(string $tenantId): Collection
    {
        return PurchaseOrder::where('tenant_id', $tenantId)
            ->whereIn('status', ['draft', 'pending_approval'])
            ->with(['supplier', 'items'])
            ->orderBy('po_date')
            ->get();
    }

    /**
     * Get overdue deliveries
     */
    public function getOverdueDeliveries(string $tenantId): Collection
    {
        return PurchaseOrder::where('tenant_id', $tenantId)
            ->whereIn('status', ['sent', 'acknowledged'])
            ->where('delivery_date', '<', now()->toDateString())
            ->with('supplier')
            ->get();
    }

    /**
     * Get overdue payments
     */
    public function getOverduePayments(string $tenantId): Collection
    {
        return PaymentSchedule::where('tenant_id', $tenantId)
            ->where('status', 'pending')
            ->where('due_date', '<', now()->toDateString())
            ->with(['supplier', 'purchaseOrder'])
            ->get();
    }

    /**
     * Get procurement dashboard data
     */
    public function getDashboardData(string $tenantId): array
    {
        return [
            'pending_requests_count' => PurchaseRequest::where('tenant_id', $tenantId)
                ->pendingApproval()
                ->count(),
            'active_pos_count' => PurchaseOrder::where('tenant_id', $tenantId)
                ->whereIn('status', ['approved', 'sent', 'acknowledged'])
                ->count(),
            'pending_receipts_count' => GoodsReceipt::where('tenant_id', $tenantId)
                ->where('inspection_status', 'pending')
                ->count(),
            'overdue_payments_count' => PaymentSchedule::where('tenant_id', $tenantId)
                ->where('status', 'pending')
                ->where('due_date', '<', now()->toDateString())
                ->count(),
            'total_po_value_this_month' => PurchaseOrder::where('tenant_id', $tenantId)
                ->whereMonth('po_date', now()->month)
                ->sum('total_amount'),
        ];
    }
}
