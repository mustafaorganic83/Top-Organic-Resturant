<?php

namespace App\Services;

use App\Models\RFQ;
use App\Models\Quotation;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;

class RFQService
{
    /**
     * Create new RFQ
     */
    public function createRFQ(array $data): RFQ
    {
        return DB::transaction(function () use ($data) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $rfq = RFQ::create($data);

            // Create RFQ items
            foreach ($items as $item) {
                $rfq->items()->create($item);
            }

            return $rfq->load('items');
        });
    }

    /**
     * Issue RFQ (send to suppliers)
     */
    public function issueRFQ(string $rfqId, array $supplierIds): bool
    {
        $rfq = RFQ::findOrFail($rfqId);

        if ($rfq->status !== 'draft') {
            return false;
        }

        // Verify all suppliers are active
        $activeSuppliers = Supplier::whereIn('id', $supplierIds)
            ->where('status', 'active')
            ->pluck('id')
            ->toArray();

        $rfq->update([
            'status' => 'issued',
            'invited_suppliers' => $activeSuppliers,
        ]);

        // TODO: Send email notifications to suppliers

        return true;
    }

    /**
     * Submit quotation from supplier
     */
    public function submitQuotation(string $rfqId, string $supplierId, array $quotationData): ?Quotation
    {
        $rfq = RFQ::findOrFail($rfqId);

        if (!$rfq->canReceiveQuotations()) {
            return null;
        }

        // Check if supplier is invited
        if (!in_array($supplierId, $rfq->invited_suppliers ?? [])) {
            return null;
        }

        return DB::transaction(function () use ($rfq, $supplierId, $quotationData) {
            $items = $quotationData['items'] ?? [];
            unset($quotationData['items']);

            $quotation = $rfq->quotations()->create(array_merge($quotationData, [
                'supplier_id' => $supplierId,
                'tenant_id' => $rfq->tenant_id,
                'status' => 'submitted',
            ]));

            // Create quotation items
            foreach ($items as $item) {
                $quotation->items()->create($item);
            }

            $quotation->calculateTotals();

            return $quotation->load('items');
        });
    }

    /**
     * Compare quotations for an RFQ
     */
    public function compareQuotations(string $rfqId): array
    {
        $rfq = RFQ::with(['quotations.supplier', 'quotations.items'])->findOrFail($rfqId);

        $quotations = $rfq->quotations()
            ->whereIn('status', ['submitted', 'under_review'])
            ->get();

        // Evaluate and rank quotations
        $rankedQuotations = $quotations->map(function ($quotation) {
            $score = $quotation->evaluateScore();
            return [
                'quotation_id' => $quotation->id,
                'supplier' => $quotation->supplier->name,
                'supplier_rating' => $quotation->supplier->rating,
                'total_amount' => $quotation->grand_total,
                'delivery_days' => $quotation->delivery_days,
                'payment_terms' => $quotation->payment_terms,
                'evaluation_score' => $score,
                'valid_until' => $quotation->valid_until,
            ];
        })->sortByDesc('evaluation_score')->values()->all();

        // Update ranks
        foreach ($rankedQuotations as $index => $quotation) {
            Quotation::where('id', $quotation['quotation_id'])
                ->update(['rank' => $index + 1]);
        }

        return [
            'rfq' => [
                'rfq_number' => $rfq->rfq_number,
                'title' => $rfq->title,
                'submission_deadline' => $rfq->submission_deadline,
                'quotations_count' => $quotations->count(),
            ],
            'quotations' => $rankedQuotations,
            'recommendation' => $rankedQuotations[0] ?? null,
        ];
    }

    /**
     * Award RFQ to supplier
     */
    public function awardRFQ(string $rfqId, string $supplierId): bool
    {
        $rfq = RFQ::findOrFail($rfqId);

        if ($rfq->status !== 'in_review' && $rfq->status !== 'issued') {
            return false;
        }

        return DB::transaction(function () use ($rfq, $supplierId) {
            return $rfq->awardToSupplier($supplierId);
        });
    }

    /**
     * Open quotations (after deadline)
     */
    public function openQuotations(string $rfqId): bool
    {
        $rfq = RFQ::findOrFail($rfqId);

        if ($rfq->status !== 'issued') {
            return false;
        }

        if ($rfq->submission_deadline->isFuture()) {
            return false;
        }

        $rfq->update([
            'status' => 'in_review',
            'opened_at' => now(),
        ]);

        // Update all quotations to under review
        $rfq->quotations()->update(['status' => 'under_review']);

        return true;
    }

    /**
     * Cancel RFQ
     */
    public function cancelRFQ(string $rfqId, string $reason): bool
    {
        $rfq = RFQ::findOrFail($rfqId);

        if ($rfq->isClosed()) {
            return false;
        }

        $rfq->update([
            'status' => 'cancelled',
            'cancellation_reason' => $reason,
        ]);

        // Withdraw all quotations
        $rfq->quotations()->update(['status' => 'withdrawn']);

        return true;
    }

    /**
     * Get active RFQs
     */
    public function getActiveRFQs(string $tenantId): Collection
    {
        return RFQ::byTenant($tenantId)
            ->active()
            ->with(['items', 'quotations'])
            ->orderBy('submission_deadline')
            ->get();
    }

    /**
     * Get RFQs awaiting quotations
     */
    public function getRFQsAwaitingQuotations(string $tenantId): Collection
    {
        return RFQ::byTenant($tenantId)
            ->where('status', 'issued')
            ->where('submission_deadline', '>', now())
            ->with('quotations')
            ->get();
    }

    /**
     * Get RFQ statistics
     */
    public function getRFQStatistics(string $rfqId): array
    {
        $rfq = RFQ::with(['quotations', 'items'])->findOrFail($rfqId);

        $quotations = $rfq->quotations;
        
        return [
            'invited_suppliers_count' => count($rfq->invited_suppliers ?? []),
            'quotations_received' => $quotations->count(),
            'response_rate' => count($rfq->invited_suppliers ?? []) > 0 
                ? ($quotations->count() / count($rfq->invited_suppliers)) * 100 
                : 0,
            'avg_quoted_amount' => $quotations->avg('grand_total') ?? 0,
            'min_quoted_amount' => $quotations->min('grand_total') ?? 0,
            'max_quoted_amount' => $quotations->max('grand_total') ?? 0,
            'avg_delivery_days' => $quotations->avg('delivery_days') ?? 0,
            'items_count' => $rfq->items->count(),
            'estimated_value' => $rfq->getTotalEstimatedValue(),
        ];
    }
}
